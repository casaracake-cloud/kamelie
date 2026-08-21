<?php
namespace App\Modules\HR\Presentation\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\EmployeeAttendance;

class HRAttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $attendances = EmployeeAttendance::with('user')
            ->where('company_id', $request->attributes->get('tenantUser')->company_id)
            ->orderByDesc('date')->orderByDesc('clock_in_time')->get();
        return response()->json($attendances);
    }

    public function checkIn(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Marca tu asistencia desde el escáner del QR fijo para registrar foto, ubicación y puntualidad.',
        ], 422);
    }
}
