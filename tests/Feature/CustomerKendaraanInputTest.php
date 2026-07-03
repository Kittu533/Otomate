<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerKendaraanInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_mekanik_can_create_customer_and_kendaraan(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.customers.store'), [
                'customer_name' => 'Budi',
                'customer_phone' => '08123456789',
                'customer_address' => 'Jl. Bengkel 1',
                'jenis' => 'motor',
                'merk' => 'Honda',
                'model' => 'Beat',
                'plat_nomor' => 'B 1234 CD',
                'tahun' => 2024,
                'odometer_terakhir' => 1200,
            ])
            ->assertRedirect();

        $customer = Customer::query()->where('phone', '08123456789')->firstOrFail();
        $kendaraan = Kendaraan::query()->where('customer_id', $customer->id)->firstOrFail();

        $this->assertSame('Budi', $customer->name);
        $this->assertSame('Honda', $kendaraan->merk);
        $this->assertSame('B 1234 CD', $kendaraan->plat_nomor);

        $this->get(route('mekanik.customers.show', $customer))
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Honda')
            ->assertSee('B 1234 CD');
    }

    public function test_duplicate_phone_reuses_existing_customer(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'name' => 'Budi Lama',
            'phone' => '08123456789',
            'address' => 'Alamat Lama',
        ]);

        $this->actingAs($mekanik)
            ->post(route('mekanik.customers.store'), [
                'customer_name' => 'Budi Baru',
                'customer_phone' => '08123456789',
                'customer_address' => 'Alamat Baru',
                'jenis' => 'mobil',
                'merk' => 'Toyota',
                'model' => 'Avanza',
                'plat_nomor' => 'B 9876 EF',
                'tahun' => 2022,
                'odometer_terakhir' => 15000,
            ])
            ->assertRedirect(route('mekanik.customers.show', $customer));

        $customer->refresh();

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame('Budi Lama', $customer->name);
        $this->assertSame('Alamat Lama', $customer->address);
        $this->assertSame(1, $customer->kendaraans()->count());
        $this->assertDatabaseHas('kendaraans', [
            'customer_id' => $customer->id,
            'merk' => 'Toyota',
            'plat_nomor' => 'B 9876 EF',
        ]);
    }

    public function test_only_mekanik_can_use_customer_kendaraan_workflow(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('mekanik.customers.create'))
            ->assertForbidden();

        auth()->logout();

        $this->post(route('mekanik.customers.store'), [])
            ->assertRedirect(route('login'));
    }
}
