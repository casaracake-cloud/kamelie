<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserWebController extends Controller
{
    public function index(): \Inertia\Response
    {
        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403, 'No existe una empresa activa para el usuario.');

        $users = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->join('identities', 'users.identity_id', '=', 'identities.id')
            ->where('users.company_id', $companyId)
            ->select('users.id', 'users.first_name', 'users.last_name', 'users.status', 'roles.name as role_name', 'identities.email')
            ->get();

        $roles = DB::table('roles')
            ->where('company_id', $companyId)
            ->select('id', 'name')
            ->get();

        return Inertia::render('Settings/Users', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'required|email|unique:identities,email',
            'password'   => 'required|min:6',
            'role_id'    => 'required|uuid',
            'job_title'  => 'nullable|string',
        ]);

        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403, 'No existe una empresa activa para el usuario.');
        $identityId = (string) Str::uuid();
        $userId     = (string) Str::uuid();
        $now        = now();

        DB::transaction(function () use ($request, $companyId, $identityId, $userId, $now) {
            DB::table('identities')->insert([
                'id'                => $identityId,
                // Los inicios de sesión normalizan el correo a minúsculas.
                // Guardarlo igual evita que una mayúscula impida encontrar la cuenta.
                'email'             => strtolower(trim($request->email)),
                'password_hash'     => Hash::make($request->password),
                'email_verified_at' => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            DB::table('users')->insert([
                'id'         => $userId,
                'identity_id'=> $identityId,
                'company_id' => $companyId,
                'role_id'    => $request->role_id,
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name,
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('employee_profiles')->insert([
                'id'         => (string) Str::uuid(),
                'user_id'    => $userId,
                'job_title'  => $request->job_title ?? 'Staff',
                'stars_accumulated' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        return back()->with('success', 'Usuario creado exitosamente');
    }

    public function updatePassword(Request $request, string $userId): \Illuminate\Http\RedirectResponse
    {
        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403, 'No existe una empresa activa para el usuario.');

        $user = DB::table('users')
            ->where('id', $userId)
            ->where('company_id', $companyId)
            ->first(['identity_id']);

        abort_unless($user, 404, 'El usuario no pertenece a esta empresa.');

        DB::table('identities')
            ->where('id', $user->identity_id)
            ->update([
                'password_hash' => Hash::make($validated['password']),
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }
}
