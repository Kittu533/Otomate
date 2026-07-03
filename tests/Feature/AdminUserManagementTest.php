<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_user_with_hashed_password_and_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Mekanik Baru',
                'email' => 'mekanik-baru@example.test',
                'phone' => '08123456789',
                'role' => 'mekanik',
                'is_active' => true,
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()
            ->where('email', 'mekanik-baru@example.test')
            ->firstOrFail();

        $this->assertSame('Mekanik Baru', $user->name);
        $this->assertSame('mekanik', $user->role);
        $this->assertTrue(Hash::check('password-baru', $user->password));

        $audit = AuditLog::query()
            ->where('action', 'user.created')
            ->where('subject_id', $user->id)
            ->firstOrFail();

        $this->assertSame($admin->id, $audit->actor_user_id);
        $this->assertArrayNotHasKey('password', $audit->after_data);
        $this->assertArrayNotHasKey('password_confirmation', $audit->after_data);
        $this->assertSame('mekanik', $audit->after_data['role']);
    }

    public function test_customer_cannot_access_user_resource(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->actingAs($customer)
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_admin_can_update_disable_and_reset_user_password_with_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'target-user@example.test',
            'role' => 'mekanik',
            'is_active' => true,
            'password' => 'password',
        ]);

        $oldPasswordHash = $user->password;

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $user->getKey()])
            ->fillForm([
                'name' => 'Target User Updated',
                'email' => 'target-user@example.test',
                'phone' => '08999999999',
                'role' => 'owner',
                'is_active' => false,
                'password' => 'password-reset',
                'password_confirmation' => 'password-reset',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();

        $this->assertSame('Target User Updated', $user->name);
        $this->assertSame('owner', $user->role);
        $this->assertFalse($user->is_active);
        $this->assertNotSame($oldPasswordHash, $user->password);
        $this->assertTrue(Hash::check('password-reset', $user->password));

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'user.updated',
            'subject_type' => 'User',
            'subject_id' => $user->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'user.disabled',
            'subject_type' => 'User',
            'subject_id' => $user->id,
        ]);

        $passwordResetAudit = AuditLog::query()
            ->where('action', 'user.password_reset')
            ->where('subject_id', $user->id)
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $passwordResetAudit->after_data);
        $this->assertArrayNotHasKey('password_confirmation', $passwordResetAudit->after_data);

        $this->post('/logout');

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password-reset',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
