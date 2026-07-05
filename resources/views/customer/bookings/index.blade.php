@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('customer.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pelanggan</p>
                <h1 class="mt-2 text-2xl font-semibold text-stone-900">Booking Servis</h1>
            </div>
            <a href="{{ route('customer.bookings.create') }}" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-stone-950">Buat Booking</a>
        </div>

        <div class="space-y-3">
            @forelse ($bookings as $booking)
                @php
                    $timeline = collect([
                        ['label' => \App\Support\UiLabel::bookingStatus('done'), 'at' => $booking->completed_at],
                        ['label' => \App\Support\UiLabel::bookingStatus('ready_for_pickup'), 'at' => $booking->ready_at],
                        ['label' => \App\Support\UiLabel::bookingStatus('in_progress'), 'at' => $booking->started_at],
                        ['label' => \App\Support\UiLabel::bookingStatus('inspection'), 'at' => $booking->inspection_at],
                        ['label' => \App\Support\UiLabel::bookingStatus('checked_in'), 'at' => $booking->check_in_at],
                    ]);
                    $latestTimeline = $timeline->first(fn (array $item) => $item['at']);
                @endphp
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="font-medium text-stone-900">{{ $booking->booking_code ?? 'Booking #' . $booking->id }}</p>
                            <p class="text-sm text-stone-600">{{ $booking->kendaraan->plat_nomor }} • {{ \App\Support\UiLabel::bookingStatus($booking->status) }}</p>
                            <p class="text-sm text-stone-600">{{ $booking->preferred_date?->format('Y-m-d') }} {{ $booking->preferred_time }}</p>
                            <p class="text-sm text-stone-600">
                                Linimasa:
                                {{ $latestTimeline['label'] ?? \App\Support\UiLabel::bookingStatus('requested') }}
                                •
                                {{ ($latestTimeline['at'] ?? $booking->created_at)?->format('Y-m-d H:i') ?? '-' }}
                            </p>
                            <p class="text-sm text-stone-600">{{ $booking->complaint }}</p>
                            @if ($booking->assignedMekanik)
                                <p class="text-sm text-stone-600">Mekanik: {{ $booking->assignedMekanik->name }}</p>
                            @endif
                        </div>

                        <div class="flex flex-col items-end gap-2">
                            <a href="{{ route('customer.bookings.show', $booking) }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700">
                                Lihat Detail
                            </a>

                            @if (in_array($booking->status, ['requested', 'confirmed'], true))
                                <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700">
                                        Batalkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-md border border-dashed border-stone-300 px-4 py-6 text-sm text-stone-600">
                    Belum ada booking. Buat booking baru untuk mulai antrian servis.
                </div>
            @endforelse
        </div>
    </section>
@endsection
