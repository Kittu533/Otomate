@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    @php
        $timeline = collect([
            ['label' => 'Checked In', 'at' => $booking->check_in_at],
            ['label' => 'Inspection', 'at' => $booking->inspection_at],
            ['label' => 'In Progress', 'at' => $booking->started_at],
            ['label' => 'Ready For Pickup', 'at' => $booking->ready_at],
            ['label' => 'Done', 'at' => $booking->completed_at],
        ])->filter(fn (array $item) => $item['at']);
    @endphp

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Customer</p>
                <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $booking->booking_code ?? 'Booking #' . $booking->id }}</h1>
                <p class="mt-1 text-sm text-stone-600">{{ $booking->kendaraan->plat_nomor }} • {{ str($booking->status)->replace('_', ' ')->title() }}</p>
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
            <p class="text-sm font-semibold text-stone-900">Timeline</p>
            <div class="mt-3 space-y-2">
                <p class="text-sm text-stone-600">Requested • {{ $booking->created_at?->format('Y-m-d H:i') ?? '-' }}</p>
                @foreach ($timeline as $item)
                    <p class="text-sm text-stone-600">{{ $item['label'] }} • {{ $item['at']->format('Y-m-d H:i') }}</p>
                @endforeach
            </div>
        </div>
    </section>
@endsection
