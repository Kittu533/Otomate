@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('customer.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pelanggan</p>
                <h1 class="mt-2 text-2xl font-semibold text-stone-900">Dashboard Pelanggan</h1>
                <p class="mt-1 text-sm text-stone-600">Pantau booking, servis, dan pengingat kendaraan dari satu halaman.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('customer.bookings.create') }}" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-stone-950">Buat Booking</a>
                <a href="{{ route('customer.services.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm font-semibold text-stone-700">Riwayat Servis</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Total Servis</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $serviceCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Booking Aktif</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $activeBookingCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Pengingat Servis</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $reminders->count() }}</p>
            </article>
        </div>

        <div class="mt-6 space-y-3">
            @forelse ($reminders as $reminder)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $reminder->message }}</p>
                    <p class="text-sm text-stone-600">{{ $reminder->kendaraan->plat_nomor }} • {{ $reminder->recommended_date?->format('Y-m-d') }}</p>
                </article>
            @empty
                <p class="text-sm text-stone-600">Belum ada pengingat servis.</p>
            @endforelse
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-stone-900">Booking Terbaru</p>
                        @if ($latestBooking)
                            <p class="mt-2 font-medium text-stone-900">{{ $latestBooking->booking_code ?? 'Booking #' . $latestBooking->id }}</p>
                            <p class="text-sm text-stone-600">{{ $latestBooking->kendaraan->plat_nomor }} • {{ \App\Support\UiLabel::bookingStatus($latestBooking->status) }}</p>
                            <p class="text-sm text-stone-600">{{ $latestBooking->preferred_date?->format('Y-m-d') }} {{ $latestBooking->preferred_time }}</p>
                        @else
                            <p class="mt-2 text-sm text-stone-600">Belum ada booking. Mulai dari booking servis pertama.</p>
                        @endif
                    </div>
                    <a href="{{ $latestBooking ? route('customer.bookings.show', $latestBooking) : route('customer.bookings.create') }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700">
                        {{ $latestBooking ? 'Lihat Detail' : 'Buat Booking' }}
                    </a>
                </div>
            </article>

            <article class="rounded-md border border-stone-200 px-4 py-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-stone-900">Servis Terakhir</p>
                        @if ($latestService)
                            <p class="mt-2 font-medium text-stone-900">{{ $latestService->kendaraan->plat_nomor }}</p>
                            <p class="text-sm text-stone-600">{{ $latestService->keluhan }}</p>
                            <p class="text-sm text-stone-600">Status: {{ \App\Support\UiLabel::serviceStatus($latestService->operational_status) }}</p>
                        @else
                            <p class="mt-2 text-sm text-stone-600">Belum ada histori servis.</p>
                        @endif
                    </div>
                    @if ($latestService)
                        <a href="{{ route('customer.services.show', $latestService) }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700">
                            Lihat Detail
                        </a>
                    @endif
                </div>
            </article>
        </div>

        <div class="mt-6">
            <p class="text-sm font-semibold text-stone-900">Rekomendasi Servis</p>

            <div class="mt-3 space-y-3">
                @forelse ($recommendations as $recommendation)
                    <article class="rounded-md border border-stone-200 px-4 py-3">
                        <p class="font-medium text-stone-900">{{ $recommendation['plat_nomor'] }}</p>
                        <p class="text-sm text-stone-600">{{ $recommendation['message'] }}</p>
                    </article>
                @empty
                    <p class="text-sm text-stone-600">Belum ada rekomendasi servis tambahan.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
