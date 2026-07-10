<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Kendaraan;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoOperationalSeeder extends Seeder
{
    public function run(): void
    {
        $customerUser = User::where('email', 'customer@example.test')->first();
        $mekanik = User::where('email', 'mekanik@example.test')->first();
        $admin = User::where('email', 'admin@example.test')->first();

        $products = Product::query()
            ->whereIn('name', ['Tune Up', 'Oli Mesin', 'Busi'])
            ->get()
            ->keyBy('name');

        if (! $customerUser || ! $mekanik || ! $admin || $products->count() < 3) {
            return;
        }

        $demoCustomer = Customer::updateOrCreate(
            ['phone' => '08123456789'],
            [
                'user_id' => $customerUser->id,
                'name' => 'Customer Demo',
                'address' => 'Jl. Demo Bengkel 1',
            ],
        );

        $demoVehicles = [
            $this->upsertVehicle($demoCustomer->id, 'B 1234 CD', 'Honda', 'Beat', 2024, 6800),
            $this->upsertVehicle($demoCustomer->id, 'B 6789 EF', 'Yamaha', 'NMAX', 2023, 9100),
        ];

        $historyRecords = [
            [
                'code' => 'BK-DEMO-0101',
                'vehicle' => $demoVehicles[0],
                'days_ago' => 45,
                'time' => '08:30',
                'complaint' => 'Servis rutin 1.000 km',
                'odometer' => 1000,
                'details' => [['Tune Up', 1], ['Oli Mesin', 1]],
            ],
            [
                'code' => 'BK-DEMO-0102',
                'vehicle' => $demoVehicles[0],
                'days_ago' => 30,
                'time' => '09:00',
                'complaint' => 'Tarikan berat dan ganti oli',
                'odometer' => 2800,
                'details' => [['Tune Up', 1], ['Oli Mesin', 1], ['Busi', 1]],
            ],
            [
                'code' => 'BK-DEMO-0103',
                'vehicle' => $demoVehicles[1],
                'days_ago' => 18,
                'time' => '10:00',
                'complaint' => 'CVT berisik saat akselerasi',
                'odometer' => 6200,
                'details' => [['Tune Up', 1], ['Busi', 1]],
            ],
            [
                'code' => 'BK-DEMO-0104',
                'vehicle' => $demoVehicles[1],
                'days_ago' => 10,
                'time' => '11:00',
                'complaint' => 'Servis berkala dan cek rem depan',
                'odometer' => 7600,
                'details' => [['Tune Up', 1], ['Oli Mesin', 1]],
            ],
        ];

        foreach ($historyRecords as $record) {
            $serviceDate = now()->subDays($record['days_ago']);
            $service = $this->upsertService(
                $record['vehicle'],
                $mekanik->id,
                $serviceDate->toDateString(),
                $record['complaint'],
                'done',
                $record['odometer'],
            );

            $total = $this->syncServiceDetails($service, $products->all(), $record['details']);
            $service->update(['total_biaya' => $total]);

            Payment::updateOrCreate(
                ['service_id' => $service->id, 'metode' => 'cash'],
                [
                    'jumlah' => $total,
                    'tanggal' => $serviceDate->toDateString(),
                    'status' => 'lunas',
                    'provider' => null,
                    'reference' => null,
                    'sync_status' => null,
                ],
            );

            ServiceBooking::updateOrCreate(
                ['booking_code' => $record['code']],
                [
                    'customer_id' => $demoCustomer->id,
                    'kendaraan_id' => $record['vehicle']->id,
                    'preferred_date' => $serviceDate->copy()->subDay()->toDateString(),
                    'preferred_time' => $record['time'],
                    'complaint' => $record['complaint'],
                    'status' => 'done',
                    'service_id' => $service->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => $serviceDate->copy()->subDay()->setTime(15, 0),
                    'review_note' => 'Booking demo selesai.',
                    'assigned_mekanik_id' => $mekanik->id,
                    'confirmed_capacity_snapshot' => 1,
                    'check_in_at' => $serviceDate->copy()->setTime(8, 30),
                    'inspection_at' => $serviceDate->copy()->setTime(9, 0),
                    'started_at' => $serviceDate->copy()->setTime(9, 30),
                    'ready_at' => $serviceDate->copy()->setTime(11, 0),
                    'completed_at' => $serviceDate->copy()->setTime(11, 30),
                ],
            );
        }

        $workshopCustomers = [
            [
                'phone' => '08123456001',
                'name' => 'Andi Pratama',
                'address' => 'Jl. Melati 12',
                'vehicle' => ['B 2345 GH', 'Honda', 'Vario', 2022, 12400],
            ],
            [
                'phone' => '08123456002',
                'name' => 'Siti Lestari',
                'address' => 'Jl. Kenanga 9',
                'vehicle' => ['B 3456 JK', 'Suzuki', 'Nex', 2021, 15800],
            ],
            [
                'phone' => '08123456003',
                'name' => 'Rian Saputra',
                'address' => 'Jl. Anggrek 7',
                'vehicle' => ['B 4567 LM', 'Yamaha', 'Aerox', 2023, 9800],
            ],
        ];

        $activeVehicles = [$demoVehicles[0], $demoVehicles[1]];

        foreach ($workshopCustomers as $workshopCustomer) {
            $customer = Customer::updateOrCreate(
                ['phone' => $workshopCustomer['phone']],
                [
                    'user_id' => null,
                    'name' => $workshopCustomer['name'],
                    'address' => $workshopCustomer['address'],
                ],
            );

            $activeVehicles[] = $this->upsertVehicle(
                $customer->id,
                $workshopCustomer['vehicle'][0],
                $workshopCustomer['vehicle'][1],
                $workshopCustomer['vehicle'][2],
                $workshopCustomer['vehicle'][3],
                $workshopCustomer['vehicle'][4],
            );
        }

        $activeRecords = [
            [
                'code' => 'BK-DEMO-0201',
                'customer' => $demoCustomer,
                'vehicle' => $activeVehicles[0],
                'time' => '08:00',
                'complaint' => 'Ganti oli dan cek rem belakang',
                'status' => 'queued',
                'booking_status' => 'assigned',
                'odometer' => 6400,
                'details' => [['Tune Up', 1], ['Oli Mesin', 1]],
            ],
            [
                'code' => 'BK-DEMO-0202',
                'customer' => $demoCustomer,
                'vehicle' => $activeVehicles[1],
                'time' => '09:00',
                'complaint' => 'CVT berisik saat jalan pelan',
                'status' => 'inspection',
                'booking_status' => 'inspection',
                'odometer' => 8900,
                'details' => [['Tune Up', 1]],
            ],
            [
                'code' => 'BK-DEMO-0203',
                'customer' => Customer::where('phone', '08123456001')->firstOrFail(),
                'vehicle' => $activeVehicles[2],
                'time' => '10:00',
                'complaint' => 'Starter susah dan aki drop',
                'status' => 'checked_in',
                'booking_status' => 'checked_in',
                'odometer' => 12200,
                'details' => [['Busi', 1]],
            ],
            [
                'code' => 'BK-DEMO-0204',
                'customer' => Customer::where('phone', '08123456002')->firstOrFail(),
                'vehicle' => $activeVehicles[3],
                'time' => '13:00',
                'complaint' => 'Mesin brebet saat akselerasi',
                'status' => 'in_progress',
                'booking_status' => 'in_progress',
                'odometer' => 15400,
                'details' => [['Tune Up', 1], ['Busi', 1]],
            ],
            [
                'code' => 'BK-DEMO-0205',
                'customer' => Customer::where('phone', '08123456003')->firstOrFail(),
                'vehicle' => $activeVehicles[4],
                'time' => '15:00',
                'complaint' => 'Unit siap ambil setelah servis besar',
                'status' => 'ready_for_pickup',
                'booking_status' => 'ready_for_pickup',
                'odometer' => 9700,
                'details' => [['Tune Up', 1], ['Oli Mesin', 1], ['Busi', 1]],
            ],
        ];

        foreach ($activeRecords as $record) {
            $service = $this->upsertService(
                $record['vehicle'],
                $mekanik->id,
                today()->toDateString(),
                $record['complaint'],
                $record['status'],
                $record['odometer'],
            );

            $total = $this->syncServiceDetails($service, $products->all(), $record['details']);
            $service->update(['total_biaya' => $total]);

            $timeline = [
                'queued' => [],
                'checked_in' => ['check_in_at' => now()->setTime(10, 0)],
                'inspection' => [
                    'check_in_at' => now()->setTime(9, 0),
                    'inspection_at' => now()->setTime(9, 30),
                ],
                'in_progress' => [
                    'check_in_at' => now()->setTime(13, 0),
                    'inspection_at' => now()->setTime(13, 20),
                    'started_at' => now()->setTime(13, 45),
                ],
                'ready_for_pickup' => [
                    'check_in_at' => now()->setTime(15, 0),
                    'inspection_at' => now()->setTime(15, 15),
                    'started_at' => now()->setTime(15, 30),
                    'ready_at' => now()->setTime(16, 45),
                ],
            ];

            ServiceBooking::updateOrCreate(
                ['booking_code' => $record['code']],
                [
                    'customer_id' => $record['customer']->id,
                    'kendaraan_id' => $record['vehicle']->id,
                    'preferred_date' => today()->toDateString(),
                    'preferred_time' => $record['time'],
                    'complaint' => $record['complaint'],
                    'status' => $record['booking_status'],
                    'service_id' => $service->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->subHours(2),
                    'review_note' => 'Masuk antrian demo mekanik.',
                    'assigned_mekanik_id' => $mekanik->id,
                    'confirmed_capacity_snapshot' => 1,
                    ...$timeline[$record['status']],
                ],
            );
        }
    }

    private function upsertVehicle(
        int $customerId,
        string $platNomor,
        string $merk,
        string $model,
        int $tahun,
        int $odometer
    ): Kendaraan {
        return Kendaraan::updateOrCreate(
            ['customer_id' => $customerId, 'plat_nomor' => $platNomor],
            [
                'jenis' => 'motor',
                'merk' => $merk,
                'model' => $model,
                'tahun' => $tahun,
                'odometer_terakhir' => $odometer,
            ],
        );
    }

    private function upsertService(
        Kendaraan $vehicle,
        int $mekanikId,
        string $date,
        string $complaint,
        string $status,
        int $odometer
    ): Service {
        return Service::updateOrCreate(
            [
                'kendaraan_id' => $vehicle->id,
                'tanggal' => $date,
                'keluhan' => $complaint,
            ],
            [
                'mekanik_id' => $mekanikId,
                'assigned_mekanik_id' => $mekanikId,
                'status' => 'submitted',
                'operational_status' => $status,
                'odometer_saat_service' => $odometer,
                'total_biaya' => 0,
            ],
        );
    }

    /**
     * @param  array<string, Product>  $products
     * @param  array<int, array{0:string,1:int}>  $details
     */
    private function syncServiceDetails(Service $service, array $products, array $details): float
    {
        $total = 0;

        foreach ($details as [$name, $qty]) {
            $product = $products[$name];
            $subtotal = (float) $product->harga * $qty;

            $service->serviceDetails()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'qty' => $qty,
                    'harga_satuan' => $product->harga,
                    'hpp_snapshot' => 0,
                    'subtotal' => $subtotal,
                ],
            );

            $total += $subtotal;
        }

        return $total;
    }
}
