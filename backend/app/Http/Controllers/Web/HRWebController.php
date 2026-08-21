<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use App\Modules\HR\Infrastructure\Models\EmployeeProfileModel;

class HRWebController extends Controller
{
    /**
     * Staff management page — lists all employees and their recent attendance.
     */
    public function employees(): \Inertia\Response
    {
        $companyId = auth()->user()?->user?->company_id;
        $users = DB::table('users')
            ->join('employee_profiles', 'users.id', '=', 'employee_profiles.user_id')
            ->select(
                'users.id',
                'users.first_name',
                'users.last_name',
                'employee_profiles.job_title',
                'employee_profiles.photo_url',
                'employee_profiles.stars_accumulated'
            )
            ->where('users.company_id', $companyId)
            ->get();

        $attendances = DB::table('employee_attendance')
            ->join('users', 'employee_attendance.user_id', '=', 'users.id')
            ->select('employee_attendance.*', 'users.first_name', 'users.last_name')
            ->where('employee_attendance.company_id', $companyId)
            ->orderBy('employee_attendance.date', 'desc')
            ->orderBy('employee_attendance.clock_in_time', 'desc')
            ->limit(100)
            ->get();

        return Inertia::render('HR/StaffManagement', [
            'employees'   => $users,
            'attendances' => $attendances,
        ]);
    }

    /**
     * My profile page — shows the authenticated user's own profile, tasks and payments.
     */
    public function myProfile(): \Inertia\Response|\Illuminate\Http\RedirectResponse
    {
        $operationalUser = auth()->user()?->user;
        if (! $operationalUser) {
            return redirect('/dashboard');
        }

        $operationalUser->loadMissing('role');
        EmployeeProfileModel::firstOrCreate(
            ['user_id' => $operationalUser->id],
            [
                'id' => (string) Str::uuid(),
                'job_title' => $operationalUser->role?->name ?? 'Personal',
                'stars_accumulated' => 0,
            ]
        );

        $user = DB::table('users')
            ->join('employee_profiles', 'users.id', '=', 'employee_profiles.user_id')
            ->join('identities', 'users.identity_id', '=', 'identities.id')
            ->select(
                'users.*',
                'employee_profiles.job_title',
                'employee_profiles.photo_url',
                'employee_profiles.work_start_time',
                'employee_profiles.work_end_time',
                'employee_profiles.punctuality_tolerance_minutes',
                'employee_profiles.stars_accumulated',
                'identities.email'
            )
            ->where('users.id', $operationalUser->id)
            ->first();

        if (!$user) {
            return redirect('/dashboard');
        }

        $tasks = DB::table('daily_tasks')
            ->leftJoin('task_completions', function ($join) use ($user) {
                $join->on('daily_tasks.id', '=', 'task_completions.daily_task_id')
                     ->where('task_completions.user_id', '=', $user->id)
                     ->where('task_completions.completed_date', '=', now()->toDateString());
            })
            ->where(function ($query) use ($user) {
                $query->whereNull('assigned_to_user_id')
                      ->orWhere('assigned_to_user_id', $user->id);
            })
            ->where('daily_tasks.company_id', $user->company_id)
            ->where('daily_tasks.is_active', true)
            ->select('daily_tasks.*', DB::raw('task_completions.id IS NOT NULL as is_completed'))
            ->get();

        $payments = DB::table('employee_payments')
            ->where('user_id', $user->id)
            ->orderBy('payment_date', 'desc')
            ->get();

        $attendance = DB::table('employee_attendance')
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->orderByDesc('clock_in_time')
            ->limit(31)
            ->get()
            ->map(function ($record) use ($user) {
                $lateMinutes = 0;
                if ($record->clock_in_time && $user->work_start_time) {
                    $scheduled = Carbon::parse("{$record->date} {$user->work_start_time}");
                    $actual = Carbon::parse("{$record->date} {$record->clock_in_time}");
                    $lateMinutes = max(0, $scheduled->diffInMinutes($actual, false));
                }

                $workedMinutes = 0;
                if ($record->clock_in_time && $record->clock_out_time) {
                    $clockIn = Carbon::parse("{$record->date} {$record->clock_in_time}");
                    $clockOut = Carbon::parse("{$record->date} {$record->clock_out_time}");
                    if ($clockOut->lessThan($clockIn)) {
                        $clockOut->addDay();
                    }
                    $workedMinutes = $clockIn->diffInMinutes($clockOut);
                }

                $isOpen = ! $record->clock_out_time;
                $isManual = (bool) $record->is_manual_override;
                $onTime = ! $isManual && $lateMinutes <= 5;
                $message = $isOpen
                    ? 'Tu entrada está registrada. No olvides marcar tu salida al terminar.'
                    : ($isManual
                        ? 'Jornada ajustada por administración.'
                        : ($onTime
                            ? '¡Excelente puntualidad! Sigue así, ganaste tus estrellas de hoy.'
                            : "Hoy llegaste {$lateMinutes} min tarde. Mañana intenta salir un poco antes."));

                return [
                    'id' => $record->id,
                    'date' => $record->date,
                    'clock_in_time' => $record->clock_in_time,
                    'clock_out_time' => $record->clock_out_time,
                    'worked_minutes' => $workedMinutes,
                    'late_minutes' => $lateMinutes,
                    'stars_earned' => (int) ($record->stars_earned ?? 0),
                    'status' => $isOpen ? 'open' : ($isManual ? 'manual' : ($onTime ? 'on_time' : 'late')),
                    'message' => $message,
                ];
            })
            ->values();

        $monthStart = now()->startOfMonth()->toDateString();
        $monthAttendance = $attendance->filter(fn ($record) => $record['date'] >= $monthStart);
        $taskStars = DB::table('task_completions')
            ->join('daily_tasks', 'task_completions.daily_task_id', '=', 'daily_tasks.id')
            ->where('task_completions.user_id', $user->id)
            ->where('daily_tasks.company_id', $user->company_id)
            ->select('task_completions.completed_date as date', 'daily_tasks.title', 'daily_tasks.reward_stars')
            ->orderByDesc('task_completions.completed_date')
            ->limit(20)
            ->get()
            ->map(fn ($task) => [
                'date' => $task->date,
                'stars' => (int) $task->reward_stars,
                'label' => "Checklist: {$task->title}",
                'type' => 'task',
            ]);
        $attendanceStars = $attendance
            ->filter(fn ($record) => $record['stars_earned'] > 0)
            ->map(fn ($record) => [
                'date' => $record['date'],
                'stars' => $record['stars_earned'],
                'label' => 'Puntualidad en la entrada',
                'type' => 'attendance',
            ]);
        $starHistory = $attendanceStars->concat($taskStars)->sortByDesc('date')->take(20)->values();

        return Inertia::render('HR/MyProfile', [
            'staffUser' => $user,
            'today' => now()->toDateString(),
            'tasks'     => $tasks,
            'payments'  => $payments,
            'attendance' => $attendance,
            'attendanceSummary' => [
                'month_attended_days' => $monthAttendance->count(),
                'month_worked_minutes' => $monthAttendance->sum('worked_minutes'),
                'month_late_minutes' => $monthAttendance->sum('late_minutes'),
                'month_stars' => $monthAttendance->sum('stars_earned'),
            ],
            'starHistory' => $starHistory,
        ]);
    }

    /**
     * Complete a task (staff action) — awards stars if not already completed today.
     */
    public function completeTask(string $taskId): \Illuminate\Http\RedirectResponse
    {
        $user = auth()->user()?->user;
        $task = $user ? DB::table('daily_tasks')->where('id', $taskId)->where('company_id', $user->company_id)
            ->where(fn ($query) => $query->whereNull('assigned_to_user_id')->orWhere('assigned_to_user_id', $user->id))->first() : null;

        if ($user && $task) {
            $exists = DB::table('task_completions')
                ->where('daily_task_id', $taskId)
                ->where('user_id', $user->id)
                ->where('completed_date', now()->toDateString())
                ->exists();

            if (!$exists) {
                DB::table('task_completions')->insert([
                    'id'            => (string) Str::uuid(),
                    'daily_task_id' => $taskId,
                    'user_id'       => $user->id,
                    'completed_date'=> now()->toDateString(),
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                DB::table('employee_profiles')
                    ->where('user_id', $user->id)
                    ->increment('stars_accumulated', $task->reward_stars);
            }
        }

        return back();
    }

    /**
     * Create a new task (admin action).
     */
    public function storeTask(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'title'                => 'required|string',
            'assigned_to_user_id'  => 'nullable|uuid',
            'reward_stars'         => 'required|integer',
        ]);

        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);
        abort_if($request->assigned_to_user_id && ! DB::table('users')->where('id', $request->assigned_to_user_id)->where('company_id', $companyId)->exists(), 422, 'La persona no pertenece a la empresa activa.');

        DB::table('daily_tasks')->insert([
            'id'                   => (string) Str::uuid(),
            'company_id'           => $companyId,
            'assigned_to_user_id'  => $request->assigned_to_user_id,
            'title'                => $request->title,
            'reward_stars'         => $request->reward_stars,
            'recurrence'           => 'daily',
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back();
    }

    /**
     * Register a manual attendance record.
     */
    public function storeManualAttendance(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'user_id'        => 'required|uuid',
            'date'           => 'required|date',
            'clock_in_time'  => 'required|date_format:H:i',
            'clock_out_time' => 'nullable|date_format:H:i',
        ]);

        $companyId  = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);
        abort_unless(DB::table('users')->where('id', $request->user_id)->where('company_id', $companyId)->exists(), 422);
        $attendance = DB::table('employee_attendance')
            ->where('user_id', $request->user_id)
            ->where('date', $request->date)
            ->first();

        if ($attendance) {
            DB::table('employee_attendance')->where('id', $attendance->id)->update([
                'clock_in_time'      => $request->clock_in_time,
                'clock_out_time'     => $request->clock_out_time,
                'is_manual_override' => true,
                'updated_at'         => now(),
            ]);
        } else {
            DB::table('employee_attendance')->insert([
                'company_id'         => $companyId,
                'user_id'            => $request->user_id,
                'date'               => $request->date,
                'clock_in_time'      => $request->clock_in_time,
                'clock_out_time'     => $request->clock_out_time,
                'status'             => 'present',
                'is_manual_override' => true,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        }

        return redirect()->route('hr.employees');
    }

    /**
     * Monthly payroll sheet. Attendance evidence remains daily; this view only
     * aggregates hours and lateness so an administrator can approve payment.
     */
    public function payroll(Request $request): \Inertia\Response
    {
        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);

        $month = $request->string('month')->toString();
        $periodStart = preg_match('/^\d{4}-\d{2}$/', $month)
            ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
            : now()->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $employees = DB::table('users')
            ->join('employee_profiles', 'users.id', '=', 'employee_profiles.user_id')
            ->where('users.company_id', $companyId)
            ->select(
                'users.id', 'users.first_name', 'users.last_name',
                'employee_profiles.job_title', 'employee_profiles.work_start_time', 'employee_profiles.work_end_time',
                'employee_profiles.payment_frequency', 'employee_profiles.base_pay_rate', 'employee_profiles.work_days',
                'employee_profiles.stars_accumulated'
            )
            ->orderBy('users.first_name')
            ->get();

        $attendanceByUser = DB::table('employee_attendance')
            ->where('company_id', $companyId)
            ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->orderBy('date')
            ->get()
            ->groupBy('user_id');

        $paymentsByUser = DB::table('employee_payments')
            ->where('company_id', $companyId)
            ->where('payroll_period', $periodStart->toDateString())
            ->select('user_id', DB::raw('COALESCE(SUM(amount), 0) as paid_amount'))
            ->groupBy('user_id')
            ->pluck('paid_amount', 'user_id');

        $payroll = $employees->map(function ($employee) use ($attendanceByUser, $paymentsByUser, $periodStart, $periodEnd) {
            $records = collect($attendanceByUser->get($employee->id, []));
            $workDays = collect(json_decode($employee->work_days ?: '[]', true) ?: [])->values();
            $lateCount = 0;
            $lateMinutes = 0;
            $workedMinutes = 0;

            $dailyRows = $records->map(function ($record) use ($employee, &$lateCount, &$lateMinutes, &$workedMinutes) {
                $late = 0;
                if ($record->clock_in_time && $employee->work_start_time) {
                    $scheduled = Carbon::parse("{$record->date} {$employee->work_start_time}");
                    $actual = Carbon::parse("{$record->date} {$record->clock_in_time}");
                    $late = max(0, intdiv(max(0, $actual->getTimestamp() - $scheduled->getTimestamp()), 60));
                    if ($late > 5) {
                        $lateCount++;
                        $lateMinutes += $late;
                    }
                }

                $worked = 0;
                if ($record->clock_in_time && $record->clock_out_time) {
                    $clockIn = Carbon::parse("{$record->date} {$record->clock_in_time}");
                    $clockOut = Carbon::parse("{$record->date} {$record->clock_out_time}");
                    if ($clockOut->lessThan($clockIn)) $clockOut->addDay();
                    $worked = $clockIn->diffInMinutes($clockOut);
                    $workedMinutes += $worked;
                }

                return [
                    'date' => $record->date,
                    'scheduled_start' => $employee->work_start_time,
                    'scheduled_end' => $employee->work_end_time,
                    'clock_in_time' => $record->clock_in_time,
                    'clock_out_time' => $record->clock_out_time,
                    'worked_minutes' => $worked,
                    'late_minutes' => $late,
                    'status' => $record->is_manual_override ? 'manual' : ($late > 5 ? 'late' : 'on_time'),
                ];
            })->values();

            $scheduledDates = collect();
            if ($workDays->isNotEmpty()) {
                for ($date = $periodStart->copy(); $date->lte($periodEnd); $date->addDay()) {
                    if ($workDays->contains(strtolower($date->englishDayOfWeek))) $scheduledDates->push($date->toDateString());
                }
            }

            $frequency = $employee->payment_frequency ?: 'monthly';
            $rate = (float) $employee->base_pay_rate;
            $attendedDays = $records->whereNotNull('clock_in_time')->count();
            $scheduledWeeks = $scheduledDates->map(fn ($date) => Carbon::parse($date)->format('o-W'))->unique()->count();
            $suggestedAmount = match ($frequency) {
                'daily' => $rate * $attendedDays,
                'weekly' => $rate * $scheduledWeeks,
                'hourly' => $rate * ($workedMinutes / 60),
                default => $rate,
            };
            $paidAmount = (float) ($paymentsByUser[$employee->id] ?? 0);

            return [
                'user_id' => $employee->id,
                'name' => trim("{$employee->first_name} {$employee->last_name}"),
                'job_title' => $employee->job_title,
                'work_start_time' => $employee->work_start_time,
                'work_end_time' => $employee->work_end_time,
                'work_days' => $workDays,
                'payment_frequency' => $frequency,
                'base_pay_rate' => $rate,
                'scheduled_days' => $scheduledDates->count(),
                'attended_days' => $attendedDays,
                'late_count' => $lateCount,
                'late_minutes' => $lateMinutes,
                'worked_minutes' => $workedMinutes,
                'suggested_amount' => round($suggestedAmount, 2),
                'paid_amount' => round($paidAmount, 2),
                'payment_status' => $paidAmount <= 0 ? 'pending' : ($paidAmount + 0.01 >= $suggestedAmount ? 'paid' : 'partial'),
                'stars_accumulated' => $employee->stars_accumulated,
                'daily_rows' => $dailyRows,
            ];
        })->values();

        return Inertia::render('HR/Payroll', [
            'month' => $periodStart->format('Y-m'),
            'payroll' => $payroll,
            'lateToleranceMinutes' => 5,
        ]);
    }

    public function updatePayrollProfile(Request $request, string $userId): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'payment_frequency' => 'required|in:monthly,weekly,daily,hourly',
            'base_pay_rate' => 'required|numeric|min:0',
            'work_start_time' => 'nullable|date_format:H:i',
            'work_end_time' => 'nullable|date_format:H:i',
            'work_days' => 'nullable|array',
            'work_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
        ]);
        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);
        abort_unless(DB::table('users')->where('id', $userId)->where('company_id', $companyId)->exists(), 404);

        DB::table('employee_profiles')->where('user_id', $userId)->update([
            ...$data,
            'work_days' => json_encode($data['work_days'] ?? []),
            'punctuality_tolerance_minutes' => 5,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Configuración laboral actualizada.');
    }

    public function payPayroll(Request $request, string $userId): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payroll_period' => 'required|date_format:Y-m-d',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);
        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);
        abort_unless(DB::table('users')->where('id', $userId)->where('company_id', $companyId)->exists(), 404);

        DB::table('employee_payments')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'company_id' => $companyId,
            'amount' => $data['amount'],
            'payment_date' => $data['payment_date'],
            'payroll_period' => $data['payroll_period'],
            'concept' => 'Planilla '.Carbon::parse($data['payroll_period'])->translatedFormat('F Y'),
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pago de planilla registrado.');
    }

    /**
     * Removes a selected payroll period only for controlled test resets.
     * A real month should normally remain available as payment/audit history.
     */
    public function resetPayrollPeriod(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'payroll_period' => 'required|date_format:Y-m-d',
            'confirmation' => 'required|string',
        ]);
        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);

        $periodStart = Carbon::parse($data['payroll_period'])->startOfMonth();
        $expectedConfirmation = 'REINICIAR '.$periodStart->format('Y-m');
        abort_unless(trim(mb_strtoupper($data['confirmation'])) === $expectedConfirmation, 422, 'La confirmación no coincide con el mes a reiniciar.');

        DB::transaction(function () use ($companyId, $periodStart) {
            $periodEnd = $periodStart->copy()->endOfMonth();
            $earnedStars = DB::table('employee_attendance')
                ->where('company_id', $companyId)
                ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->select('user_id', DB::raw('COALESCE(SUM(stars_earned), 0) as stars'))
                ->groupBy('user_id')
                ->get();

            foreach ($earnedStars as $employee) {
                DB::table('employee_profiles')
                    ->where('user_id', $employee->user_id)
                    ->update([
                        'stars_accumulated' => DB::raw('GREATEST(0, stars_accumulated - '.((int) $employee->stars).')'),
                        'updated_at' => now(),
                    ]);
            }

            DB::table('employee_attendance')
                ->where('company_id', $companyId)
                ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->delete();

            DB::table('employee_payments')
                ->where('company_id', $companyId)
                ->where('payroll_period', $periodStart->toDateString())
                ->delete();
        });

        return back()->with('success', 'Se reinició el mes seleccionado. Se borraron asistencias y pagos de prueba, incluyendo sus fotos asociadas.');
    }

    /**
     * Register a salary/payment for an employee.
     */
    public function storePayment(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'user_id'      => 'required|uuid',
            'amount'       => 'required|numeric',
            'concept'      => 'required|string',
            'payment_date' => 'required|date',
        ]);

        $companyId = auth()->user()?->user?->company_id;
        abort_unless($companyId, 403);
        abort_unless(DB::table('users')->where('id', $request->user_id)->where('company_id', $companyId)->exists(), 422);

        DB::table('employee_payments')->insert([
            'id'           => (string) Str::uuid(),
            'user_id'      => $request->user_id,
            'company_id'   => $companyId,
            'amount'       => $request->amount,
            'payment_date' => $request->payment_date,
            'concept'      => $request->concept,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return back();
    }
}
