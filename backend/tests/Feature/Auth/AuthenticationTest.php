<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private string $companyId;
    private string $email = 'test@kamelie.io';
    private string $password = 'secret123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->companyId = (string) Str::uuid();
        $this->seedTestUser();
    }

    private function seedTestUser(): void
    {
        DB::table('companies')->insert([
            'id'         => $this->companyId,
            'name'       => 'Kamelie Test',
            'tax_identifier' => 'TEST-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roleId = (string) Str::uuid();
        DB::table('roles')->insert([
            'id'         => $roleId,
            'company_id' => $this->companyId,
            'name'       => 'Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $identityId = (string) Str::uuid();
        DB::table('identities')->insert([
            'id'            => $identityId,
            'email'         => $this->email,
            'password_hash' => Hash::make($this->password),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        DB::table('users')->insert([
            'id'          => (string) Str::uuid(),
            'identity_id' => $identityId,
            'company_id'  => $this->companyId,
            'role_id'     => $roleId,
            'first_name'  => 'Test',
            'last_name'   => 'User',
            'status'      => 'active',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function user_can_login_with_valid_credentials(): void
    {
        $response = $this->withSession(['_token' => 'test_token'])->post('/login', [
            'email'    => $this->email,
            'password' => $this->password,
            '_token'   => 'test_token',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function login_fails_with_wrong_password(): void
    {
        $response = $this->withSession(['_token' => 'test_token'])->post('/login', [
            'email'    => $this->email,
            'password' => 'wrong-password',
            '_token'   => 'test_token',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function login_fails_with_nonexistent_email(): void
    {
        $response = $this->withSession(['_token' => 'test_token'])->post('/login', [
            'email'    => 'nobody@kamelie.io',
            'password' => $this->password,
            '_token'   => 'test_token',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_logout(): void
    {
        $this->withSession(['_token' => 'test_token'])->post('/login', [
            'email'    => $this->email,
            'password' => $this->password,
            '_token'   => 'test_token',
        ]);

        $this->assertAuthenticated();

        $this->withSession(['_token' => 'test_token'])->post('/logout', [
            '_token' => 'test_token',
        ]);
        $this->assertGuest();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_is_redirected_from_dashboard(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function pos_routes_require_authentication(): void
    {
        // Without any session, POS API should return 401
        $response = $this->getJson('/api/pos/products');
        $response->assertStatus(401);

        $response = $this->postJson('/api/pos/tickets', []);
        $response->assertStatus(401);
    }
}


