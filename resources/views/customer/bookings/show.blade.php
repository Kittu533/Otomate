@extends('layouts.customer-prototype')

@section('title', 'Detail Booking')

@section('content')
    @php
        $bookingStatusClasses = match ($booking->status) {
            'confirmed', 'assigned', 'checked_in', 'inspection', 'in_progress', 'ready_for_pickup' => 'bg-secondary-container text-on-secondary-container',
            'done' => 'bg-[#e8f5e9] text-[#2e7d32]',
            'rejected', 'cancelled' => 'bg-error-container text-on-error-container',
            default => 'bg-surface-variant text-on-surface-variant',
        };
        $timeline = collect([
            ['label' => \App\Support\UiLabel::bookingStatus('confirmed'), 'detail' => $booking->reviewed_at?->format('Y-m-d H:i')],
            ['label' => \App\Support\UiLabel::bookingStatus('assigned'), 'detail' => $booking->assignedMekanik?->name],
            ['label' => \App\Support\UiLabel::bookingStatus('checked_in'), 'detail' => $booking->check_in_at?->format('Y-m-d H:i')],
            ['label' => \App\Support\UiLabel::bookingStatus('inspection'), 'detail' => $booking->inspection_at?->format('Y-m-d H:i')],
            ['label' => \App\Support\UiLabel::bookingStatus('in_progress'), 'detail' => $booking->started_at?->format('Y-m-d H:i')],
            ['label' => \App\Support\UiLabel::bookingStatus('ready_for_pickup'), 'detail' => $booking->ready_at?->format('Y-m-d H:i')],
            ['label' => \App\Support\UiLabel::bookingStatus('done'), 'detail' => $booking->completed_at?->format('Y-m-d H:i')],
        ])->filter(fn (array $item) => filled($item['detail']));
    @endphp

    <header class="bg-surface border-b border-outline-variant sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-gutter-mobile md:px-gutter-desktop h-16 flex items-center justify-between">
            <a href="{{ route('customer.bookings.index') }}" class="flex items-center gap-2 text-on-surface-variant hover:text-primary transition-colors group">
                <span class="material-symbols-outlined group-hover:-translate-x-1 transition-transform">arrow_back</span>
                <span class="font-label-md text-label-md hidden sm:block">KEMBALI</span>
            </a>
            <h1 class="font-headline-sm text-headline-sm text-on-surface absolute left-1/2 -translate-x-1/2">Detail Booking</h1>
            <div class="w-10"></div>
        </div>
    </header>

    <main class="flex-grow max-w-5xl mx-auto w-full px-gutter-mobile md:px-gutter-desktop py-8 flex flex-col gap-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <p class="font-label-md text-label-md text-on-surface-variant mb-1">ID BOOKING</p>
                <div class="flex items-center gap-3">
                    <h2 class="font-headline-lg-mobile md:font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface">{{ $booking->booking_code ?? 'Booking #' . $booking->id }}</h2>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full {{ $bookingStatusClasses }} font-label-md text-label-md">
                        <span class="material-symbols-outlined text-[16px] fill">check_circle</span>
                        {{ \App\Support\UiLabel::bookingStatus($booking->status) }}
                    </span>
                </div>
            </div>
            <div class="flex gap-3">
                @if (in_array($booking->status, ['requested', 'confirmed'], true))
                    <button class="px-6 py-2.5 rounded-lg border border-error text-error font-label-md text-label-md hover:bg-error-container hover:text-on-error-container transition-colors" onclick="toggleModal('cancelModal')" type="button">
                        BATALKAN BOOKING
                    </button>
                @endif
                @if ($booking->service_id)
                    <a href="{{ route('customer.services.show', $booking->service_id) }}" class="px-6 py-2.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md transition-colors shadow-sm flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                        DETAIL SERVIS
                    </a>
                @endif
            </div>
        </div>
        <p class="font-body-sm text-body-sm text-on-surface-variant -mt-2">Dibuat pada {{ $booking->created_at?->format('d M Y, H:i') ?? '-' }}</p>
        <p class="font-body-sm text-body-sm text-on-surface-variant -mt-1">{{ $booking->preferred_date?->format('Y-m-d') ?? '-' }} • {{ $booking->preferred_time }}</p>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-6 mt-4">
            <div class="md:col-span-5 bg-surface border border-outline-variant rounded-xl p-6 shadow-sm flex flex-col gap-5">
                <div class="flex items-center gap-3 border-b border-outline-variant pb-4">
                    <div class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center">
                        <span class="material-symbols-outlined">event</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Jadwal Kedatangan</h3>
                </div>
                <div class="flex flex-col gap-4">
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-1">TANGGAL</p>
                        <p class="font-body-lg text-body-lg text-on-surface font-semibold">{{ $booking->preferred_date?->translatedFormat('l, d F Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-1">ESTIMASI WAKTU</p>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-on-surface-variant">schedule</span>
                            <p class="font-body-lg text-body-lg text-on-surface">{{ $booking->preferred_time ?: '-' }} WIB</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="md:col-span-7 bg-surface border border-outline-variant rounded-xl p-6 shadow-sm flex flex-col gap-5">
                <div class="flex items-center gap-3 border-b border-outline-variant pb-4">
                    <div class="w-10 h-10 rounded-full bg-tertiary-container text-on-tertiary-container flex items-center justify-center">
                        <span class="material-symbols-outlined">directions_car</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Informasi Kendaraan</h3>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-1">MEREK & MODEL</p>
                        <p class="font-body-lg text-body-lg text-on-surface font-semibold">{{ $booking->kendaraan->merk }} {{ $booking->kendaraan->model }}</p>
                    </div>
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-1">NOMOR POLISI</p>
                        <div class="inline-block bg-surface-container-high px-3 py-1 rounded font-body-md text-body-md text-on-surface tracking-widest border border-outline-variant border-dashed">
                            {{ $booking->kendaraan->plat_nomor }}
                        </div>
                    </div>
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-1">TAHUN KENDARAAN</p>
                        <p class="font-body-md text-body-md text-on-surface">{{ $booking->kendaraan->tahun }}</p>
                    </div>
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-1">MEKANIK</p>
                        <p class="font-body-md text-body-md text-on-surface">{{ $booking->assignedMekanik?->name ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <div class="md:col-span-12 bg-surface border border-outline-variant rounded-xl p-6 shadow-sm flex flex-col gap-5">
                <div class="flex items-center gap-3 border-b border-outline-variant pb-4">
                    <div class="w-10 h-10 rounded-full bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center">
                        <span class="material-symbols-outlined">build</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Detail Layanan & Keluhan</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <p class="font-label-md text-label-md text-on-surface-variant mb-3">RINGKASAN BOOKING</p>
                        <ul class="space-y-3">
                            <li class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-primary mt-0.5">check</span>
                                <div>
                                    <p class="font-body-md text-body-md text-on-surface font-semibold">{{ \App\Support\UiLabel::bookingStatus($booking->status) }}</p>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $booking->review_note ?: 'Booking sedang diproses sesuai status terbaru.' }}</p>
                                </div>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="material-symbols-outlined text-primary mt-0.5">check</span>
                                <div>
                                    <p class="font-body-md text-body-md text-on-surface font-semibold">Jadwal {{ $booking->preferred_time ?: '-' }} WIB</p>
                                    <p class="font-body-sm text-body-sm text-on-surface-variant">{{ $booking->preferred_date?->format('d M Y') ?? '-' }}</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div class="bg-surface-container-lowest p-4 rounded-lg border border-surface-variant">
                        <p class="font-label-md text-label-md text-on-surface-variant mb-2">CATATAN / KELUHAN TAMBAHAN DARI PELANGGAN</p>
                        <p class="font-body-md text-body-md text-on-surface italic">"{{ $booking->complaint }}"</p>
                    </div>
                </div>
            </div>

            <div class="md:col-span-12 bg-surface border border-outline-variant rounded-xl p-6 shadow-sm flex flex-col gap-5">
                <div class="flex items-center gap-3 border-b border-outline-variant pb-4">
                    <div class="w-10 h-10 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center">
                        <span class="material-symbols-outlined">timeline</span>
                    </div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface">Linimasa Booking</h3>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    @foreach ($timeline as $item)
                        <article class="rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-4">
                            <p class="font-body-md font-semibold text-on-surface">{{ $item['label'] }}</p>
                            <p class="text-body-sm text-on-surface-variant mt-1">{{ $item['detail'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </main>

    @if (in_array($booking->status, ['requested', 'confirmed'], true))
        <div class="fixed inset-0 z-50 hidden opacity-0 transition-opacity duration-300" id="cancelModal">
            <div class="absolute inset-0 bg-on-background/40 backdrop-blur-sm" onclick="toggleModal('cancelModal')"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md bg-surface rounded-xl shadow-xl border border-outline-variant flex flex-col overflow-hidden scale-95 transition-transform duration-300" id="cancelModalContent">
                <div class="p-6 flex flex-col gap-4 items-center text-center">
                    <div class="w-16 h-16 rounded-full bg-error-container text-on-error-container flex items-center justify-center mb-2">
                        <span class="material-symbols-outlined text-[32px] fill">warning</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md text-on-surface">Batalkan Booking?</h3>
                    <p class="font-body-md text-body-md text-on-surface-variant">
                        Apakah Anda yakin ingin membatalkan booking untuk <strong>{{ $booking->preferred_date?->format('d M Y') ?? '-' }}</strong>?
                    </p>
                </div>
                <div class="bg-surface-container-low p-4 flex gap-3 justify-end border-t border-outline-variant">
                    <button class="px-5 py-2 rounded-lg text-on-surface font-label-md text-label-md hover:bg-surface-variant transition-colors" onclick="toggleModal('cancelModal')" type="button">
                        TUTUP
                    </button>
                    <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                        @csrf
                        <button class="px-5 py-2 rounded-lg bg-error text-on-error font-label-md text-label-md hover:bg-on-error-container transition-colors shadow-sm" type="submit">
                            YA, BATALKAN
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('page_scripts')
    <script>
        function toggleModal(modalID) {
            const modal = document.getElementById(modalID);
            const content = document.getElementById(modalID + 'Content');
            if (!modal || !content) return;

            if (modal.classList.contains('hidden')) {
                modal.classList.remove('hidden');
                void modal.offsetWidth;
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
                return;
            }

            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }
    </script>
@endsection
