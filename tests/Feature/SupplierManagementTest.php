<?php

namespace Tests\Feature;

use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\EditSupplier;
use App\Models\AuditLog;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_supplier_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateSupplier::class)
            ->fillForm([
                'name' => 'PT Sumber Oli',
                'phone' => '08111111111',
                'address' => 'Jl. Industri 1',
                'notes' => 'Supplier utama',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $supplier = Supplier::query()->where('name', 'PT Sumber Oli')->firstOrFail();

        $this->assertSame('08111111111', $supplier->phone);
        $this->assertTrue($supplier->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'supplier.created',
            'subject_type' => 'Supplier',
            'subject_id' => $supplier->id,
        ]);
    }

    public function test_admin_can_update_and_deactivate_supplier_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $supplier = Supplier::create([
            'name' => 'PT Sumber Oli',
            'phone' => '08111111111',
            'address' => 'Jl. Industri 1',
            'notes' => 'Supplier utama',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(EditSupplier::class, ['record' => $supplier->id])
            ->fillForm([
                'name' => 'PT Sumber Oli Baru',
                'phone' => '08222222222',
                'address' => 'Jl. Industri 2',
                'notes' => 'Nonaktif sementara',
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $supplier->refresh();

        $this->assertSame('PT Sumber Oli Baru', $supplier->name);
        $this->assertFalse($supplier->is_active);

        $audit = AuditLog::query()
            ->where('action', 'supplier.updated')
            ->where('subject_id', $supplier->id)
            ->firstOrFail();

        $this->assertSame('PT Sumber Oli', $audit->before_data['name']);
        $this->assertSame('PT Sumber Oli Baru', $audit->after_data['name']);
        $this->assertFalse($audit->after_data['is_active']);
    }

    public function test_owner_cannot_access_supplier_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/suppliers')
            ->assertForbidden();
    }
}
