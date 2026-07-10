@extends('layouts.customer-prototype')

@section('title', 'Riwayat Servis')

@section('content')
    @include('customer.partials.prototype-navigation', ['active' => 'services'])

    <main class="flex-1 mt-0 md:mt-16 p-gutter-mobile md:p-gutter-desktop w-full max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-4">
            <div>
                <h1 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg-mobile md:font-headline-lg text-primary mb-2">Riwayat Servis</h1>
                <p class="text-on-surface-variant text-body-md font-body-md">Semua riwayat pengerjaan kendaraan Anda, lengkap dengan invoice dan detail servis.</p>
            </div>
            <a href="{{ route('customer.bookings.create') }}" class="bg-primary text-on-primary font-label-md text-label-md px-4 py-2 rounded-lg hover:bg-surface-tint transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">add</span> Booking Baru
            </a>
        </div>

        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container text-on-surface font-headline-sm text-headline-sm border-b border-outline-variant/50">
                            <th class="p-table-cell-padding font-semibold">Tanggal</th>
                            <th class="p-table-cell-padding font-semibold">Kendaraan</th>
                            <th class="p-table-cell-padding font-semibold">Keluhan</th>
                            <th class="p-table-cell-padding font-semibold">Status</th>
                            <th class="p-table-cell-padding font-semibold">Total</th>
                            <th class="p-table-cell-padding font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-body-md font-body-md">
                        @forelse ($services as $service)
                            <tr class="border-b border-outline-variant/30 hover:bg-surface-container-low transition-colors">
                                <td class="p-table-cell-padding">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-outline text-[18px]">calendar_today</span>
                                        <div>
                                            <div class="font-semibold text-on-surface">{{ $service->tanggal?->format('d M Y') ?? '-' }}</div>
                                            <div class="text-on-surface-variant text-body-sm">ID #{{ $service->id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-table-cell-padding">
                                    <div class="font-semibold text-on-surface">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</div>
                                    <div class="text-on-surface-variant text-body-sm">{{ $service->kendaraan->plat_nomor }}</div>
                                </td>
                                <td class="p-table-cell-padding text-on-surface">{{ $service->keluhan }}</td>
                                <td class="p-table-cell-padding">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-label-md font-label-md bg-secondary-container text-on-secondary-container">
                                        {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                                    </span>
                                </td>
                                <td class="p-table-cell-padding text-on-surface font-semibold">{{ \App\Support\Rupiah::format($service->total_biaya) }}</td>
                                <td class="p-table-cell-padding">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('customer.services.show', $service) }}" class="inline-flex items-center gap-1 rounded-lg border border-outline-variant px-3 py-2 text-body-sm font-semibold text-primary hover:bg-surface-container">
                                            <span class="material-symbols-outlined text-[16px]">visibility</span> Detail
                                        </a>
                                        @if ($service->payments->isNotEmpty())
                                            <a href="{{ route('customer.invoices.show', $service) }}" class="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-2 text-body-sm font-semibold text-on-primary hover:bg-surface-tint">
                                                <span class="material-symbols-outlined text-[16px]">receipt_long</span> Invoice
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-body-sm text-on-surface-variant">Belum ada histori servis untuk akun ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="md:hidden flex flex-col">
                @forelse ($services as $service)
                    <div class="p-4 border-b border-outline-variant/30 active:bg-surface-container-low transition-colors">
                        <div class="flex justify-between items-start mb-3 gap-3">
                            <div>
                                <div class="font-semibold text-on-surface">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</div>
                                <div class="text-on-surface-variant text-body-sm">{{ $service->kendaraan->plat_nomor }}</div>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-label-md bg-secondary-container text-on-secondary-container">
                                {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                            </span>
                        </div>
                        <div class="text-on-surface mb-2 font-body-sm">{{ $service->keluhan }}</div>
                        <div class="flex items-center gap-2 text-on-surface-variant text-body-sm mb-3">
                            <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                            <span>{{ $service->tanggal?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-semibold text-primary">{{ \App\Support\Rupiah::format($service->total_biaya) }}</span>
                            <div class="flex gap-2">
                                <a href="{{ route('customer.services.show', $service) }}" class="inline-flex items-center gap-1 rounded-lg border border-outline-variant px-3 py-2 text-body-sm font-semibold text-primary">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span> Detail
                                </a>
                                @if ($service->payments->isNotEmpty())
                                    <a href="{{ route('customer.invoices.show', $service) }}" class="inline-flex items-center gap-1 rounded-lg bg-primary px-3 py-2 text-body-sm font-semibold text-on-primary">
                                        <span class="material-symbols-outlined text-[16px]">receipt_long</span> Invoice
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-body-sm text-on-surface-variant">Belum ada histori servis untuk akun ini.</div>
                @endforelse
            </div>
        </div>
    </main>
@endsection
