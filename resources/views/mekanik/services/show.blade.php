@extends('layouts.mekanik')

@section('title', 'Detail Job')

@php
    $statusBadgeClasses = $statusBadgeClasses ?? function (?string $status): string {
        return match ($status) {
            'queued' => 'bg-[#dde1ff] text-[#173bab]',
            'checked_in', 'inspection', 'in_progress' => 'bg-[#d0e1fb] text-[#38485d]',
            'ready_for_pickup', 'done' => 'bg-[#e8f5e9] text-[#2e7d32]',
            default => 'bg-[#eceef0] text-[#475569]',
        };
    };

    $paymentBadgeClasses = $paymentBadgeClasses ?? function (?string $status): string {
        return match ($status) {
            'lunas', 'paid' => 'bg-[#e8f5e9] text-[#2e7d32]',
            'pending' => 'bg-[#fff8e1] text-[#f57f17]',
            'expired', 'failed' => 'bg-[#ffebee] text-[#c62828]',
            default => 'bg-[#eceef0] text-[#475569]',
        };
    };

    $workflow = \App\Models\Service::mekanikOperationalWorkflow();
    $currentIndex = array_search($service->operational_status, $workflow, true);
    $nextStatus = is_int($currentIndex) ? $workflow[$currentIndex + 1] ?? null : null;
    $latestPayment = $payment ?? $service->payments->sortByDesc('id')->first();
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex items-center gap-2 rounded-lg bg-[#c9e6ff]/40 p-3 text-sm font-medium text-[#003853]">
            <span class="material-symbols-outlined text-[20px]">lock</span>
            <span>Hanya mekanik yang ditugaskan yang dapat mengubah detail servis ini.</span>
        </div>

        <div class="rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <a href="{{ route('mekanik.jobs.index') }}" class="mb-2 inline-flex items-center gap-1 text-sm text-[#444653] transition-colors hover:text-[#00288e]">
                        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                        Kembali ke Daftar Servis
                    </a>
                    <h1 class="text-[24px] font-semibold text-[#191c1e]">
                        Detail Servis
                        <span class="text-[#444653]">#SRV-{{ str_pad((string) $service->id, 6, '0', STR_PAD_LEFT) }}</span>
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm text-[#444653]">Status Pekerjaan:</span>
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadgeClasses($service->operational_status) }}">
                        {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                    </span>
                    @if ($nextStatus)
                        <form method="POST" action="{{ route('mekanik.services.update-status', $service) }}">
                            @csrf
                            <button
                                type="submit"
                                name="operational_status"
                                value="{{ $nextStatus }}"
                                class="rounded-lg bg-[#00288e] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1e40af]"
                            >
                                Ubah ke {{ \App\Support\UiLabel::serviceStatus($nextStatus) }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <article class="flex items-start gap-4 rounded-xl border border-[#c4c5d5] bg-white p-5 shadow-sm">
                        <div class="rounded-lg bg-[#1e40af]/10 p-3 text-[#00288e]">
                            <span class="material-symbols-outlined">person</span>
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Customer</p>
                            <p class="text-base font-semibold text-[#191c1e]">{{ $service->kendaraan->customer->name }}</p>
                            <p class="mt-1 text-sm text-[#444653]">{{ $service->kendaraan->customer->phone }}</p>
                        </div>
                    </article>

                    <article class="flex items-start gap-4 rounded-xl border border-[#c4c5d5] bg-white p-5 shadow-sm">
                        <div class="rounded-lg bg-[#005074]/10 p-3 text-[#005074]">
                            <span class="material-symbols-outlined">directions_car</span>
                        </div>
                        <div>
                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Kendaraan</p>
                            <p class="text-base font-semibold text-[#191c1e]">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</p>
                            <div class="mt-2 inline-block rounded border border-[#c4c5d5] bg-[#e6e8ea] px-2 py-1 font-mono text-xs text-[#191c1e]">
                                {{ $service->kendaraan->plat_nomor }}
                            </div>
                        </div>
                    </article>
                </div>

                <section class="overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm">
                    <div class="border-b border-[#c4c5d5] bg-[#f2f4f6]/60 px-5 py-4">
                        <h2 class="flex items-center gap-2 text-[18px] font-semibold text-[#191c1e]">
                            <span class="material-symbols-outlined text-[#00288e]">assignment</span>
                            Ringkasan Servis
                        </h2>
                    </div>
                    <div class="grid gap-4 p-5 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-semibold uppercase text-[#444653]">Keluhan</p>
                            <p class="mt-2 text-sm leading-6 text-[#191c1e]">{{ $service->keluhan }}</p>
                        </div>
                        <div class="grid gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase text-[#444653]">Odometer Saat Service</p>
                                <p class="mt-2 text-sm text-[#191c1e]">{{ $service->odometer_saat_service ? number_format((int) $service->odometer_saat_service) . ' km' : '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase text-[#444653]">Mekanik Tertugas</p>
                                <p class="mt-2 text-sm text-[#191c1e]">{{ $service->assignedMekanik?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-semibold uppercase text-[#444653]">Workflow</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($workflow as $index => $step)
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $index <= (is_int($currentIndex) ? $currentIndex : 0) ? 'bg-[#d0e1fb] text-[#38485d]' : 'bg-[#eceef0] text-[#444653]' }}">
                                            {{ \App\Support\UiLabel::serviceStatus($step) }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-[#c4c5d5] bg-[#f2f4f6]/60 px-5 py-4">
                        <h2 class="flex items-center gap-2 text-[18px] font-semibold text-[#191c1e]">
                            <span class="material-symbols-outlined text-[#00288e]">build</span>
                            Daftar Pekerjaan & Part
                        </h2>
                        <span class="text-sm font-semibold text-[#00288e]">{{ \App\Support\Rupiah::format($service->total_biaya) }}</span>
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
                                @forelse ($service->serviceDetails as $detail)
                                    <tr class="transition-colors hover:bg-[#f7f9fb]">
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
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-10 text-center text-sm text-[#444653]">Belum ada item servis.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-[#c4c5d5] bg-[#f2f4f6]/50">
                                    <td colspan="4" class="px-4 py-4 text-right text-sm font-semibold text-[#191c1e]">Subtotal</td>
                                    <td class="px-4 py-4 text-right text-base font-bold text-[#191c1e]">{{ \App\Support\Rupiah::format($service->total_biaya) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <section class="relative overflow-hidden rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm">
                    <div class="absolute right-0 top-0 h-32 w-32 -mr-10 -mt-10 rounded-bl-full bg-[#00288e]/5"></div>
                    <div class="relative z-10">
                        <div class="mb-6 flex items-center justify-between gap-3">
                            <h2 class="text-[18px] font-semibold text-[#191c1e]">
                                {{ $latestPayment ? 'Ringkasan Pembayaran' : 'Buat Pembayaran' }}
                            </h2>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $latestPayment ? $paymentBadgeClasses($latestPayment->status) : 'bg-[#ffdad6] text-[#93000a]' }}">
                                @if ($latestPayment)
                                    {{ \App\Support\UiLabel::paymentStatus($latestPayment->status) }}
                                @else
                                    Belum Lunas
                                @endif
                            </span>
                        </div>

                        <div class="space-y-5">
                            <div class="flex items-center justify-between rounded-lg border border-[#c4c5d5] bg-[#eceef0] p-4">
                                <span class="text-sm text-[#444653]">Total Tagihan</span>
                                <span class="text-[18px] font-bold text-[#00288e]">{{ \App\Support\Rupiah::format($service->total_biaya) }}</span>
                            </div>

                            @if ($latestPayment)
                                <div class="space-y-3">
                                    <div>
                                        <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Metode Pembayaran</p>
                                        <p class="text-sm text-[#191c1e]">{{ \App\Support\UiLabel::paymentMethod($latestPayment->metode) }}</p>
                                    </div>
                                    @if ($latestPayment->provider)
                                        <div>
                                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Provider</p>
                                            <p class="text-sm text-[#191c1e]">{{ $latestPayment->provider }}</p>
                                        </div>
                                    @endif
                                    <div>
                                        <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Jumlah Bayar</p>
                                        <p class="text-sm text-[#191c1e]">{{ \App\Support\Rupiah::format($latestPayment->jumlah) }}</p>
                                    </div>
                                    @if ($latestPayment->reference)
                                        <div>
                                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Referensi</p>
                                            <p class="text-sm text-[#191c1e]">{{ $latestPayment->reference }}</p>
                                        </div>
                                    @endif
                                    @if ($latestPayment->sync_status)
                                        <div>
                                            <p class="mb-1 text-xs font-semibold uppercase text-[#444653]">Sinkronisasi</p>
                                            <p class="text-sm text-[#191c1e]">{{ \App\Support\UiLabel::paymentStatus($latestPayment->sync_status) }}</p>
                                        </div>
                                    @endif
                                </div>

                                <div class="space-y-3 border-t border-[#c4c5d5] pt-4">
                                    <a
                                        href="{{ route('mekanik.invoices.show', $service) }}"
                                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-[#c4c5d5] bg-white px-4 py-3 text-sm font-semibold text-[#00288e] transition-colors hover:bg-[#dde1ff]"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                        Lihat Invoice
                                    </a>

                                    @if ($latestPayment->isDigitalMethod() && $latestPayment->status === 'pending')
                                        <div class="flex flex-wrap gap-2">
                                            @foreach (['paid' => 'Konfirmasi', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'] as $status => $label)
                                                <form method="POST" action="{{ route('mekanik.payments.sync', $latestPayment) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="{{ $status }}">
                                                    <button type="submit" class="rounded-lg border border-[#c4c5d5] px-3 py-2 text-xs font-semibold text-[#191c1e] transition-colors hover:bg-[#eceef0]">
                                                        {{ $label }}
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @elseif ($service->operational_status === 'ready_for_pickup')
                                <a
                                    href="{{ route('mekanik.payments.create', $service) }}"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#00288e] px-4 py-3 text-sm font-semibold text-white transition-colors hover:bg-[#1e40af]"
                                >
                                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                    Catat Pembayaran
                                </a>
                            @else
                                <p class="text-sm text-[#444653]">Pembayaran akan dicatat setelah pekerjaan siap diambil.</p>
                            @endif
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </section>
@endsection
