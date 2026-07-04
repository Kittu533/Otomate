<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Kategori;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_review_for_own_service(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        $this->actingAs($customerUser)
            ->post(route('customer.services.reviews.store', $service), [
                'rating' => 5,
                'review' => 'Servis cepat dan rapi.',
            ])
            ->assertRedirect(route('customer.services.show', $service));

        $this->assertDatabaseHas('service_reviews', [
            'service_id' => $service->id,
            'customer_id' => $service->kendaraan->customer->id,
            'rating' => 5,
            'review' => 'Servis cepat dan rapi.',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $customerUser->id,
            'action' => 'service_review.created',
            'subject_type' => 'ServiceReview',
        ]);
    }

    public function test_customer_cannot_review_other_customers_service(): void
    {
        [$customerUser] = $this->makeCustomerService('customer-a@example.test');
        [, $serviceOther] = $this->makeCustomerService('customer-b@example.test');

        $this->actingAs($customerUser)
            ->post(route('customer.services.reviews.store', $serviceOther), [
                'rating' => 4,
                'review' => 'Bukan service saya',
            ])
            ->assertForbidden();
    }

    public function test_customer_cannot_review_same_service_twice(): void
    {
        [$customerUser, $service] = $this->makeCustomerService('customer-a@example.test');

        $this->actingAs($customerUser)
            ->post(route('customer.services.reviews.store', $service), [
                'rating' => 5,
                'review' => 'Review pertama',
            ])
            ->assertRedirect(route('customer.services.show', $service));

        $this->from(route('customer.services.show', $service))
            ->post(route('customer.services.reviews.store', $service), [
                'rating' => 4,
                'review' => 'Review kedua',
            ])
            ->assertRedirect(route('customer.services.show', $service))
            ->assertSessionHasErrors('service');

        $this->assertDatabaseCount('service_reviews', 1);
    }

    public function test_admin_and_owner_can_view_service_review_resource(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/service-reviews')
            ->assertOk();

        $this->actingAs($owner)
            ->get('/admin/service-reviews')
            ->assertOk();
    }

    /**
     * @return array{0: User, 1: Service}
     */
    private function makeCustomerService(string $email): array
    {
        $customerUser = User::factory()->create([
            'email' => $email,
            'role' => 'customer',
            'is_active' => true,
        ]);

        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'user_id' => $customerUser->id,
            'name' => 'Customer ' . $email,
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        $kendaraan = Kendaraan::create([
            'customer_id' => $customer->id,
            'jenis' => 'motor',
            'merk' => 'Honda',
            'model' => 'Beat',
            'plat_nomor' => fake()->bothify('B #### ??'),
            'tahun' => 2024,
            'odometer_terakhir' => 1200,
        ]);

        $kategori = Kategori::create([
            'name' => 'Jasa ' . fake()->unique()->word(),
            'tipe' => 'jasa',
        ]);

        $product = Product::create([
            'kategori_id' => $kategori->id,
            'name' => 'Tune Up',
            'harga' => 125000,
            'satuan' => 'paket',
            'tipe' => 'jasa',
        ]);

        $service = Service::create([
            'kendaraan_id' => $kendaraan->id,
            'mekanik_id' => $mekanik->id,
            'assigned_mekanik_id' => $mekanik->id,
            'tanggal' => now()->toDateString(),
            'keluhan' => 'Servis rutin',
            'status' => 'submitted',
            'operational_status' => 'done',
            'odometer_saat_service' => 1500,
            'total_biaya' => 125000,
        ]);

        ServiceDetail::create([
            'service_id' => $service->id,
            'product_id' => $product->id,
            'qty' => 1,
            'harga_satuan' => 125000,
            'subtotal' => 125000,
        ]);

        return [$customerUser, $service->fresh(['kendaraan.customer'])];
    }
}
