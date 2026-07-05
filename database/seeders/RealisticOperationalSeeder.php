<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Kategori;
use App\Models\Kendaraan;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\ServiceDetail;
use App\Models\ServiceReminder;
use App\Models\ServiceReminderRule;
use App\Models\Stok;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RealisticOperationalSeeder extends Seeder
{
    private int $bookingSequence = 10000;

    /** @var list<string> */
    private array $slotTimes = ['08:00', '09:00', '10:00', '11:00', '13:00', '14:00', '15:00', '16:00'];

    /** @var list<string> */
    private array $complaints = [
        'Servis rutin',
        'Mesin brebet saat gas',
        'Rem kurang pakem',
        'CVT berisik',
        'Lampu utama redup',
        'Starter susah pagi hari',
        'Oli bocor ringan',
        'Tarikan berat saat tanjakan',
        'Getaran berlebih di stang',
        'Aki cepat soak',
    ];

    public function run(): void
    {
        $months = max(3, (int) config('workshop.demo.operational_months', 24));
        $serviceTarget = max(20, (int) config('workshop.demo.service_target', 700));
        $customerTarget = max(20, (int) config('workshop.demo.customer_target', 280));
        $loginCustomerTarget = min($customerTarget, max(5, (int) config('workshop.demo.login_customer_target', 24)));

        $actors = $this->seedSupportUsers();
        $products = $this->seedSupportProducts();
        $rules = $this->seedReminderRules();
        $vehicles = $this->seedCustomersAndVehicles($customerTarget, $loginCustomerTarget);

        $seeded = $this->seedOperationalFlow(
            $vehicles,
            $actors['admins'],
            $actors['owners'],
            $actors['mechanics'],
            $products['jasa'],
            $products['barang'],
            $months,
            $serviceTarget,
        );

        $this->seedStandaloneBookings(
            $vehicles,
            $actors['admins'],
            $actors['mechanics'],
            $months,
            max(40, (int) ceil($serviceTarget * 0.3)),
        );

        $this->seedReminders($seeded['doneServices'], $rules);
        $this->seedExpenseTransactions($actors['admins'], $actors['owners'], $months);
        $this->updateVehicleOdometers();
        $this->markCriticalStock($products['barang']);
    }

    /**
     * @return array{owners:Collection<int, User>,admins:Collection<int, User>,mechanics:Collection<int, User>}
     */
    private function seedSupportUsers(): array
    {
        $owners = User::query()->where('role', 'owner')->get();
        $admins = User::query()->where('role', 'admin')->get();
        $mechanics = User::query()->where('role', 'mekanik')->get();

        foreach ([1, 2] as $index) {
            $admins->push(User::updateOrCreate(
                ['email' => "admin.ops{$index}@example.test"],
                [
                    'name' => "Admin Ops {$index}",
                    'phone' => null,
                    'password' => 'password',
                    'role' => 'admin',
                    'is_active' => true,
                ],
            ));
        }

        foreach (range(1, 6) as $index) {
            $mechanics->push(User::updateOrCreate(
                ['email' => "mekanik.ops{$index}@example.test"],
                [
                    'name' => "Mekanik Ops {$index}",
                    'phone' => null,
                    'password' => 'password',
                    'role' => 'mekanik',
                    'is_active' => true,
                ],
            ));
        }

        return [
            'owners' => $owners->unique('id')->values(),
            'admins' => $admins->unique('id')->values(),
            'mechanics' => $mechanics->unique('id')->where('is_active', true)->values(),
        ];
    }

    /**
     * @return array{jasa:Collection<int, Product>,barang:Collection<int, Product>}
     */
    private function seedSupportProducts(): array
    {
        $kategoriJasa = Kategori::query()->firstOrCreate(
            ['name' => 'Jasa Service'],
            ['tipe' => 'jasa'],
        );

        $kategoriProduk = Kategori::query()->firstOrCreate(
            ['name' => 'Sparepart'],
            ['tipe' => 'produk'],
        );

        $jasa = collect([
            ['name' => 'Tune Up', 'harga' => 125000, 'satuan' => 'paket'],
            ['name' => 'Servis Ringan', 'harga' => 85000, 'satuan' => 'paket'],
            ['name' => 'Servis CVT', 'harga' => 145000, 'satuan' => 'paket'],
            ['name' => 'Cek Kelistrikan', 'harga' => 65000, 'satuan' => 'paket'],
        ])->map(fn (array $item): Product => Product::query()->updateOrCreate(
            ['kategori_id' => $kategoriJasa->id, 'name' => $item['name']],
            [...$item, 'tipe' => 'jasa'],
        ));

        $barang = collect([
            ['name' => 'Oli Mesin', 'harga' => 75000, 'satuan' => 'botol', 'minimum_threshold' => 4],
            ['name' => 'Busi', 'harga' => 35000, 'satuan' => 'pcs', 'minimum_threshold' => 6],
            ['name' => 'Filter Udara', 'harga' => 45000, 'satuan' => 'pcs', 'minimum_threshold' => 5],
            ['name' => 'Kampas Rem', 'harga' => 95000, 'satuan' => 'set', 'minimum_threshold' => 3],
            ['name' => 'Aki', 'harga' => 275000, 'satuan' => 'pcs', 'minimum_threshold' => 2],
        ])->map(function (array $item) use ($kategoriProduk): Product {
            $product = Product::query()->updateOrCreate(
                ['kategori_id' => $kategoriProduk->id, 'name' => $item['name']],
                [
                    'harga' => $item['harga'],
                    'satuan' => $item['satuan'],
                    'tipe' => 'barang',
                ],
            );

            Stok::query()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'jumlah' => fake()->numberBetween(18, 80),
                    'satuan' => $item['satuan'],
                    'minimum_threshold' => $item['minimum_threshold'],
                ],
            );

            return $product;
        });

        return [
            'jasa' => $jasa->values(),
            'barang' => $barang->values(),
        ];
    }

    /**
     * @return Collection<int, ServiceReminderRule>
     */
    private function seedReminderRules(): Collection
    {
        return collect([
            ['name' => 'Motor 90 Hari', 'vehicle_type' => 'motor', 'days_interval' => 90, 'km_interval' => null],
            ['name' => 'Motor 2500 KM', 'vehicle_type' => 'motor', 'days_interval' => null, 'km_interval' => 2500],
            ['name' => 'Mobil 180 Hari', 'vehicle_type' => 'mobil', 'days_interval' => 180, 'km_interval' => null],
        ])->map(fn (array $rule): ServiceReminderRule => ServiceReminderRule::query()->updateOrCreate(
            ['name' => $rule['name']],
            [...$rule, 'is_active' => true],
        ));
    }

    /**
     * @return Collection<int, Kendaraan>
     */
    private function seedCustomersAndVehicles(int $customerTarget, int $loginCustomerTarget): Collection
    {
        $vehicles = collect();

        foreach (range(1, $customerTarget) as $index) {
            $userId = null;

            if ($index <= $loginCustomerTarget) {
                $customerUser = User::query()->updateOrCreate(
                    ['email' => sprintf('customer.ops%03d@example.test', $index)],
                    [
                        'name' => "Customer Ops {$index}",
                        'phone' => null,
                        'password' => 'password',
                        'role' => 'customer',
                        'is_active' => true,
                    ],
                );

                $userId = $customerUser->id;
            }

            $customer = Customer::query()->create([
                'user_id' => $userId,
                'name' => "Customer {$index}",
                'phone' => sprintf('0817%08d', $index),
                'address' => "Jl. Operasional {$index}",
            ]);

            $vehicleCount = $index % 4 === 0 ? 2 : 1;

            foreach (range(1, $vehicleCount) as $vehicleIndex) {
                $vehicles->push(Kendaraan::query()->create([
                    'customer_id' => $customer->id,
                    'jenis' => $vehicleIndex === 2 ? 'mobil' : (fake()->boolean(85) ? 'motor' : 'mobil'),
                    'merk' => fake()->randomElement(['Honda', 'Yamaha', 'Suzuki', 'Toyota', 'Daihatsu']),
                    'model' => fake()->randomElement(['Beat', 'NMAX', 'Vario', 'Avanza', 'Xenia', 'Mio']),
                    'plat_nomor' => strtoupper(sprintf('B %04d %s%s', $index + ($vehicleIndex * 700), chr(65 + ($index % 26)), chr(65 + (($index + $vehicleIndex) % 26)))),
                    'tahun' => fake()->numberBetween(2016, 2025),
                    'odometer_terakhir' => fake()->numberBetween(500, 18000),
                ]));
            }
        }

        return $vehicles->values();
    }

    /**
     * @param  Collection<int, Kendaraan>  $vehicles
     * @param  Collection<int, User>  $admins
     * @param  Collection<int, User>  $owners
     * @param  Collection<int, User>  $mechanics
     * @param  Collection<int, Product>  $jasaProducts
     * @param  Collection<int, Product>  $barangProducts
     * @return array{services:Collection<int, Service>,doneServices:Collection<int, Service>}
     */
    private function seedOperationalFlow(
        Collection $vehicles,
        Collection $admins,
        Collection $owners,
        Collection $mechanics,
        Collection $jasaProducts,
        Collection $barangProducts,
        int $months,
        int $serviceTarget,
    ): array {
        $services = collect();
        $doneServices = collect();
        $serviceStatuses = $this->expandStatuses($serviceTarget, [
            'done' => 72,
            'ready_for_pickup' => 8,
            'in_progress' => 7,
            'inspection' => 5,
            'checked_in' => 4,
            'queued' => 4,
        ]);

        foreach ($serviceStatuses as $index => $serviceStatus) {
            $serviceDate = $this->pickServiceDate($months, $serviceStatus !== 'done');
            $vehicle = $this->pickVehicle($vehicles, $index);
            $admin = $admins->random();
            $assignedMechanic = $this->pickMechanic($mechanics, $serviceDate, $index);
            $originalMechanic = $this->pickOriginalMechanic($mechanics, $assignedMechanic, $index);
            $complaint = fake()->randomElement($this->complaints);
            $odometer = fake()->numberBetween(1500, 85000);

            $booking = ServiceBooking::query()->create([
                'booking_code' => $this->nextBookingCode(),
                'customer_id' => $vehicle->customer_id,
                'kendaraan_id' => $vehicle->id,
                'preferred_date' => $serviceDate->toDateString(),
                'preferred_time' => fake()->randomElement($this->slotTimes),
                'complaint' => $complaint,
                'status' => $this->bookingStatusForService($serviceStatus),
                'reviewed_by' => $admin->id,
                'reviewed_at' => $serviceDate->copy()->subDay()->setTime(15, 0),
                'review_note' => $this->reviewNoteForStatus($serviceStatus),
                'assigned_mekanik_id' => $assignedMechanic->id,
                'confirmed_capacity_snapshot' => fake()->numberBetween(1, 3),
            ]);

            $service = Service::query()->create([
                'kendaraan_id' => $vehicle->id,
                'mekanik_id' => $originalMechanic->id,
                'assigned_mekanik_id' => $assignedMechanic->id,
                'tanggal' => $serviceDate->toDateString(),
                'keluhan' => $complaint,
                'status' => 'submitted',
                'operational_status' => $serviceStatus,
                'odometer_saat_service' => $odometer,
                'total_biaya' => 0,
            ]);

            $detailTotal = $this->createServiceDetails($service, $jasaProducts, $barangProducts);
            $service->update(['total_biaya' => $detailTotal]);
            $this->stampServiceCreation($service, $serviceDate);

            $booking->forceFill([
                'service_id' => $service->id,
                ...$this->timelineFieldsForStatus($serviceStatus, $serviceDate),
            ])->save();
            $this->stampBookingCreation($booking, $serviceDate->copy()->subDay());

            $payment = $this->createPaymentScenario($service, $assignedMechanic, $owners->first(), $serviceStatus, $index, $serviceDate);

            if ($payment && in_array($payment->status, Payment::settledStatuses(), true) && $serviceStatus === 'done') {
                $doneServices->push($service);
            }

            $services->push($service);
        }

        return [
            'services' => $services,
            'doneServices' => $doneServices->values(),
        ];
    }

    /**
     * @param  Collection<int, Kendaraan>  $vehicles
     * @param  Collection<int, User>  $admins
     * @param  Collection<int, User>  $mechanics
     */
    private function seedStandaloneBookings(
        Collection $vehicles,
        Collection $admins,
        Collection $mechanics,
        int $months,
        int $extraBookingTarget,
    ): void {
        $statuses = $this->expandStatuses($extraBookingTarget, [
            'requested' => 35,
            'confirmed' => 25,
            'rejected' => 20,
            'cancelled' => 20,
        ]);

        foreach ($statuses as $index => $status) {
            $date = $this->pickServiceDate($months, true);
            $vehicle = $this->pickVehicle($vehicles, $index + 1000);
            $admin = $admins->random();
            $booking = ServiceBooking::query()->create([
                'booking_code' => $this->nextBookingCode(),
                'customer_id' => $vehicle->customer_id,
                'kendaraan_id' => $vehicle->id,
                'preferred_date' => $date->toDateString(),
                'preferred_time' => fake()->randomElement($this->slotTimes),
                'complaint' => fake()->randomElement($this->complaints),
                'status' => $status,
                'reviewed_by' => in_array($status, ['confirmed', 'rejected'], true) ? $admin->id : null,
                'reviewed_at' => in_array($status, ['confirmed', 'rejected'], true) ? $date->copy()->subHours(12) : null,
                'review_note' => match ($status) {
                    'confirmed' => 'Menunggu slot masuk mekanik.',
                    'rejected' => 'Jadwal bentrok atau keluhan belum lengkap.',
                    'cancelled' => 'Dibatalkan customer sebelum diproses.',
                    default => null,
                },
                'assigned_mekanik_id' => $status === 'confirmed' && fake()->boolean(10) ? $mechanics->random()->id : null,
                'confirmed_capacity_snapshot' => $status === 'confirmed' ? fake()->numberBetween(1, 3) : null,
            ]);

            $this->stampBookingCreation($booking, $date->copy()->subHours(18));
        }
    }

    /**
     * @param  Collection<int, Service>  $doneServices
     * @param  Collection<int, ServiceReminderRule>  $rules
     */
    private function seedReminders(Collection $doneServices, Collection $rules): void
    {
        $eligibleServices = $doneServices
            ->filter(fn (Service $service): bool => $service->tanggal->lte(now()->subDays(45)))
            ->take(40)
            ->values();

        foreach ($eligibleServices as $index => $service) {
            $rule = $rules->first(
                fn (ServiceReminderRule $candidate): bool => $candidate->vehicle_type === $service->kendaraan->jenis,
            ) ?? $rules->first();

            if (! $rule) {
                continue;
            }

            $recommendedDate = $rule->days_interval
                ? $service->tanggal->copy()->addDays($rule->days_interval)
                : now()->subDays(fake()->numberBetween(1, 45));

            ServiceReminder::query()->create([
                'service_reminder_rule_id' => $rule->id,
                'customer_id' => $service->kendaraan->customer_id,
                'kendaraan_id' => $service->kendaraan_id,
                'service_id' => $service->id,
                'recommended_date' => $recommendedDate->toDateString(),
                'status' => $index % 4 === 0 ? 'sent' : 'pending',
                'message' => $rule->days_interval
                    ? "Waktunya service berkala {$service->kendaraan->plat_nomor}."
                    : "Kendaraan {$service->kendaraan->plat_nomor} sudah melewati interval kilometer.",
                'sent_at' => $index % 4 === 0 ? now()->subDays(fake()->numberBetween(1, 10)) : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $admins
     * @param  Collection<int, User>  $owners
     */
    private function seedExpenseTransactions(Collection $admins, Collection $owners, int $months): void
    {
        foreach (range(0, $months - 1) as $monthOffset) {
            $date = now()->subMonths($monthOffset)->startOfMonth()->addDays(fake()->numberBetween(1, 20));
            $amount = fake()->boolean(20)
                ? fake()->numberBetween(550000, 1800000)
                : fake()->numberBetween(90000, 450000);

            $approved = ! Transaction::requiresOwnerApproval('pengeluaran', $amount) || fake()->boolean(80);

            Transaction::query()->create([
                'tipe' => 'pengeluaran',
                'nominal' => $amount,
                'keterangan' => fake()->randomElement([
                    'Pembelian ATK bengkel',
                    'Servis alat kerja',
                    'Biaya listrik operasional',
                    'Penggantian perkakas mekanik',
                    'Biaya kebersihan workshop',
                ]),
                'tanggal' => $date->toDateString(),
                'created_by' => $admins->random()->id,
                'approval_status' => Transaction::requiresOwnerApproval('pengeluaran', $amount)
                    ? ($approved ? 'approved' : 'pending')
                    : 'approved',
                'approved_by' => $approved ? $owners->first()?->id : null,
                'approval_reason' => $approved ? 'Pengeluaran operasional bulanan.' : 'Menunggu approval owner.',
                'approved_at' => $approved ? $date->copy()->addHours(2) : null,
            ]);
        }
    }

    /**
     * @param  Collection<int, Product>  $barangProducts
     */
    private function markCriticalStock(Collection $barangProducts): void
    {
        $barangProducts->take(2)->each(function (Product $product, int $index): void {
            $stok = $product->stok;

            if (! $stok) {
                return;
            }

            $stok->update([
                'jumlah' => max(0, $stok->minimum_threshold - $index - 1),
            ]);
        });
    }

    private function updateVehicleOdometers(): void
    {
        Kendaraan::query()->each(function (Kendaraan $kendaraan): void {
            $maxOdometer = Service::query()
                ->where('kendaraan_id', $kendaraan->id)
                ->max('odometer_saat_service');

            if ($maxOdometer) {
                $kendaraan->update(['odometer_terakhir' => $maxOdometer]);
            }
        });
    }

    /**
     * @param  array<string, int>  $weights
     * @return list<string>
     */
    private function expandStatuses(int $target, array $weights): array
    {
        $statuses = [];
        $remaining = $target;
        $lastStatus = array_key_last($weights);

        foreach ($weights as $status => $weight) {
            $count = $status === $lastStatus
                ? $remaining
                : max(1, (int) floor(($target * $weight) / 100));

            $remaining -= $count;

            foreach (range(1, $count) as $unused) {
                $statuses[] = $status;
            }
        }

        shuffle($statuses);

        return $statuses;
    }

    private function bookingStatusForService(string $serviceStatus): string
    {
        return match ($serviceStatus) {
            'queued' => 'assigned',
            default => $serviceStatus,
        };
    }

    private function reviewNoteForStatus(string $serviceStatus): string
    {
        return match ($serviceStatus) {
            'done' => 'Pekerjaan selesai dan unit sudah ditutup.',
            'ready_for_pickup' => 'Unit siap diambil, menunggu finalisasi pembayaran.',
            'in_progress' => 'Pengerjaan berjalan sesuai antrian.',
            'inspection' => 'Diagnosis awal masih berlangsung.',
            'checked_in' => 'Unit sudah diterima mekanik.',
            default => 'Sudah dijadwalkan ke mekanik.',
        };
    }

    private function pickServiceDate(int $months, bool $activeWindow): Carbon
    {
        if ($activeWindow) {
            return $this->normalizeWorkday(now()->copy()->subDays(fake()->numberBetween(0, 21)));
        }

        $totalDays = max(90, $months * 30);
        $roll = fake()->numberBetween(1, 100);

        if ($roll <= 65) {
            $daysBack = fake()->numberBetween(0, min($totalDays - 1, 179));
        } elseif ($roll <= 85) {
            $daysBack = fake()->numberBetween(min($totalDays - 1, 180), min($totalDays - 1, 364));
        } else {
            $daysBack = fake()->numberBetween(min($totalDays - 1, 365), $totalDays - 1);
        }

        return $this->normalizeWorkday(now()->copy()->subDays($daysBack));
    }

    private function normalizeWorkday(Carbon $date): Carbon
    {
        if ($date->isSaturday()) {
            return $date->subDay();
        }

        if ($date->isSunday()) {
            return $date->subDays(2);
        }

        return $date;
    }

    /**
     * @param  Collection<int, Kendaraan>  $vehicles
     */
    private function pickVehicle(Collection $vehicles, int $index): Kendaraan
    {
        if ($index % 5 === 0) {
            return $vehicles->take(30)->random();
        }

        return $vehicles->random();
    }

    /**
     * @param  Collection<int, User>  $mechanics
     */
    private function pickMechanic(Collection $mechanics, Carbon $date, int $index): User
    {
        if ($date->gte(now()->subMonths(2)) && $index % 3 === 0) {
            return $mechanics->first();
        }

        return $mechanics->random();
    }

    /**
     * @param  Collection<int, User>  $mechanics
     */
    private function pickOriginalMechanic(Collection $mechanics, User $assignedMechanic, int $index): User
    {
        if ($index % 10 !== 0) {
            return $assignedMechanic;
        }

        return $mechanics
            ->reject(fn (User $mechanic): bool => $mechanic->id === $assignedMechanic->id)
            ->first() ?? $assignedMechanic;
    }

    /**
     * @param  Collection<int, Product>  $jasaProducts
     * @param  Collection<int, Product>  $barangProducts
     */
    private function createServiceDetails(Service $service, Collection $jasaProducts, Collection $barangProducts): float
    {
        $total = 0.0;
        $details = collect([$jasaProducts->random()]);

        if (fake()->boolean(85)) {
            $details->push($barangProducts->random());
        }

        if (fake()->boolean(30)) {
            $details->push($barangProducts->random());
        }

        foreach ($details->unique('id') as $product) {
            $qty = $product->tipe === 'jasa' ? 1 : fake()->numberBetween(1, 2);
            $subtotal = (float) $product->harga * $qty;

            ServiceDetail::query()->create([
                'service_id' => $service->id,
                'product_id' => $product->id,
                'qty' => $qty,
                'harga_satuan' => $product->harga,
                'hpp_snapshot' => $product->tipe === 'barang' ? round((float) $product->harga * 0.65, 2) : 0,
                'subtotal' => $subtotal,
            ]);

            $total += $subtotal;
        }

        return $total;
    }

    private function createPaymentScenario(
        Service $service,
        User $actor,
        ?User $owner,
        string $serviceStatus,
        int $index,
        Carbon $serviceDate,
    ): ?Payment {
        if (in_array($serviceStatus, ['queued', 'checked_in', 'inspection', 'in_progress'], true)) {
            return null;
        }

        if ($serviceStatus === 'ready_for_pickup') {
            $status = match ($index % 3) {
                0 => 'pending',
                1 => 'failed',
                default => 'expired',
            };

            return Payment::query()->create([
                'service_id' => $service->id,
                'metode' => fake()->randomElement(['qris_dinamis', 'virtual_account']),
                'provider' => fake()->randomElement(['midtrans_mock', 'xendit_mock']),
                'reference' => 'PAY-' . $service->id . '-' . Str::upper(Str::random(6)),
                'jumlah' => $service->total_biaya,
                'tanggal' => $serviceDate->toDateString(),
                'status' => $status,
                'sync_status' => $status,
            ]);
        }

        $digitalPaid = $index % 5 === 0;
        $payment = Payment::query()->create([
            'service_id' => $service->id,
            'metode' => $digitalPaid
                ? fake()->randomElement(['qris_dinamis', 'virtual_account'])
                : fake()->randomElement(['cash', 'transfer', 'qris_statis']),
            'provider' => $digitalPaid ? fake()->randomElement(['midtrans_mock', 'xendit_mock']) : null,
            'reference' => $digitalPaid ? 'PAY-' . $service->id . '-' . Str::upper(Str::random(6)) : null,
            'jumlah' => $service->total_biaya,
            'tanggal' => $serviceDate->toDateString(),
            'status' => $digitalPaid ? 'paid' : 'lunas',
            'sync_status' => $digitalPaid ? 'paid' : null,
        ]);

        $transaction = Transaction::query()->create([
            'tipe' => 'pemasukan',
            'nominal' => $service->total_biaya,
            'keterangan' => 'Payment service #' . $service->id,
            'tanggal' => $serviceDate->toDateString(),
            'service_id' => $service->id,
            'payment_id' => $payment->id,
            'created_by' => $actor->id,
            'approval_status' => 'approved',
            'approved_by' => $owner?->id,
            'approval_reason' => 'Pembayaran customer tervalidasi.',
            'approved_at' => $serviceDate->copy()->setTime(17, 0),
        ]);

        if ($index % 23 === 0) {
            $transaction->update([
                'is_void' => true,
                'voided_by' => $owner?->id ?? $actor->id,
                'void_reason' => 'Data double input saat penutupan kas.',
                'voided_at' => $serviceDate->copy()->addDay()->setTime(10, 0),
            ]);
        }

        return $payment;
    }

    /**
     * @return array<string, mixed>
     */
    private function timelineFieldsForStatus(string $serviceStatus, Carbon $serviceDate): array
    {
        $timeline = [];

        if (in_array($serviceStatus, ['checked_in', 'inspection', 'in_progress', 'ready_for_pickup', 'done'], true)) {
            $timeline['check_in_at'] = $serviceDate->copy()->setTime(8, 15);
        }

        if (in_array($serviceStatus, ['inspection', 'in_progress', 'ready_for_pickup', 'done'], true)) {
            $timeline['inspection_at'] = $serviceDate->copy()->setTime(8, 45);
        }

        if (in_array($serviceStatus, ['in_progress', 'ready_for_pickup', 'done'], true)) {
            $timeline['started_at'] = $serviceDate->copy()->setTime(9, 30);
        }

        if (in_array($serviceStatus, ['ready_for_pickup', 'done'], true)) {
            $timeline['ready_at'] = $serviceDate->copy()->setTime(14, 30);
        }

        if ($serviceStatus === 'done') {
            $timeline['completed_at'] = $serviceDate->copy()->setTime(16, 30);
        }

        return $timeline;
    }

    private function stampBookingCreation(ServiceBooking $booking, Carbon $createdAt): void
    {
        DB::table('service_bookings')
            ->where('id', $booking->id)
            ->update([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
    }

    private function stampServiceCreation(Service $service, Carbon $serviceDate): void
    {
        DB::table('services')
            ->where('id', $service->id)
            ->update([
                'created_at' => $serviceDate->copy()->setTime(8, 0),
            ]);
    }

    private function nextBookingCode(): string
    {
        return 'BK-' . $this->bookingSequence++;
    }
}
