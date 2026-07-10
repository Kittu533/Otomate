@extends('layouts.customer-prototype')

@section('title', 'Jadwal Booking')

@section('content')
    @include('customer.partials.prototype-navigation', ['active' => 'bookings'])

    <main class="flex-1 mt-0 md:mt-16 p-gutter-mobile md:p-gutter-desktop w-full max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-4">
            <div>
                <h1 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg-mobile md:font-headline-lg text-primary mb-2">Jadwal Booking</h1>
                <p class="text-on-surface-variant text-body-md font-body-md">Kelola jadwal perawatan dan perbaikan kendaraan Anda.</p>
            </div>
            <div class="flex gap-3 w-full md:w-auto">
                <a href="{{ route('customer.bookings.create') }}" class="md:hidden flex-1 bg-primary text-on-primary font-label-md text-label-md px-4 py-3 rounded-lg flex items-center justify-center gap-2 hover:bg-surface-tint active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[18px]">add</span> Booking Baru
                </a>
            </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container text-on-surface font-headline-sm text-headline-sm border-b border-outline-variant/50">
                            <th class="p-table-cell-padding font-semibold">Tanggal & Jam Booking</th>
                            <th class="p-table-cell-padding font-semibold">Kendaraan</th>
                            <th class="p-table-cell-padding font-semibold">Keluhan</th>
                            <th class="p-table-cell-padding font-semibold">Status</th>
                            <th class="p-table-cell-padding font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-body-md font-body-md">
                        @forelse ($bookings as $booking)
                            @php
                                $latestTimeline = collect([
                                    $booking->ready_at,
                                    $booking->started_at,
                                    $booking->inspection_at,
                                    $booking->check_in_at,
                                    $booking->reviewed_at,
                                    $booking->created_at,
                                ])->filter()->first();
                                $bookingStatusClasses = match ($booking->status) {
                                    'confirmed', 'assigned', 'checked_in', 'inspection', 'in_progress', 'ready_for_pickup' => 'bg-secondary-container text-on-secondary-container',
                                    'done' => 'bg-[#e8f5e9] text-[#2e7d32]',
                                    'rejected', 'cancelled' => 'bg-error-container text-on-error-container',
                                    default => 'bg-surface-variant text-on-surface-variant border border-outline-variant/50',
                                };
                            @endphp
                            <tr class="border-b border-outline-variant/30 hover:bg-surface-container-low transition-colors group">
                                <td class="p-table-cell-padding">
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined text-outline text-[18px]">calendar_today</span>
                                        <div>
                                            <div class="font-semibold text-on-surface">{{ $booking->preferred_date?->format('d M Y') ?? '-' }}</div>
                                            <div class="text-on-surface-variant text-body-sm">{{ $booking->preferred_time }}</div>
                                            <div class="text-on-surface-variant text-body-sm">Update terakhir {{ $latestTimeline?->format('H:i') ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-table-cell-padding">
                                    <div class="font-semibold text-on-surface">{{ $booking->kendaraan->merk }} {{ $booking->kendaraan->model }}</div>
                                    <div class="text-on-surface-variant text-body-sm">{{ $booking->kendaraan->plat_nomor }}</div>
                                </td>
                                <td class="p-table-cell-padding text-on-surface">{{ $booking->complaint }}</td>
                                <td class="p-table-cell-padding">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-label-md font-label-md {{ $bookingStatusClasses }}">
                                        {{ \App\Support\UiLabel::bookingStatus($booking->status) }}
                                    </span>
                                </td>
                                <td class="p-table-cell-padding">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('customer.bookings.show', $booking) }}" class="inline-flex items-center gap-1 rounded-lg border border-outline-variant px-3 py-2 text-body-sm font-semibold text-primary hover:bg-surface-container">
                                            <span class="material-symbols-outlined text-[16px]">visibility</span> Detail
                                        </a>
                                        @if (in_array($booking->status, ['requested', 'confirmed'], true))
                                            <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                                                @csrf
                                                <button class="inline-flex items-center gap-1 rounded-lg border border-error px-3 py-2 text-body-sm font-semibold text-error hover:bg-error-container" type="submit">
                                                    <span class="material-symbols-outlined text-[16px]">cancel</span> Batalkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-body-sm text-on-surface-variant">Belum ada booking. Buat booking baru untuk mulai antrian servis.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="md:hidden flex flex-col">
                        @forelse ($bookings as $booking)
                            @php
                                $latestTimeline = collect([
                                    $booking->ready_at,
                                    $booking->started_at,
                                    $booking->inspection_at,
                                    $booking->check_in_at,
                                    $booking->reviewed_at,
                                    $booking->created_at,
                                ])->filter()->first();
                            @endphp
                            <div class="p-4 border-b border-outline-variant/30 active:bg-surface-container-low transition-colors">
                                <div class="flex justify-between items-start mb-3">
                                    <div>
                                        <div class="font-semibold text-on-surface">{{ $booking->kendaraan->merk }} {{ $booking->kendaraan->model }}</div>
                                        <div class="text-on-surface-variant text-body-sm">{{ $booking->kendaraan->plat_nomor }}</div>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-label-md bg-secondary-container text-on-secondary-container">
                                {{ \App\Support\UiLabel::bookingStatus($booking->status) }}
                            </span>
                        </div>
                        <div class="text-on-surface mb-2 font-body-sm">{{ $booking->complaint }}</div>
                                <div class="flex items-center gap-2 text-on-surface-variant text-body-sm mb-3">
                                    <span class="material-symbols-outlined text-[16px]">calendar_today</span>
                                    <span>{{ $booking->preferred_date?->format('d M Y') ?? '-' }}, {{ $booking->preferred_time }}</span>
                                </div>
                                <div class="text-on-surface-variant text-body-sm mb-3">Update terakhir {{ $latestTimeline?->format('H:i') ?? '-' }}</div>
                                <div class="flex gap-2">
                                    <a href="{{ route('customer.bookings.show', $booking) }}" class="inline-flex items-center gap-1 rounded-lg border border-outline-variant px-3 py-2 text-body-sm font-semibold text-primary">
                                        <span class="material-symbols-outlined text-[16px]">visibility</span> Detail
                                    </a>
                            @if (in_array($booking->status, ['requested', 'confirmed'], true))
                                <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                                    @csrf
                                    <button class="inline-flex items-center gap-1 rounded-lg border border-error px-3 py-2 text-body-sm font-semibold text-error" type="submit">
                                        <span class="material-symbols-outlined text-[16px]">cancel</span> Batalkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-body-sm text-on-surface-variant">Belum ada booking. Buat booking baru untuk mulai antrian servis.</div>
                @endforelse
            </div>
        </div>
    </main>
@endsection
