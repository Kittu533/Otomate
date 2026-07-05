<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityBaselineTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_from_protected_pages(): void
    {
        $this->get('/mekanik')->assertRedirect(route('login'));
        $this->get('/customer/services')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_login_page_shows_admin_owner_only_hint(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Hanya untuk admin dan owner.')
            ->assertSee('/login');
    }

    public function test_admin_panel_theme_entrypoint_exists(): void
    {
        $this->assertFileExists(resource_path('css/filament/admin/theme.css'));
    }

    public function test_admin_panel_theme_defines_owner_widget_styles(): void
    {
        $theme = file_get_contents(resource_path('css/filament/admin/theme.css'));

        $this->assertIsString($theme);
        $this->assertStringContainsString('owner-shell', $theme);
        $this->assertStringContainsString('owner-toolbar', $theme);
        $this->assertStringContainsString('owner-field', $theme);
        $this->assertStringContainsString('owner-pill', $theme);
        $this->assertStringContainsString('owner-card', $theme);
        $this->assertStringContainsString('owner-button-secondary', $theme);
    }

    public function test_mekanik_and_customer_cannot_access_filament_panel(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)->get('/admin')->assertForbidden();

        auth()->logout();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_customer_cannot_access_admin_or_mekanik_or_owner_routes(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)->get('/internal/admin-check')->assertForbidden();
        $this->get(route('mekanik.customers.create'))->assertForbidden();
        $this->get('/admin/owner-transaction-history')->assertForbidden();
    }

    public function test_mekanik_cannot_void_transactions(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)
            ->get('/admin/transactions')
            ->assertForbidden();
    }

    public function test_owner_cannot_crud_master_data(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/users')
            ->assertForbidden();

        $this->get('/admin/kategoris')->assertForbidden();
        $this->get('/admin/products')->assertForbidden();
        $this->get('/admin/stoks')->assertForbidden();
    }

    public function test_sensitive_mutation_creates_audit_row_without_password(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Audit User',
                'email' => 'audit-user@example.test',
                'phone' => '08111111111',
                'role' => 'mekanik',
                'is_active' => true,
                'password' => 'supersecret',
                'password_confirmation' => 'supersecret',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $audit = AuditLog::query()
            ->where('action', 'user.created')
            ->latest('id')
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $audit->after_data);
        $this->assertArrayNotHasKey('password_confirmation', $audit->after_data);
    }

    public function test_mutating_routes_use_non_get_methods(): void
    {
        $routes = collect(Route::getRoutes())->map(fn ($route) => [
            'uri' => $route->uri(),
            'methods' => $route->methods(),
        ]);

        $this->assertTrue(
            $routes->contains(fn (array $route) => $route['uri'] === 'mekanik/customers' && in_array('POST', $route['methods'], true))
        );
        $this->assertTrue(
            $routes->contains(fn (array $route) => $route['uri'] === 'mekanik/services' && in_array('POST', $route['methods'], true))
        );
        $this->assertTrue(
            $routes->contains(fn (array $route) => $route['uri'] === 'mekanik/payments' && in_array('POST', $route['methods'], true))
        );
    }
}
