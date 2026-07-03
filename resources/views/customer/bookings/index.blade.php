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
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <div class="flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="font-medium text-stone-900">{{ $booking->kendaraan->plat_nomor }}</p>
                            <p class="text-sm text-stone-600">{{ $booking->preferred_date?->format('Y-m-d') }} {{ $booking->preferred_time }} • {{ $booking->status }}</p>
                            <p class="text-sm text-stone-600">{{ $booking->complaint }}</p>
                        </div>

                        @if (in_array($booking->status, ['requested', 'confirmed'], true))
                            <form method="POST" action="{{ route('customer.bookings.cancel', $booking) }}">
                                @csrf
                                <button type="submit" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700">
                                    Batalkan
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="text-sm text-stone-600">Belum ada booking.</p>
            @endforelse
        </div>
    </section>
@endsection
