<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_authenticated_customer_is_redirected_from_login_to_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get('/login')
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_authenticated_admin_is_redirected_from_login_to_admin_panel(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect('/admin');
    }

    public function test_admin_can_log_in_and_access_filament_panel(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
    }

    public function test_customer_gets_forbidden_from_admin_route_guard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get('/internal/admin-check')
            ->assertForbidden();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $inactive = User::factory()->create([
            'email' => 'inactive@example.test',
            'is_active' => false,
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => $inactive->email,
                'password' => 'password',
            ])
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_mekanik_cannot_access_filament_panel(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_inactive_logged_in_user_is_redirected_to_login(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik);

        $mekanik->update(['is_active' => false]);

        $this->get('/mekanik')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_non_admin_login_ignores_admin_intended_url(): void
    {
        $mekanik = User::factory()->create([
            'email' => 'mekanik@example.test',
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->withSession(['url.intended' => '/admin'])
            ->post('/login', [
                'email' => $mekanik->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('mekanik.dashboard'));
    }

    public function test_login_is_rate_limited_after_repeated_failed_attempts(): void
    {
        $email = 'locked@example.test';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/login')
                ->post('/login', [
                    'email' => $email,
                    'password' => 'wrong-password',
                ])
                ->assertRedirect('/login');
        }

        $response = $this->from('/login')
            ->post('/login', [
                'email' => $email,
                'password' => 'wrong-password',
            ]);

        $response
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            session('errors')->first('email'),
        );

        $audit = AuditLog::query()
            ->where('action', 'auth.login_locked')
            ->latest('id')
            ->firstOrFail();

        $this->assertNull($audit->actor_user_id);
        $this->assertSame($email, $audit->after_data['email']);
        $this->assertSame(5, $audit->after_data['attempts']);

        RateLimiter::clear(strtolower($email).'|127.0.0.1');
    }
}
