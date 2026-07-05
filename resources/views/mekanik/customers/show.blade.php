@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-8 sm:px-6')

@section('content')
    @include('mekanik.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pelanggan</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $customer->phone }}</p>
            @if ($customer->address)
                <p class="mt-1 text-sm text-stone-600">{{ $customer->address }}</p>
            @endif
        </div>

        <div class="space-y-3">
            @foreach ($customer->kendaraans as $kendaraan)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $kendaraan->merk }} {{ $kendaraan->model }}</p>
                    <p class="text-sm text-stone-600">{{ strtoupper($kendaraan->jenis) }} • {{ $kendaraan->plat_nomor }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
