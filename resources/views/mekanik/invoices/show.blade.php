@extends('layouts.mekanik')

@section('title', 'Invoice Servis')

@php
    $paymentBadgeClasses = $paymentBadgeClasses ?? function (?string $status): string {
        return match ($status) {
            'lunas', 'paid' => 'bg-[#e8f5e9] text-[#2e7d32]',
            'pending' => 'bg-[#fff8e1] text-[#f57f17]',
            'expired', 'failed' => 'bg-[#ffebee] text-[#c62828]',
            default => 'bg-[#eceef0] text-[#475569]',
        };
    };
@endphp

@section('page_wrapper_class', 'mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8')

@section('extra_styles')
    @media print {
        body {
            background: #ffffff;
        }

        .print-hide {
            display: none !important;
        }
    }
@endsection

@section('content')
    <section class="space-y-6">
        <div class="print-hide rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <a href="{{ route('mekanik.services.show', $service) }}" class="mb-2 inline-flex items-center gap-1 text-sm text-[#444653] transition-colors hover:text-[#00288e]">
                        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                        Kembali ke Detail Servis
                    </a>
                    <h1 class="text-[24px] font-semibold text-[#191c1e] md:text-[32px]">Invoice Servis</h1>
                    <p class="mt-1 text-sm text-[#444653]">{{ $service->kendaraan->customer->name }} • {{ $service->kendaraan->plat_nomor }}</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="button" onclick="window.print()" class="rounded-lg bg-[#00288e] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1e40af]">
                        Cetak Invoice
                    </button>
                    @if ($payment)
                        <span class="inline-flex items-center rounded-full px-3 py-2 text-xs font-semibold {{ $paymentBadgeClasses($payment->status) }}">
                            {{ \App\Support\UiLabel::paymentStatus($payment->status) }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-6 border-b border-[#c4c5d5] pb-6 md:flex-row md:items-end md:justify-between">
                <div>
                    <h2 class="text-[24px] font-bold text-[#00288e]">INVOICE</h2>
                    <p class="mt-2 text-sm text-[#444653]">
                        <span class="font-semibold text-[#191c1e]">Tanggal:</span>
                        {{ $service->tanggal?->format('d M Y') ?? now()->format('d M Y') }}
                    </p>
                </div>
                <div class="text-sm text-[#444653]">
                    <p class="font-semibold text-[#191c1e]">Otomate Mekanik</p>
                    <p>Jl. Otomotif Raya No. 88</p>
                    <p>Jakarta Selatan, 12190</p>
                </div>
            </div>

            <div class="mt-6 grid gap-6 md:grid-cols-2">
                <article class="rounded-xl border border-[#c4c5d5] bg-[#f2f4f6] px-4 py-4">
                    <p class="text-xs font-semibold uppercase text-[#444653]">Informasi Pelanggan</p>
                    <p class="mt-2 text-[18px] font-semibold text-[#191c1e]">{{ $service->kendaraan->customer->name }}</p>
                    <p class="mt-1 text-sm text-[#444653]">{{ $service->kendaraan->customer->phone }}</p>
                    @if ($service->kendaraan->customer->address)
                        <p class="mt-1 text-sm text-[#444653]">{{ $service->kendaraan->customer->address }}</p>
                    @endif
                </article>

                <article class="rounded-xl border border-[#c4c5d5] bg-[#f2f4f6] px-4 py-4">
                    <p class="text-xs font-semibold uppercase text-[#444653]">Informasi Kendaraan</p>
                    <p class="mt-2 text-[18px] font-semibold text-[#191c1e]">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</p>
                    <p class="mt-1 text-sm text-[#444653]">{{ $service->kendaraan->plat_nomor }}</p>
                    <div class="mt-3 inline-flex rounded-full bg-[#d0e1fb] px-3 py-1 text-xs font-semibold text-[#38485d]">
                        {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                    </div>
                </article>
            </div>

            <div class="mt-6 overflow-hidden rounded-xl border border-[#c4c5d5]">
                <table class="w-full border-collapse text-left">
                    <thead class="border-b border-[#c4c5d5] bg-[#f2f4f6]">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">No</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Deskripsi</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[#444653]">Qty</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[#444653]">Harga</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[#444653]">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#c4c5d5] bg-white">
                        @forelse ($service->serviceDetails as $detail)
                            <tr>
                                <td class="px-4 py-4 text-sm text-[#444653]">{{ $loop->iteration }}</td>
                                <td class="px-4 py-4">
                                    <p class="font-semibold text-[#191c1e]">{{ $detail->product->name }}</p>
                                    <p class="mt-1 text-xs text-[#444653]">{{ $detail->product->tipe === 'barang' ? 'Part' : 'Jasa' }}</p>
                                </td>
                                <td class="px-4 py-4 text-right text-sm text-[#191c1e]">{{ $detail->qty }}</td>
                                <td class="px-4 py-4 text-right text-sm text-[#191c1e]">{{ \App\Support\Rupiah::format($detail->harga_satuan) }}</td>
                                <td class="px-4 py-4 text-right text-sm font-semibold text-[#191c1e]">{{ \App\Support\Rupiah::format($detail->subtotal) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-[#444653]">Belum ada item servis.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-[#c4c5d5] bg-[#f2f4f6]">
                            <td colspan="4" class="px-4 py-4 text-right text-sm font-semibold text-[#191c1e]">Total Biaya</td>
                            <td class="px-4 py-4 text-right text-[18px] font-semibold text-[#00288e]">{{ \App\Support\Rupiah::format($service->total_biaya) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[0.95fr_1.05fr]">
                <div class="rounded-xl border border-[#c4c5d5] bg-[#f2f4f6] p-5">
                    <p class="text-xs font-semibold uppercase text-[#444653]">Status Pembayaran</p>
                    @if ($payment)
                        <div class="mt-4 inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $paymentBadgeClasses($payment->status) }}">
                            {{ \App\Support\UiLabel::paymentStatus($payment->status) }}
                        </div>
                        <div class="mt-4 space-y-3 rounded-xl border border-[#c4c5d5] bg-white px-4 py-4 shadow-sm">
                            <p class="text-sm text-[#444653]"><span class="font-semibold text-[#191c1e]">Metode:</span> {{ \App\Support\UiLabel::paymentMethod($payment->metode) }}</p>
                            <p class="text-sm text-[#444653]"><span class="font-semibold text-[#191c1e]">Slug:</span> {{ $payment->metode }}</p>
                            @if ($payment->provider)
                                <p class="text-sm text-[#444653]"><span class="font-semibold text-[#191c1e]">Penyedia:</span> {{ $payment->provider }}</p>
                            @endif
                            @if ($payment->reference)
                                <p class="text-sm text-[#444653]"><span class="font-semibold text-[#191c1e]">Referensi:</span> {{ $payment->reference }}</p>
                            @endif
                            @if ($payment->sync_status)
                                <p class="text-sm text-[#444653]"><span class="font-semibold text-[#191c1e]">Sinkronisasi:</span> {{ \App\Support\UiLabel::paymentStatus($payment->sync_status) }}</p>
                            @endif
                        </div>
                    @else
                        <div class="mt-4 rounded-xl border border-dashed border-[#c4c5d5] bg-white px-4 py-4 text-sm text-[#444653]">
                            Belum ada pembayaran tercatat.
                        </div>
                    @endif
                </div>

                <div class="rounded-xl border border-[#c4c5d5] bg-[#f2f4f6] p-5">
                    <p class="text-xs font-semibold uppercase text-[#444653]">Tanda Tangan</p>
                    <div class="mt-4 grid gap-6 sm:grid-cols-2">
                        <div class="rounded-lg border border-[#c4c5d5] bg-white px-4 py-6 text-center">
                            <p class="mb-16 text-sm text-[#444653]">Diterima Oleh</p>
                            <div class="mx-auto mb-2 w-3/4 border-b border-[#c4c5d5]"></div>
                            <p class="font-semibold text-[#191c1e]">{{ $service->kendaraan->customer->name }}</p>
                        </div>
                        <div class="rounded-lg border border-[#c4c5d5] bg-white px-4 py-6 text-center">
                            <p class="mb-16 text-sm text-[#444653]">Hormat Kami</p>
                            <div class="mx-auto mb-2 w-3/4 border-b border-[#c4c5d5]"></div>
                            <p class="font-semibold text-[#191c1e]">Otomate Mekanik</p>
                        </div>
                    </div>
                </div>
            </div>

            @if ($payment?->isDigitalMethod() && $payment->status === 'pending')
                <div class="print-hide mt-6 flex flex-wrap gap-3">
                    @foreach (['paid' => 'Konfirmasi Pembayaran', 'failed' => 'Tandai Gagal', 'expired' => 'Tandai Kedaluwarsa'] as $status => $label)
                        <form method="POST" action="{{ route('mekanik.payments.sync', $payment) }}">
                            @csrf
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button type="submit" class="rounded-lg border border-[#c4c5d5] bg-white px-4 py-2 text-xs font-semibold text-[#191c1e] transition-colors hover:bg-[#eceef0]">
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            @endif

            <div class="mt-6 border-t border-[#c4c5d5] pt-4 text-center text-xs text-[#444653]">
                Terima kasih atas kepercayaan Anda merawat kendaraan di Otomate. Garansi servis 14 hari atau 1000 km.
            </div>
        </div>
    </section>
@endsection
