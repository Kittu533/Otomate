<?php

namespace Tests\Feature;

use App\Filament\Resources\Kategoris\Pages\CreateKategori;
use App\Filament\Resources\Kategoris\Pages\EditKategori;
use App\Filament\Resources\Kategoris\Pages\ListKategoris;
use App\Models\AuditLog;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KategoriManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_kategori_with_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateKategori::class)
            ->fillForm([
                'name' => 'Oli',
                'tipe' => 'produk',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $kategori = Kategori::query()->where('name', 'Oli')->firstOrFail();

        $this->assertSame('produk', $kategori->tipe);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'kategori.created',
            'subject_type' => 'Kategori',
            'subject_id' => $kategori->id,
        ]);
    }

    public function test_duplicate_kategori_name_is_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        $this->actingAs($admin);

        Livewire::test(CreateKategori::class)
            ->fillForm([
                'name' => 'Oli',
                'tipe' => 'jasa',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'unique',
            ]);
    }

    public function test_admin_can_update_and_delete_kategori_with_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kategori = Kategori::create([
            'name' => 'Oli',
            'tipe' => 'produk',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditKategori::class, ['record' => $kategori->id])
            ->fillForm([
                'name' => 'Servis Berkala',
                'tipe' => 'jasa',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $kategori->refresh();

        $this->assertSame('Servis Berkala', $kategori->name);
        $this->assertSame('jasa', $kategori->tipe);

        Livewire::test(ListKategoris::class)
            ->callTableAction('delete', $kategori);

        $this->assertModelMissing($kategori);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'kategori.updated',
            'subject_type' => 'Kategori',
            'subject_id' => $kategori->id,
        ]);

        $deletedAudit = AuditLog::query()
            ->where('action', 'kategori.deleted')
            ->where('subject_id', $kategori->id)
            ->firstOrFail();

        $this->assertSame('Servis Berkala', $deletedAudit->before_data['name']);
        $this->assertSame('jasa', $deletedAudit->before_data['tipe']);
    }

    public function test_owner_cannot_access_kategori_resource(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get('/admin/kategoris')
            ->assertForbidden();
    }
}
