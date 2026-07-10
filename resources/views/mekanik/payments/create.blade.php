@extends('layouts.mekanik')

@section('title', 'Catat Pembayaran')

@php
    $paymentMethods = [
        'cash' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris_statis' => 'QRIS Statis',
        'qris_dinamis' => 'QRIS Dinamis',
        'virtual_account' => 'Virtual Account',
    ];

    $paymentStatuses = [
        'lunas' => 'Lunas',
        'pending' => 'Menunggu Pembayaran',
    ];
@endphp

@section('content')
    <section class="space-y-6">
        <div class="rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <a href="{{ route('mekanik.services.show', $service) }}" class="mb-2 inline-flex items-center gap-1 text-sm text-[#444653] transition-colors hover:text-[#00288e]">
                        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                        Kembali ke Detail Servis
                    </a>
                    <h1 class="text-[24px] font-semibold text-[#191c1e]">Catat Pembayaran</h1>
                    <p class="mt-1 text-sm text-[#444653]">{{ $service->kendaraan->customer->name }} • {{ $service->kendaraan->plat_nomor }}</p>
                </div>
                <span class="inline-flex rounded-full bg-[#ffdad6] px-3 py-2 text-xs font-semibold text-[#93000a]">Belum Lunas</span>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <section class="overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm">
                    <div class="border-b border-[#c4c5d5] bg-[#f2f4f6]/60 px-5 py-4">
                        <h2 class="text-[18px] font-semibold text-[#191c1e]">Ringkasan Servis</h2>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Customer</p>
                            <p class="text-sm text-[#191c1e]">{{ $service->kendaraan->customer->name }}</p>
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Kendaraan</p>
                            <p class="text-sm text-[#191c1e]">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }} ({{ $service->kendaraan->plat_nomor }})</p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Keluhan</p>
                            <p class="text-sm text-[#191c1e]">{{ $service->keluhan }}</p>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm">
                    <div class="border-b border-[#c4c5d5] bg-[#f2f4f6]/60 px-5 py-4">
                        <h2 class="text-[18px] font-semibold text-[#191c1e]">Daftar Pekerjaan & Part</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-[#c4c5d5] bg-[#f2f4f6] text-xs text-[#444653]">
                                    <th class="px-4 py-3 font-semibold">Item</th>
                                    <th class="px-4 py-3 font-semibold">Tipe</th>
                                    <th class="px-4 py-3 text-right font-semibold">Qty</th>
                                    <th class="px-4 py-3 text-right font-semibold">Harga</th>
                                    <th class="px-4 py-3 text-right font-semibold">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#c4c5d5] text-sm">
                                @foreach ($service->serviceDetails as $detail)
                                    <tr>
                                        <td class="px-4 py-4 font-medium text-[#191c1e]">{{ $detail->product->name }}</td>
                                        <td class="px-4 py-4">
                                            <span class="rounded px-2 py-1 text-xs font-semibold {{ $detail->product->tipe === 'barang' ? 'bg-[#c9e6ff]/40 text-[#004c6e]' : 'bg-[#d0e1fb]/70 text-[#38485d]' }}">
                                                {{ $detail->product->tipe === 'barang' ? 'Part' : 'Jasa' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-4 text-right text-[#191c1e]">{{ $detail->qty }}</td>
                                        <td class="px-4 py-4 text-right text-[#191c1e]">{{ \App\Support\Rupiah::format($detail->harga_satuan) }}</td>
                                        <td class="px-4 py-4 text-right font-medium text-[#191c1e]">{{ \App\Support\Rupiah::format($detail->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <form method="POST" action="{{ route('mekanik.payments.store') }}" class="relative overflow-hidden rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">

                    <div class="absolute right-0 top-0 h-32 w-32 -mr-10 -mt-10 rounded-bl-full bg-[#00288e]/5"></div>
                    <div class="relative z-10">
                        <div class="mb-6 flex items-center justify-between">
                            <h2 class="text-[18px] font-semibold text-[#191c1e]">Buat Pembayaran</h2>
                            <span class="rounded-full bg-[#ffdad6] px-3 py-1 text-xs font-semibold text-[#93000a]">Belum Lunas</span>
                        </div>

                        <div class="space-y-5">
                            <div class="flex items-center justify-between rounded-lg border border-[#c4c5d5] bg-[#eceef0] p-4">
                                <span class="text-sm text-[#444653]">Total Tagihan</span>
                                <span class="text-[18px] font-bold text-[#00288e]">{{ \App\Support\Rupiah::format($service->total_biaya) }}</span>
                            </div>

                            <div>
                                <label for="jumlah" class="mb-1 block text-xs font-semibold uppercase text-[#444653]">Jumlah Bayar</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-[#444653]">Rp</span>
                                    <input id="jumlah" name="jumlah" type="number" min="0" required value="{{ old('jumlah', (int) $service->total_biaya) }}" class="w-full rounded-lg border border-[#c4c5d5] bg-white py-2 pl-10 pr-4 text-sm text-[#191c1e] outline-none transition focus:border-[#00288e] focus:ring-2 focus:ring-[#00288e]/20">
                                </div>
                                @error('jumlah')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="metode" class="mb-1 block text-xs font-semibold uppercase text-[#444653]">Metode Pembayaran</label>
                                <select id="metode" name="metode" required class="w-full rounded-lg border border-[#c4c5d5] bg-white px-3 py-2 text-sm text-[#191c1e] outline-none transition focus:border-[#00288e] focus:ring-2 focus:ring-[#00288e]/20">
                                    @foreach ($paymentMethods as $value => $label)
                                        <option value="{{ $value }}" @selected(old('metode') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('metode')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="status" class="mb-1 block text-xs font-semibold uppercase text-[#444653]">Tipe Pembayaran</label>
                                <select id="status" name="status" required class="w-full rounded-lg border border-[#c4c5d5] bg-white px-3 py-2 text-sm text-[#191c1e] outline-none transition focus:border-[#00288e] focus:ring-2 focus:ring-[#00288e]/20">
                                    @foreach ($paymentStatuses as $value => $label)
                                        <option value="{{ $value }}" @selected(old('status', 'lunas') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="provider" class="mb-1 block text-xs font-semibold uppercase text-[#444653]">Penyedia Digital</label>
                                <input id="provider" name="provider" type="text" value="{{ old('provider', 'midtrans_mock') }}" class="w-full rounded-lg border border-[#c4c5d5] bg-white px-3 py-2 text-sm text-[#191c1e] outline-none transition focus:border-[#00288e] focus:ring-2 focus:ring-[#00288e]/20">
                                <p class="mt-1 text-xs text-[#444653]">Isi untuk QRIS dinamis atau virtual account.</p>
                                @error('provider')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>

                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#00288e] px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#1e40af]">
                                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                Konfirmasi Pembayaran
                            </button>
                        </div>
                    </div>
                </form>

                <section class="rounded-xl border border-[#c4c5d5] bg-white p-5 shadow-sm">
                    <h3 class="text-sm font-semibold text-[#191c1e]">Catatan</h3>
                    <div class="mt-3 space-y-2 text-sm text-[#444653]">
                        <p>Metode digital biasanya dicatat `pending` dulu lalu disinkronkan dari invoice.</p>
                        <p>Nominal default mengikuti total servis, tapi tetap bisa disesuaikan bila perlu.</p>
                    </div>
                </section>
            </div>
        </div>
    </section>
@endsection
