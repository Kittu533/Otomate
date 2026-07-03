@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-3xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Customer</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Riwayat Service</h1>
        </div>

        <div class="space-y-3">
            @foreach ($services as $service)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $service->keluhan }}</p>
                    <p class="text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }} • {{ number_format((float) $service->total_biaya, 0, ',', '.') }}</p>
                    <p class="text-sm text-stone-600">Status: {{ str($service->operational_status)->replace('_', ' ')->title() }} ({{ $service->operational_status }})</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
