@extends('layouts.customer-prototype')

@section('title', 'Dashboard Customer')

@section('content')
    @php
        $welcomeName = auth()->user()->customer?->name ?? auth()->user()->name;
        $headlineReminder = $reminders->first();
        $bookingBadgeClass = $latestBooking
            ? match ($latestBooking->status) {
                'done' => 'bg-[#e8f5e9] text-[#2e7d32]',
                'confirmed', 'assigned', 'checked_in', 'inspection', 'in_progress', 'ready_for_pickup' => 'bg-secondary-container text-on-secondary-container',
                'cancelled', 'rejected' => 'bg-error-container text-on-error-container',
                default => 'bg-surface-variant text-on-surface-variant',
            }
            : 'bg-surface-variant text-on-surface-variant';
    @endphp

    @include('customer.partials.prototype-navigation', ['active' => 'dashboard'])

    <main class="pt-20 md:pt-24 pb-24 md:pb-12 px-gutter-mobile md:px-gutter-desktop max-w-7xl mx-auto space-y-6">
        <header class="flex flex-col md:flex-row justify-between items-start md:items-end mb-8 gap-4">
            <div>
                <h1 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg-mobile md:font-headline-lg text-on-surface">Halo, {{ $welcomeName }}</h1>
                <p class="text-body-md font-body-md text-on-surface-variant mt-2">Ringkasan booking, servis, dan pengingat kendaraan Anda.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('customer.bookings.create') }}" class="bg-primary text-on-primary px-4 py-2 rounded-lg text-label-md font-label-md hover:opacity-80 transition-opacity">Booking Servis</a>
                <a href="{{ route('customer.services.index') }}" class="bg-surface-container text-on-surface px-4 py-2 rounded-lg text-label-md font-label-md hover:bg-surface-container-high transition-colors">Riwayat Servis</a>
            </div>
        </header>

        @if ($headlineReminder)
            <section class="bg-error-container text-on-error-container p-4 rounded-xl border border-[#ffb4ab] flex items-start gap-4 shadow-sm">
                <span class="material-symbols-outlined text-error mt-0.5">warning</span>
                <div class="flex-1">
                    <h2 class="text-headline-sm font-headline-sm font-bold text-error">Pengingat Servis</h2>
                    <p class="text-body-md font-body-md mt-1">{{ $headlineReminder->message }}</p>
                    <p class="text-body-sm font-body-sm mt-1">{{ $headlineReminder->kendaraan->plat_nomor }} • {{ $headlineReminder->recommended_date?->format('d M Y') }}</p>
                </div>
                <a href="{{ route('customer.bookings.create') }}" class="bg-error text-on-error px-4 py-2 rounded-lg text-label-md font-label-md font-bold whitespace-nowrap hover:bg-[#93000a] transition-colors">Booking Sekarang</a>
            </section>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant shadow-sm flex flex-col justify-between">
                <div class="flex justify-between items-start mb-4">
                    <h2 class="text-label-md font-label-md text-on-surface-variant uppercase tracking-wide">Total Servis</h2>
                    <div class="p-2 bg-secondary-container text-on-secondary-container rounded-lg">
                        <span class="material-symbols-outlined text-[20px]">build</span>
                    </div>
                </div>
                <div>
                    <span class="text-headline-lg font-headline-lg text-on-surface font-bold">{{ $serviceCount }}</span>
                    <p class="text-body-sm font-body-sm text-on-surface-variant mt-1">Riwayat servis tersimpan</p>
                </div>
            </div>

            <div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant shadow-sm flex flex-col justify-between">
                <div class="flex justify-between items-start mb-4">
                    <h2 class="text-label-md font-label-md text-on-surface-variant uppercase tracking-wide">Booking Aktif</h2>
                    <div class="p-2 bg-primary-container text-on-primary-container rounded-lg">
                        <span class="material-symbols-outlined text-[20px]">pending</span>
                    </div>
                </div>
                <div>
                    <span class="text-headline-lg font-headline-lg text-primary font-bold">{{ $activeBookingCount }}</span>
                    <p class="text-body-sm font-body-sm text-on-surface-variant mt-1">Booking yang masih berjalan</p>
                </div>
            </div>

            <div class="bg-surface-container-lowest p-6 rounded-xl border border-outline-variant shadow-sm flex flex-col justify-between lg:col-span-2">
                <div class="flex justify-between items-start mb-4">
                    <h2 class="text-label-md font-label-md text-on-surface-variant uppercase tracking-wide">Booking Terbaru</h2>
                    <div class="p-2 bg-tertiary-container text-on-tertiary-container rounded-lg">
                        <span class="material-symbols-outlined text-[20px]">event</span>
                    </div>
                </div>
                @if ($latestBooking)
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <p class="text-body-lg font-body-lg font-bold text-on-surface">{{ $latestBooking->booking_code ?? 'Booking #' . $latestBooking->id }}</p>
                            <p class="text-body-sm font-body-sm text-on-surface-variant mt-1">{{ $latestBooking->kendaraan->plat_nomor }} • {{ $latestBooking->preferred_date?->format('d M Y') }} {{ $latestBooking->preferred_time }}</p>
                        </div>
                        <a href="{{ route('customer.bookings.show', $latestBooking) }}" class="text-primary text-label-md font-label-md font-bold hover:underline flex items-center gap-1">Lihat Detail <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
                    </div>
                @else
                    <p class="text-body-sm font-body-sm text-on-surface-variant">Belum ada booking aktif.</p>
                @endif
            </div>

            <div class="bg-surface-container-lowest rounded-xl border border-outline-variant shadow-sm md:col-span-2 lg:col-span-2 overflow-hidden flex flex-col">
                <div class="p-5 border-b border-outline-variant bg-surface-container-low flex justify-between items-center">
                    <h2 class="text-headline-sm font-headline-sm text-on-surface font-bold">Booking Aktif</h2>
                    <a href="{{ route('customer.bookings.index') }}" class="text-on-surface-variant hover:text-primary transition-colors"><span class="material-symbols-outlined">chevron_right</span></a>
                </div>
                <div class="p-0 flex-1 overflow-y-auto">
                    @if ($latestBooking)
                        <div class="flex items-center justify-between p-4 border-b border-outline-variant hover:bg-surface-container transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center">
                                    <span class="material-symbols-outlined">directions_car</span>
                                </div>
                                <div>
                                    <h3 class="text-body-md font-body-md font-bold text-on-surface">{{ $latestBooking->kendaraan->plat_nomor }}</h3>
                                    <p class="text-body-sm font-body-sm text-on-surface-variant">{{ $latestBooking->preferred_date?->format('d M Y') }} • {{ $latestBooking->preferred_time }}</p>
                                </div>
                            </div>
                            <span class="text-label-md font-label-md px-3 py-1 rounded-full font-bold {{ $bookingBadgeClass }}">{{ \App\Support\UiLabel::bookingStatus($latestBooking->status) }}</span>
                        </div>
                    @else
                        <div class="p-6 text-body-sm font-body-sm text-on-surface-variant">Belum ada booking aktif.</div>
                    @endif

                    @foreach ($reminders->take(2) as $reminder)
                        <div class="flex items-center justify-between p-4 border-b border-outline-variant hover:bg-surface-container transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-error-container text-on-error-container flex items-center justify-center">
                                    <span class="material-symbols-outlined">notifications_active</span>
                                </div>
                                <div>
                                    <h3 class="text-body-md font-body-md font-bold text-on-surface">{{ $reminder->kendaraan->plat_nomor }}</h3>
                                    <p class="text-body-sm font-body-sm text-on-surface-variant">{{ $reminder->message }}</p>
                                </div>
                            </div>
                            <span class="bg-error-container text-on-error-container text-label-md font-label-md px-3 py-1 rounded-full font-bold">Reminder</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-surface-container-lowest rounded-xl border border-outline-variant shadow-sm md:col-span-1 lg:col-span-2 flex flex-col p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-headline-sm font-headline-sm text-on-surface font-bold">Servis Terakhir</h2>
                    <span class="material-symbols-outlined text-outline">history</span>
                </div>
                @if ($latestService)
                    <div class="flex items-center gap-4 mb-4">
                        <div class="w-16 h-16 rounded-lg bg-surface-container-high border border-outline-variant flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined text-[28px]">directions_car</span>
                        </div>
                        <div>
                            <h3 class="text-body-lg font-body-lg font-bold text-on-surface">{{ $latestService->kendaraan->merk }} {{ $latestService->kendaraan->model }}</h3>
                            <p class="text-body-sm font-body-sm text-on-surface-variant">{{ $latestService->kendaraan->plat_nomor }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-y-4 mb-6">
                        <div>
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1 uppercase">Tanggal</p>
                            <p class="text-body-md font-body-md font-semibold">{{ $latestService->tanggal?->format('d M Y') ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1 uppercase">Status</p>
                            <span class="bg-[#e8f5e9] text-[#2e7d32] text-label-md font-label-md px-2 py-0.5 rounded font-bold">{{ \App\Support\UiLabel::serviceStatus($latestService->operational_status) }}</span>
                        </div>
                        <div class="col-span-2">
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1 uppercase">Total Biaya</p>
                            <p class="text-body-lg font-body-lg font-bold text-primary">{{ \App\Support\Rupiah::format($latestService->total_biaya) }}</p>
                        </div>
                    </div>
                    <a href="{{ route('customer.services.show', $latestService) }}" class="text-primary text-label-md font-label-md font-bold hover:underline flex items-center gap-1">Lihat Detail <span class="material-symbols-outlined text-[16px]">arrow_forward</span></a>
                @else
                    <p class="text-body-sm font-body-sm text-on-surface-variant">Belum ada histori servis.</p>
                @endif
            </div>

            <div class="bg-surface-container-lowest rounded-xl border border-outline-variant shadow-sm md:col-span-3 lg:col-span-4 p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-headline-sm font-headline-sm text-on-surface font-bold">Rekomendasi Servis</h2>
                    <a href="{{ route('customer.bookings.create') }}" class="text-primary text-label-md font-label-md font-bold hover:underline">Booking Baru</a>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    @forelse ($recommendations as $recommendation)
                        <article class="rounded-xl border border-outline-variant bg-surface p-4">
                            <p class="text-body-md font-body-md font-bold text-on-surface">{{ $recommendation['plat_nomor'] }}</p>
                            <p class="text-body-sm font-body-sm text-on-surface-variant mt-2">{{ $recommendation['message'] }}</p>
                        </article>
                    @empty
                        <div class="rounded-xl border border-outline-variant bg-surface p-4 text-body-sm font-body-sm text-on-surface-variant md:col-span-2">
                            Belum ada rekomendasi servis tambahan.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </main>
@endsection
