<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoOperationalSeeder extends Seeder
{
    public function run(): void
    {
        $customerUser = User::where('email', 'customer@example.test')->first();

        $customer = Customer::updateOrCreate(
            ['phone' => '08123456789'],
            [
                'user_id' => $customerUser?->id,
                'name' => 'Customer Demo',
                'address' => 'Jl. Demo Bengkel 1',
            ],
        );

        Kendaraan::updateOrCreate(
            ['customer_id' => $customer->id, 'plat_nomor' => 'B 1234 CD'],
            [
                'jenis' => 'motor',
                'merk' => 'Honda',
                'model' => 'Beat',
                'tahun' => 2024,
                'odometer_terakhir' => 1200,
            ],
        );
    }
}
