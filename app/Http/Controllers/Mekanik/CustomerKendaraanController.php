<?php

namespace App\Http\Controllers\Mekanik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mekanik\StoreCustomerKendaraanRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomerKendaraanController extends Controller
{
    public function create(): View
    {
        return view('mekanik.customers.create');
    }

    public function store(StoreCustomerKendaraanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $customer = Customer::query()->firstOrCreate(
            ['phone' => $data['customer_phone']],
            [
                'name' => $data['customer_name'],
                'address' => $data['customer_address'] ?? null,
            ],
        );

        $customer->kendaraans()->create([
            'jenis' => $data['jenis'],
            'merk' => $data['merk'],
            'model' => $data['model'],
            'plat_nomor' => $data['plat_nomor'],
            'tahun' => $data['tahun'] ?? null,
            'odometer_terakhir' => $data['odometer_terakhir'] ?? null,
        ]);

        return redirect()->route('mekanik.customers.show', $customer);
    }

    public function show(Customer $customer): View
    {
        $customer->load('kendaraans');

        return view('mekanik.customers.show', [
            'customer' => $customer,
        ]);
    }
}
