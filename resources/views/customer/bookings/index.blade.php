@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Customer</p>
                <h1 class="mt-2 text-2xl font-semibold text-stone-900">Booking Service</h1>
            </div>
            <a href="{{ route('customer.bookings.create') }}" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-stone-950">Buat Booking</a>
        </div>

        <div class="space-y-3">
            @forelse ($bookings as $booking)
                @php
                    $timeline = collect([
                        ['label' => 'Done', 'at' => $booking->completed_at],
                        ['label' => 'Ready For Pickup', 'at' => $booking->ready_at],
                        ['label' => 'In Progress', 'at' => $booking->started_at],
                        ['label' => 'Inspection', 'at' => $booking->inspection_at],
                        ['label' => 'Checked In', 'at' => $booking->check_in_at],
                    ]);
                    $latestTimeline = $timeline->first(fn (array $item) => $item['at']);
                @endphp
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="font-medium text-stone-900">{{ $booking->booking_code ?? 'Booking #' . $booking->id }}</p>
                            <p class="text-sm text-stone-600">{{ $booking->kendaraan->plat_nomor }} • {{ str($booking->status)->replace('_', ' ')->title() }}</p>
                            <p class="text-sm text-stone-600">{{ $booking->preferred_date?->format('Y-m-d') }} {{ $booking->preferred_time }}</p>
                            <p class="text-sm text-stone-600">
                                Timeline:
                                {{ $latestTimeline['label'] ?? 'Requested' }}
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
                <p class="text-sm text-stone-600">Belum ada booking.</p>
            @endforelse
        </div>
    </section>
@endsection
