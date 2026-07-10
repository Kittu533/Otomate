<?php

namespace App\Http\Controllers\Mekanik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mekanik\StoreServiceRequest;
use App\Http\Requests\Mekanik\UpdateServiceOperationalStatusRequest;
use App\Models\Kendaraan;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditService;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function dashboard(): View
    {
        $services = $this->activeServicesForAssignedMekanik();

        return view('mekanik.dashboard', [
            'newJobCount' => $services->where('operational_status', 'queued')->count(),
            'inProgressCount' => $services->whereIn('operational_status', ['checked_in', 'inspection', 'in_progress'])->count(),
            'readyForPickupCount' => $services->where('operational_status', 'ready_for_pickup')->count(),
            'services' => $services->take(5),
        ]);
    }

    public function jobs(): View
    {
        return view('mekanik.services.jobs', [
            'services' => $this->activeServicesForAssignedMekanik(),
        ]);
    }

    public function create(): View
    {
        return view('mekanik.services.create', [
            'kendaraans' => Kendaraan::query()->with('customer')->orderByDesc('id')->get(),
            'products' => Product::query()->with('stok')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreServiceRequest $request, StokService $stokService, AuditService $auditService): RedirectResponse
    {
        $data = $request->validated();
        $items = collect($data['items']);
        $products = Product::query()
            ->whereIn('id', $items->pluck('product_id'))
            ->get()
            ->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get($item['product_id']);

            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => 'Product tidak ditemukan.',
                ]);
            }

            if ($product->tipe === 'barang') {
                $stokService->validateAvailability($product, (int) $item['qty']);
            }
        }

        $service = DB::transaction(function () use ($auditService, $data, $items, $products, $stokService): Service {
            $service = Service::create([
                'kendaraan_id' => $data['kendaraan_id'],
                'mekanik_id' => auth()->id(),
                'assigned_mekanik_id' => auth()->id(),
                'tanggal' => now()->toDateString(),
                'keluhan' => $data['keluhan'],
                'status' => 'submitted',
                'operational_status' => 'queued',
                'odometer_saat_service' => $data['odometer_saat_service'] ?? null,
                'total_biaya' => 0,
            ]);

            $totalBiaya = 0;

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $qty = (int) $item['qty'];
                $hargaSatuan = (float) $product->harga;
                $hppSnapshot = $product->tipe === 'barang'
                    ? (float) ($product->purchaseOrderItems()->latest('id')->value('harga_beli') ?? 0)
                    : 0;
                $subtotal = $hargaSatuan * $qty;

                $service->serviceDetails()->create([
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'hpp_snapshot' => $hppSnapshot,
                    'subtotal' => $subtotal,
                ]);

                if ($product->tipe === 'barang') {
                    $stokService->deduct($product, $qty);
                }

                $totalBiaya += $subtotal;
            }

            $service->update(['total_biaya' => $totalBiaya]);

            $auditService->record(
                'service.submitted',
                $service,
                [],
                [
                    'kendaraan_id' => $service->kendaraan_id,
                    'mekanik_id' => $service->mekanik_id,
                    'assigned_mekanik_id' => $service->assigned_mekanik_id,
                    'status' => $service->status,
                    'operational_status' => $service->operational_status,
                    'odometer_saat_service' => $service->odometer_saat_service,
                    'total_biaya' => number_format($totalBiaya, 2, '.', ''),
                ],
            );

            return $service->fresh(['kendaraan.customer', 'serviceDetails.product']);
        });

        return redirect()->route('mekanik.services.show', $service);
    }

    public function show(Service $service): View
    {
        abort_unless($service->assigned_mekanik_id === auth()->id(), 403);

        $service->load('kendaraan.customer', 'serviceDetails.product', 'assignedMekanik', 'payments');

        return view('mekanik.services.show', [
            'service' => $service,
        ]);
    }

    public function updateStatus(
        UpdateServiceOperationalStatusRequest $request,
        Service $service,
        AuditService $auditService,
    ): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($auditService, $data, $service): void {
            $lockedService = Service::query()
                ->with('booking')
                ->lockForUpdate()
                ->findOrFail($service->id);

            abort_unless(
                $lockedService->assigned_mekanik_id === auth()->id(),
                403,
            );

            $before = [
                'operational_status' => $lockedService->operational_status,
            ];

            $lockedService->updateOperationalStatus($data['operational_status']);

            $auditService->record(
                'service.operational_status.updated',
                $lockedService,
                $before,
                [
                    'operational_status' => $lockedService->operational_status,
                ],
            );
        });

        $service->refresh();

        return redirect()->route('mekanik.services.show', $service);
    }

    private function activeServicesForAssignedMekanik()
    {
        return Service::query()
            ->with('kendaraan.customer')
            ->where('assigned_mekanik_id', auth()->id())
            ->whereDate('tanggal', today())
            ->whereIn('operational_status', Service::mekanikOperationalWorkflow())
            ->orderByRaw("
                case operational_status
                    when 'queued' then 0
                    when 'checked_in' then 1
                    when 'inspection' then 2
                    when 'in_progress' then 3
                    when 'ready_for_pickup' then 4
                    else 5
                end
            ")
            ->latest('id')
            ->get();
    }
}
