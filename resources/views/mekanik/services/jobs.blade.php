@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('mekanik.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Mekanik</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Job Hari Ini</h1>
            <p class="mt-1 text-sm text-stone-600">Urutan kerja mengikuti status operasional unit yang masih aktif.</p>
        </div>

        <div class="space-y-3">
            @forelse ($services as $service)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-medium text-stone-900">{{ $service->kendaraan->customer->name }}</p>
                            <p class="text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }} • {{ $service->keluhan }}</p>
                            <p class="text-sm text-stone-600">Status: {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}</p>
                        </div>
                        <a href="{{ route('mekanik.services.show', $service) }}" class="inline-flex items-center justify-center rounded-md border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700">
                            Detail Job
                        </a>
                    </div>
                </article>
            @empty
                <p class="text-sm text-stone-600">Belum ada job untuk hari ini.</p>
            @endforelse
        </div>
    </section>
@endsection
