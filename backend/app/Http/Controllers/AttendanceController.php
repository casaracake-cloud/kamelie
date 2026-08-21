<?php

namespace App\Http\Controllers;

use App\Models\EmployeeAttendance;
use App\Modules\HR\Infrastructure\Models\AttendanceSiteModel;
use App\Modules\HR\Infrastructure\Models\EmployeeProfileModel;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    public function showScanner()
    {
        return Inertia::render('HR/TimeClock/Scanner');
    }

    /**
     * Registra una entrada o salida elegida explícitamente por la persona.
     * Cada fecha se trata como una jornada independiente: una salida nunca
     * cierra una entrada que pertenezca a un día anterior.
     */
    public function processClock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => 'required|in:in,out',
            'photo' => 'required|string|max:7000000',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'site_token' => 'required|string|max:100',
            'offline' => 'nullable|boolean',
            'captured_at' => 'nullable|date',
        ]);

        $identity = $request->user();
        $user = $identity?->user;
        abort_unless($user, 403, 'No existe un perfil operativo para esta cuenta.');
        abort_unless(
            AttendanceSiteModel::where('company_id', $user->company_id)
                ->where('token', $data['site_token'])
                ->where('is_active', true)
                ->exists(),
            422,
            'El QR de asistencia no es válido para esta tienda.'
        );

        $offline = (bool) ($data['offline'] ?? false);
        $timezone = config('app.timezone', 'America/La_Paz');
        $capturedAt = isset($data['captured_at'])
            ? Carbon::parse($data['captured_at'])->setTimezone($timezone)
            : now($timezone);
        abort_if(
            $offline && $capturedAt->lt(now($timezone)->subDays(3)),
            422,
            'El registro sin conexión es demasiado antiguo. Solicita un ajuste manual.'
        );

        $recordedAt = $offline ? $capturedAt : now($timezone);
        $attendanceDate = $recordedAt->toDateString();
        $time = $recordedAt->format('H:i:s');
        $attendance = EmployeeAttendance::where('user_id', $user->id)
            ->where('date', $attendanceDate)
            ->first();

        if ($data['action'] === 'in') {
            if ($attendance?->clock_in_time) {
                return response()->json([
                    'message' => 'Tu entrada de hoy ya fue registrada. Para finalizar la jornada elige “Marcar salida”.',
                ], 422);
            }

            $profile = EmployeeProfileModel::firstOrCreate(
                ['user_id' => $user->id],
                ['stars_accumulated' => 0, 'punctuality_tolerance_minutes' => 5]
            );
            $start = $profile->work_start_time ?: '09:00:00';
            $tolerance = min(5, max(0, (int) $profile->punctuality_tolerance_minutes));
            $deadline = $recordedAt->copy()->setTimeFromTimeString($start)->addMinutes($tolerance);
            $isOnTime = $recordedAt->lessThanOrEqualTo($deadline);
            $stars = (! $offline && $isOnTime) ? 5 : 0;

            $entryData = [
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'date' => $attendanceDate,
                'clock_in_time' => $time,
                'clock_in_photo_url' => $data['photo'],
                'clock_in_latitude' => $data['latitude'] ?? null,
                'clock_in_longitude' => $data['longitude'] ?? null,
                'status' => $offline ? 'pending_review' : ($isOnTime ? 'on_time' : 'late'),
                'stars_earned' => $stars,
                'check_in_source' => 'qr',
                'offline_captured_at' => $offline ? $capturedAt : null,
                'sync_status' => $offline ? 'pending_review' : 'synced',
                'site_token' => $data['site_token'],
            ];

            if ($attendance) {
                $attendance->update($entryData);
            } else {
                $attendance = EmployeeAttendance::create($entryData);
            }

            if ($stars > 0) {
                $profile->increment('stars_accumulated', $stars);
            }

            return response()->json([
                'message' => $offline ? 'Entrada guardada y pendiente de revisión.' : 'Entrada registrada exitosamente.',
                'time' => $time,
                'type' => 'in',
                'sync_status' => $attendance->sync_status,
            ], 201);
        }

        if (! $attendance || ! $attendance->clock_in_time) {
            return response()->json([
                'message' => 'No hay una entrada registrada para hoy. Primero elige “Marcar entrada”.',
            ], 422);
        }

        if ($attendance->clock_out_time) {
            return response()->json([
                'message' => 'Tu salida de hoy ya fue registrada.',
            ], 422);
        }

        $attendance->update([
            'clock_out_time' => $time,
            'clock_out_photo_url' => $data['photo'],
            'clock_out_latitude' => $data['latitude'] ?? null,
            'clock_out_longitude' => $data['longitude'] ?? null,
            'sync_status' => $offline ? 'pending_review' : $attendance->sync_status,
        ]);

        return response()->json([
            'message' => $offline ? 'Salida guardada y pendiente de revisión.' : 'Salida registrada exitosamente.',
            'time' => $time,
            'type' => 'out',
            'sync_status' => $attendance->sync_status,
        ]);
    }
}