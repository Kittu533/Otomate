@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Customer</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Dashboard Customer</h1>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Total Service</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $serviceCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Booking Aktif</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $activeBookingCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Reminder Service</p>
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
                <p class="text-sm text-stone-600">Belum ada reminder service.</p>
            @endforelse
        </div>

        <div class="mt-6">
            <p class="text-sm font-semibold text-stone-900">Rekomendasi Service</p>

            <div class="mt-3 space-y-3">
                @forelse ($recommendations as $recommendation)
                    <article class="rounded-md border border-stone-200 px-4 py-3">
                        <p class="font-medium text-stone-900">{{ $recommendation['plat_nomor'] }}</p>
                        <p class="text-sm text-stone-600">{{ $recommendation['message'] }}</p>
                    </article>
                @empty
                    <p class="text-sm text-stone-600">Belum ada rekomendasi service tambahan.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
