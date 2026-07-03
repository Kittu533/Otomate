<?php

namespace Tests\Feature;

use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_mekanik_can_login_from_standard_login_page(): void
    {
        $this->seed(UserSeeder::class);

        $this->post(route('login.store'), [
            'email' => 'mekanik@example.test',
            'password' => 'password',
        ])->assertRedirect(route('mekanik.dashboard'));

        $this->assertAuthenticated();
    }

    public function test_seeded_customer_can_login_from_standard_login_page(): void
    {
        $this->seed(UserSeeder::class);

        $this->post(route('login.store'), [
            'email' => 'customer@example.test',
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticated();
    }
}
