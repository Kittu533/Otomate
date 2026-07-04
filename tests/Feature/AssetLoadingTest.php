<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_dashboard_includes_vite_css_asset(): void
    {
        $customerUser = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        Customer::create([
            'user_id' => $customerUser->id,
            'name' => 'Budi',
            'phone' => fake()->numerify('08##########'),
            'address' => 'Jl. Bengkel 1',
        ]);

        $response = $this->actingAs($customerUser)
            ->get(route('customer.dashboard'));

        $response->assertOk();

        $this->assertMatchesRegularExpression(
            '#(?:/build/assets/app-[^"]+\.css|/@vite/client)#',
            $response->getContent(),
        );
    }
}
