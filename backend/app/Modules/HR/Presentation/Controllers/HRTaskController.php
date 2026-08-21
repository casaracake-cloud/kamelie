<?php
namespace App\Modules\HR\Presentation\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Modules\HR\Infrastructure\Models\DailyTaskModel;
use Illuminate\Support\Str;

class HRTaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tasks = DailyTaskModel::where('company_id', $request->attributes->get('tenantUser')->company_id)->get();
        return response()->json($tasks);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'assigned_to_user_id' => 'nullable|uuid',
            'reward_stars' => 'required|integer',
            'recurrence' => 'nullable|in:daily,weekly,none',
        ]);

        $companyId = $request->attributes->get('tenantUser')->company_id;
        abort_if(($validated['assigned_to_user_id'] ?? null) && ! \App\Modules\Users\Infrastructure\Models\UserModel::where('id', $validated['assigned_to_user_id'])->where('company_id', $companyId)->exists(), 422, 'La persona asignada no pertenece a la empresa activa.');

        $task = DailyTaskModel::create([
            'id' => Str::uuid()->toString(),
            'company_id' => $companyId,
            'assigned_to_user_id' => $validated['assigned_to_user_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'reward_stars' => $validated['reward_stars'],
            'recurrence' => $validated['recurrence'] ?? 'daily',
            'is_active' => true
        ]);

        return response()->json($task, 201);
    }
}
