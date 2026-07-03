@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Mekanik</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Dashboard Mekanik</h1>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Job Baru</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $newJobCount }}</p>
            </article>
            <article class="rounded-md border border-stone-200 px-4 py-4">
                <p class="text-sm text-stone-600">Job Aktif Hari Ini</p>
                <p class="mt-2 text-3xl font-semibold text-stone-900">{{ $activeJobCount }}</p>
            </article>
        </div>

        <div class="mt-6 space-y-3">
            @forelse ($services as $service)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $service->kendaraan->customer->name }}</p>
                    <p class="text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }} • {{ $service->keluhan }}</p>
                    <p class="text-sm text-stone-600">Status: {{ str($service->operational_status)->replace('_', ' ')->title() }} ({{ $service->operational_status }})</p>
                </article>
            @empty
                <p class="text-sm text-stone-600">Belum ada job hari ini.</p>
            @endforelse
        </div>
    </section>
@endsection
