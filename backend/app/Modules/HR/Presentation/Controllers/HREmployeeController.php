<?php

namespace App\Modules\HR\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Authorization\Infrastructure\Models\RoleModel;
use App\Modules\HR\Infrastructure\Models\CustomerRatingModel;
use App\Modules\HR\Infrastructure\Models\EmployeeProfileModel;
use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use App\Modules\Users\Infrastructure\Models\UserModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HREmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $employees = UserModel::query()
            ->where('company_id', $companyId)
            ->with(['role', 'identity'])
            ->leftJoin('employee_profiles', 'users.id', '=', 'employee_profiles.user_id')
            ->leftJoin('customer_ratings', 'users.id', '=', 'customer_ratings.user_id')
            ->select('users.id', 'users.company_id', 'users.first_name', 'users.last_name', 'users.status', 'users.role_id', 'employee_profiles.photo_url', 'employee_profiles.job_title', 'employee_profiles.stars_accumulated', 'employee_profiles.qr_slug', DB::raw('AVG(customer_ratings.rating) as average_rating'), DB::raw('COUNT(customer_ratings.id) as ratings_count'))
            ->groupBy('users.id', 'users.company_id', 'users.first_name', 'users.last_name', 'users.status', 'users.role_id', 'employee_profiles.photo_url', 'employee_profiles.job_title', 'employee_profiles.stars_accumulated', 'employee_profiles.qr_slug')
            ->get();

        $hours = DB::table('employee_attendance')
            ->where('company_id', $companyId)->whereNotNull('clock_in_time')->whereNotNull('clock_out_time')
            ->select('user_id', DB::raw('SUM(EXTRACT(EPOCH FROM (clock_out_time - clock_in_time)) / 3600) as hours_worked'))
            ->groupBy('user_id')->pluck('hours_worked', 'user_id');
        $employees->each(fn ($employee) => $employee->hours_worked = round((float) ($hours[$employee->id] ?? 0), 2));

        return response()->json($employees);
    }

    public function generateQr(Request $request, string $userId): JsonResponse
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        abort_unless(UserModel::where('id', $userId)->where('company_id', $companyId)->exists(), 404);
        $profile = EmployeeProfileModel::firstOrCreate(
            ['user_id' => $userId],
            ['stars_accumulated' => 0, 'punctuality_tolerance_minutes' => 5]
        );
        if (! $profile->qr_slug) {
            $profile->update(['qr_slug' => Str::random(20)]);
        }

        return response()->json($profile);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:identities,email',
            'password' => 'required|string|min:8',
            'role_id' => 'required|uuid',
            'job_title' => 'nullable|string|max:100',
            'photo_url' => 'nullable|string|max:7000000',
            'work_start_time' => 'nullable|date_format:H:i',
            'work_end_time' => 'nullable|date_format:H:i',
            'punctuality_tolerance_minutes' => 'nullable|integer|min:0|max:5',
        ]);
        $companyId = $request->attributes->get('tenantUser')->company_id;
        abort_unless(RoleModel::where('id', $data['role_id'])->where('company_id', $companyId)->exists(), 422, 'El rol no pertenece a la empresa activa.');

        $user = DB::transaction(function () use ($data, $companyId) {
            $identity = IdentityModel::create([
                'id' => (string) Str::uuid(),
                'email' => strtolower($data['email']),
                'password_hash' => bcrypt($data['password']),
            ]);
            $user = UserModel::create([
                'id' => (string) Str::uuid(),
                'identity_id' => $identity->id,
                'company_id' => $companyId,
                'role_id' => $data['role_id'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'status' => 'active',
            ]);
            EmployeeProfileModel::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'job_title' => $data['job_title'] ?? null,
                'photo_url' => $data['photo_url'] ?? null,
                'work_start_time' => $data['work_start_time'] ?? '09:00',
                'work_end_time' => $data['work_end_time'] ?? '17:00',
                'punctuality_tolerance_minutes' => $data['punctuality_tolerance_minutes'] ?? 5,
                'stars_accumulated' => 0,
                'qr_slug' => Str::random(20),
            ]);
            return $user;
        });

        return response()->json(['message' => 'Personal creado correctamente.', 'id' => $user->id], 201);
    }

    public function updateMyProfile(Request $request): JsonResponse
    {
        $data = $request->validate(['photo_url' => 'nullable|string|max:7000000']);
        $user = $request->attributes->get('tenantUser');
        $profile = EmployeeProfileModel::firstOrCreate(['user_id' => $user->id], ['stars_accumulated' => 0, 'punctuality_tolerance_minutes' => 5]);
        $profile->update(['photo_url' => $data['photo_url'] ?? null]);
        return response()->json($profile);
    }

    public function getPublicStaff(Request $request): JsonResponse
    {
        $companyId = $request->query('company_id');
        abort_unless($companyId, 422, 'Falta la empresa de la tienda.');
        $staff = UserModel::query()
            ->where('company_id', $companyId)->where('status', 'active')
            ->whereHas('role', fn ($role) => $role->whereIn('name', ['Cajera', 'Vendedora']))
            ->leftJoin('employee_profiles', 'users.id', '=', 'employee_profiles.user_id')
            ->select('users.id', 'users.first_name', 'users.last_name', 'employee_profiles.photo_url')
            ->orderBy('users.first_name')->get();
        return response()->json($staff);
    }

    public function submitFeedback(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_id' => 'required|uuid', 'user_id' => 'required|uuid',
            'attention_stars' => 'required|integer|min:1|max:5', 'speed_stars' => 'required|integer|min:1|max:5',
            'presentation_stars' => 'required|integer|min:1|max:5', 'comments' => 'nullable|string|max:1000',
        ]);
        abort_unless(UserModel::where('id', $data['user_id'])->where('company_id', $data['company_id'])->exists(), 404);
        $average = ($data['attention_stars'] + $data['speed_stars'] + $data['presentation_stars']) / 3;
        CustomerRatingModel::create(['id' => (string) Str::uuid(), 'user_id' => $data['user_id'], 'rating' => round($average), 'attention_stars' => $data['attention_stars'], 'speed_stars' => $data['speed_stars'], 'presentation_stars' => $data['presentation_stars'], 'comment' => $data['comments'] ?? null]);
        return response()->json(['message' => 'Calificación registrada.'], 201);
    }
}
