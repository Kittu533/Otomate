@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('mekanik.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Mekanik</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Beranda Mekanik</h1>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Job Baru</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $newJobCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Sedang Dikerjakan</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $inProgressCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Menunggu Finalisasi</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $readyForPickupCount }}</p>
            </article>
        </div>

        <div class="mt-6 space-y-3">
            @forelse ($services as $service)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-medium text-stone-900">{{ $service->kendaraan->customer->name }}</p>
                            <p class="text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }} • {{ $service->keluhan }}</p>
                            <p class="text-sm text-stone-600">Status: {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}</p>
                        </div>
                        <a href="{{ route('mekanik.services.show', $service) }}" class="inline-flex items-center justify-center rounded-md border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700">
                            Buka Job
                        </a>
                    </div>
                </article>
            @empty
                <p class="text-sm text-stone-600">Belum ada job hari ini.</p>
            @endforelse
        </div>

        <div class="mt-6">
            <a href="{{ route('mekanik.jobs.index') }}" class="inline-flex items-center rounded-md border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700">
                Lihat Semua Antrian
            </a>
        </div>
    </section>
@endsection
