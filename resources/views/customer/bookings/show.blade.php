@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('customer.partials.header')

    @php
        $timeline = collect([
            ['label' => \App\Support\UiLabel::bookingStatus('requested'), 'detail' => $booking->created_at?->format('Y-m-d H:i') ?? '-'],
            $booking->reviewed_at
                ? ['label' => \App\Support\UiLabel::bookingStatus($booking->status === 'rejected' ? 'rejected' : 'confirmed'), 'detail' => $booking->reviewed_at->format('Y-m-d H:i')]
                : null,
            $booking->assignedMekanik && ($booking->service_id || $booking->assigned_mekanik_id)
                ? ['label' => \App\Support\UiLabel::bookingStatus('assigned'), 'detail' => $booking->assignedMekanik->name]
                : null,
            $booking->check_in_at
                ? ['label' => \App\Support\UiLabel::bookingStatus('checked_in'), 'detail' => $booking->check_in_at->format('Y-m-d H:i')]
                : null,
            $booking->inspection_at
                ? ['label' => \App\Support\UiLabel::bookingStatus('inspection'), 'detail' => $booking->inspection_at->format('Y-m-d H:i')]
                : null,
            $booking->started_at
                ? ['label' => \App\Support\UiLabel::bookingStatus('in_progress'), 'detail' => $booking->started_at->format('Y-m-d H:i')]
                : null,
            $booking->ready_at
                ? ['label' => \App\Support\UiLabel::bookingStatus('ready_for_pickup'), 'detail' => $booking->ready_at->format('Y-m-d H:i')]
                : null,
            $booking->completed_at
                ? ['label' => \App\Support\UiLabel::bookingStatus('done'), 'detail' => $booking->completed_at->format('Y-m-d H:i')]
                : null,
        ])->filter();
    @endphp

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pelanggan</p>
                <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $booking->booking_code ?? 'Booking #' . $booking->id }}</h1>
                <p class="mt-1 text-sm text-stone-600">{{ $booking->kendaraan->plat_nomor }} • {{ \App\Support\UiLabel::bookingStatus($booking->status) }}</p>
            </div>
            <a href="{{ route('customer.bookings.index') }}" class="rounded-md border border-stone-300 px-4 py-2 text-sm font-semibold text-stone-700">Kembali</a>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <article class="rounded-md border border-stone-200 px-4 py-3">
                <p class="text-sm text-stone-600">Tanggal Booking</p>
                <p class="mt-1 font-medium text-stone-900">{{ $booking->preferred_date?->format('Y-m-d') ?? '-' }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-3">
                <p class="text-sm text-stone-600">Jam Booking</p>
                <p class="mt-1 font-medium text-stone-900">{{ $booking->preferred_time ?? '-' }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-3">
                <p class="text-sm text-stone-600">Catatan Admin</p>
                <p class="mt-1 font-medium text-stone-900">{{ $booking->review_note ?: '-' }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-3">
                <p class="text-sm text-stone-600">Mekanik</p>
                <p class="mt-1 font-medium text-stone-900">{{ $booking->assignedMekanik?->name ?? '-' }}</p>
            </article>
        </div>

        <div class="mt-6 rounded-md border border-stone-200 px-4 py-3">
            <p class="text-sm font-semibold text-stone-900">Keluhan</p>
            <p class="mt-1 text-sm text-stone-600">{{ $booking->complaint }}</p>
        </div>

        <div class="mt-6 rounded-md border border-stone-200 px-4 py-3">
            <p class="text-sm font-semibold text-stone-900">Linimasa</p>
            <div class="mt-3 space-y-2">
                @foreach ($timeline as $item)
                    <p class="text-sm text-stone-600">{{ $item['label'] }} • {{ $item['detail'] }}</p>
                @endforeach
            </div>
        </div>

        @if (in_array($booking->status, ['requested', 'confirmed'], true))
            <div class="mt-6">
                <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-stone-300 px-4 py-2 text-sm font-semibold text-stone-700">
                        Batalkan Booking
                    </button>
                </form>
            </div>
        @endif
    </section>
@endsection
