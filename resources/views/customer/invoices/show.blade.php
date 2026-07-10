@extends('layouts.customer-prototype')

@section('title', 'Invoice Servis')

@section('extra_styles')
    @media print {
        body * { visibility: hidden; }
        #printableArea, #printableArea * { visibility: visible; }
        #printableArea { position: absolute; left: 0; top: 0; width: 100%; }
        .no-print { display: none !important; }
    }
@endsection

@section('content')
    @php
        $invoiceNumber = $payment->reference ?: 'INV-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
    @endphp

    <main class="max-w-4xl mx-auto p-gutter-mobile md:p-gutter-desktop py-8" id="printableArea">
        <div class="flex justify-end gap-4 mb-8 no-print">
            <a href="{{ route('customer.services.show', $service) }}" class="flex items-center gap-2 px-4 py-2 border border-outline rounded-lg text-primary hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined">arrow_back</span>
                <span class="font-label-md text-label-md">Kembali</span>
            </a>
            <button class="flex items-center gap-2 px-4 py-2 bg-primary text-on-primary rounded-lg hover:bg-primary-container transition-colors" onclick="window.print()" type="button">
                <span class="material-symbols-outlined">print</span>
                <span class="font-label-md text-label-md">Cetak Invoice</span>
            </button>
        </div>

        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant p-8 md:p-12">
            <div class="flex flex-col md:flex-row justify-between items-start border-b border-outline-variant pb-8 mb-8 gap-6">
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-12 h-12 bg-primary rounded-lg flex items-center justify-center text-on-primary">
                            <span class="material-symbols-outlined text-[28px] fill">build</span>
                        </div>
                        <h1 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-primary">Otomate</h1>
                    </div>
                    <div class="text-on-surface-variant font-body-md space-y-1">
                        <p>{{ config('app.name', 'Otomate') }}</p>
                        <p>Invoice servis pelanggan</p>
                    </div>
                </div>
                <div class="text-left md:text-right">
                    <h2 class="font-headline-md text-headline-md text-on-surface mb-2 uppercase tracking-wide">Faktur Servis</h2>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <span class="font-label-md text-label-md text-on-surface-variant">No. Faktur:</span>
                        <span class="font-body-sm text-body-sm text-on-surface">{{ $invoiceNumber }}</span>
                        <span class="font-label-md text-label-md text-on-surface-variant">Tanggal:</span>
                        <span class="font-body-sm text-body-sm text-on-surface">{{ $payment->tanggal?->format('d M Y') ?? '-' }}</span>
                        <span class="font-label-md text-label-md text-on-surface-variant">Status:</span>
                        <span class="inline-flex items-center justify-start md:justify-end">
                            <span class="bg-primary-fixed text-on-primary-fixed-variant px-2 py-1 rounded font-label-md text-[10px]">{{ \App\Support\UiLabel::paymentStatus($payment->status) }}</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
                <div class="bg-surface-container-low rounded-lg p-4">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary">person</span>
                        Informasi Pelanggan
                    </h3>
                    <div class="space-y-2">
                        <p class="font-body-md text-body-md font-bold">{{ $service->kendaraan->customer->name }}</p>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $service->kendaraan->customer->address ?? '-' }}</p>
                        <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $service->kendaraan->customer->phone ?? '-' }}</p>
                    </div>
                </div>
                <div class="bg-surface-container-low rounded-lg p-4">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary">directions_car</span>
                        Data Kendaraan
                    </h3>
                    <div class="grid grid-cols-2 gap-y-2">
                        <span class="font-body-sm text-body-sm text-on-surface-variant">No. Polisi:</span>
                        <span class="font-body-sm text-body-sm font-bold">{{ $service->kendaraan->plat_nomor }}</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant">Merek/Tipe:</span>
                        <span class="font-body-sm text-body-sm">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant">Tahun:</span>
                        <span class="font-body-sm text-body-sm">{{ $service->kendaraan->tahun }}</span>
                        <span class="font-body-sm text-body-sm text-on-surface-variant">Kilometer:</span>
                        <span class="font-body-sm text-body-sm">{{ number_format((int) ($service->odometer_saat_service ?? $service->kendaraan->odometer_terakhir), 0, ',', '.') }} km</span>
                    </div>
                </div>
            </div>

            <div class="mb-8 overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container border-b-2 border-outline-variant">
                            <th class="p-table-cell-padding font-label-md text-label-md text-on-surface w-12 text-center">No</th>
                            <th class="p-table-cell-padding font-label-md text-label-md text-on-surface">Deskripsi Servis & Sparepart</th>
                            <th class="p-table-cell-padding font-label-md text-label-md text-on-surface text-center">Qty</th>
                            <th class="p-table-cell-padding font-label-md text-label-md text-on-surface text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="font-body-sm text-body-sm">
                        @forelse ($service->serviceDetails as $index => $detail)
                            <tr class="border-b border-surface-variant hover:bg-surface-bright transition-colors">
                                <td class="p-table-cell-padding text-center text-on-surface-variant">{{ $index + 1 }}</td>
                                <td class="p-table-cell-padding">
                                    <span class="block font-semibold">{{ $detail->product->name }}</span>
                                    <span class="text-xs text-on-surface-variant">{{ $service->keluhan }}</span>
                                </td>
                                <td class="p-table-cell-padding text-center">{{ $detail->qty }}</td>
                                <td class="p-table-cell-padding text-right font-semibold">{{ \App\Support\Rupiah::format($detail->subtotal) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-table-cell-padding text-on-surface-variant">Belum ada rincian invoice.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col md:flex-row justify-between items-start gap-8">
                <div class="w-full md:w-1/2 bg-surface-container-low rounded-lg p-4">
                    <h4 class="font-label-md text-label-md text-on-surface-variant mb-2 uppercase">Informasi Pembayaran</h4>
                    <div class="space-y-2 font-body-sm text-body-sm">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px]">credit_card</span>
                            <span>Metode: <strong>{{ \App\Support\UiLabel::paymentMethod($payment->metode) }}</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px]">payments</span>
                            <span>Status: <strong>{{ \App\Support\UiLabel::paymentStatus($payment->status) }}</strong></span>
                        </div>
                    </div>
                </div>
                <div class="w-full md:w-1/3">
                    <div class="space-y-3">
                        <div class="flex justify-between font-body-sm text-body-sm text-on-surface-variant">
                            <span>Total</span>
                            <span>{{ \App\Support\Rupiah::format($payment->jumlah) }}</span>
                        </div>
                        <div class="pt-3 border-t border-outline-variant flex justify-between font-headline-sm text-headline-sm text-on-surface">
                            <span>Total Bayar</span>
                            <span class="text-primary font-bold">{{ \App\Support\Rupiah::format($payment->jumlah) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
