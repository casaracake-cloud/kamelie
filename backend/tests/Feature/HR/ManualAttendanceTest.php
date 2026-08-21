<?php

namespace Tests\Feature\HR;

use App\Http\Middleware\EnsurePermission;
use App\Modules\Identity\Infrastructure\Models\IdentityModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ManualAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_attendance_uses_the_numeric_database_id_and_is_listed(): void
    {
        $companyId = (string) Str::uuid();
        $roleId = (string) Str::uuid();
        $identityId = (string) Str::uuid();
        $userId = (string) Str::uuid();

        DB::table('companies')->insert([
            'id' => $companyId,
            'name' => 'Kamelie Test',
            'tax_identifier' => 'TEST-HR-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('roles')->insert([
            'id' => $roleId,
            'company_id' => $companyId,
            'name' => 'Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('identities')->insert([
            'id' => $identityId,
            'email' => 'hr-test@kamelie.io',
            'password_hash' => 'not-used-in-this-test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('users')->insert([
            'id' => $userId,
            'identity_id' => $identityId,
            'company_id' => $companyId,
            'role_id' => $roleId,
            'first_name' => 'Ana',
            'last_name' => 'Pastelera',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs(IdentityModel::findOrFail($identityId))
            ->withoutMiddleware(EnsurePermission::class)
            ->post('/attendance/manual', [
                'user_id' => $userId,
                'date' => '2026-07-25',
                'clock_in_time' => '07:30',
                'clock_out_time' => '12:30',
            ])
            ->assertRedirect(route('hr.employees'));

        $attendance = DB::table('employee_attendance')->first();
        $this->assertIsInt($attendance->id);
        $this->assertSame($userId, $attendance->user_id);
        $this->assertSame('07:30', substr($attendance->clock_in_time, 0, 5));
        $this->assertSame('12:30', substr($attendance->clock_out_time, 0, 5));

        $response = $this->get('/hr/employees', ['X-Inertia' => 'true'])
            ->assertOk()
            ->assertJsonPath('props.attendances.0.user_id', $userId);

        $this->assertSame('07:30', substr($response->json('props.attendances.0.clock_in_time'), 0, 5));
        $this->assertSame('12:30', substr($response->json('props.attendances.0.clock_out_time'), 0, 5));
    }
}
