@extends('layouts.mekanik')

@section('title', 'Detail Customer')

@php
    $initials = collect(preg_split('/\s+/', trim($customer->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

@section('content')
    <section class="space-y-6">
        <header class="rounded-xl border border-[#c4c5d5] bg-white px-6 py-6 shadow-sm">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-2 text-[#444653]">
                        <span class="material-symbols-outlined text-sm">arrow_back</span>
                        <a href="{{ route('mekanik.customers.create') }}" class="text-xs hover:text-[#00288e]">Kembali ke Input Customer</a>
                    </div>
                    <h1 class="text-[24px] font-bold leading-tight text-[#191c1e] md:text-[32px]">Detail Customer</h1>
                </div>
                <div class="flex gap-3">
                    <a
                        href="{{ route('mekanik.customers.create') }}"
                        class="inline-flex items-center rounded-lg border border-[#c4c5d5] bg-[#eceef0] px-4 py-2 text-xs font-semibold text-[#191c1e] transition-colors hover:bg-[#e6e8ea]"
                    >
                        Tambah Kendaraan
                    </a>
                </div>
            </div>
        </header>

        <section class="flex flex-col gap-6 rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm md:flex-row md:items-start">
            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-[#d0e1fb] text-2xl font-semibold text-[#38485d]">
                {{ $initials ?: 'C' }}
            </div>
            <div class="flex-1 space-y-4">
                <div>
                    <h2 class="text-[18px] font-semibold text-[#191c1e]">{{ $customer->name }}</h2>
                    <p class="mt-1 flex items-center gap-2 text-sm text-[#444653]">
                        <span class="material-symbols-outlined text-[18px]">badge</span>
                        Customer ID: CUST-{{ str_pad((string) $customer->id, 4, '0', STR_PAD_LEFT) }}
                    </p>
                </div>
                <div class="grid gap-4 border-t border-[#c4c5d5] pt-4 md:grid-cols-2">
                    <div>
                        <p class="mb-1 text-xs font-semibold text-[#444653]">Nomor Handphone</p>
                        <p class="flex items-center gap-2 text-sm text-[#191c1e]">
                            <span class="material-symbols-outlined text-[18px] text-[#00288e]">phone_iphone</span>
                            {{ $customer->phone }}
                        </p>
                    </div>
                    <div>
                        <p class="mb-1 text-xs font-semibold text-[#444653]">Alamat Lengkap</p>
                        <p class="flex items-start gap-2 text-sm text-[#191c1e]">
                            <span class="material-symbols-outlined mt-0.5 text-[18px] text-[#00288e]">location_on</span>
                            {{ $customer->address ?: '-' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-4 pt-2">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="flex items-center gap-2 text-[18px] font-semibold text-[#191c1e]">
                    <span class="material-symbols-outlined text-[#00288e]">garage</span>
                    Daftar Kendaraan
                </h3>
                <a
                    href="{{ route('mekanik.services.create') }}"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#00288e] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1e40af] sm:w-auto"
                >
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Buat Servis Baru
                </a>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                @forelse ($customer->kendaraans as $kendaraan)
                    <article class="group relative overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm transition-shadow hover:shadow-md">
                        <div class="relative h-24 bg-[#eceef0]">
                            <div class="absolute right-4 top-4 rounded border border-[#c4c5d5] bg-white px-2 py-1 text-xs font-semibold text-[#191c1e] shadow-sm">
                                {{ $kendaraan->tahun ?: '-' }}
                            </div>
                        </div>
                        <div class="space-y-4 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h4 class="text-[18px] font-semibold text-[#191c1e]">{{ $kendaraan->merk }} {{ $kendaraan->model }}</h4>
                                    <div class="mt-2 inline-block rounded border border-[#c4c5d5] bg-[#d0e1fb] px-2 py-1 font-mono text-xs font-semibold text-[#38485d]">
                                        {{ $kendaraan->plat_nomor }}
                                    </div>
                                </div>
                                <span class="material-symbols-outlined text-[#444653]">directions_car</span>
                            </div>

                            <div class="grid gap-3 border-t border-[#c4c5d5] pt-4 sm:grid-cols-2">
                                <div>
                                    <p class="text-xs font-semibold text-[#444653]">Jenis</p>
                                    <p class="mt-1 text-sm text-[#191c1e]">{{ ucfirst($kendaraan->jenis) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-[#444653]">Odometer</p>
                                    <p class="mt-1 text-sm text-[#191c1e]">{{ number_format((int) ($kendaraan->odometer_terakhir ?? 0)) }} km</p>
                                </div>
                            </div>

                            <div class="flex gap-3 pt-1">
                                <a
                                    href="{{ route('mekanik.services.create') }}"
                                    class="flex-1 rounded-lg border border-[#c4c5d5] bg-[#eceef0] px-3 py-2 text-center text-xs font-semibold text-[#191c1e] transition-colors hover:bg-[#e6e8ea]"
                                >
                                    Buat Servis Baru
                                </a>
                                <a
                                    href="{{ route('mekanik.customers.create') }}"
                                    class="flex-1 rounded-lg border border-[#00288e] bg-transparent px-3 py-2 text-center text-xs font-semibold text-[#00288e] transition-colors hover:bg-[#dde1ff]"
                                >
                                    Tambah Kendaraan
                                </a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-[#c4c5d5] bg-white px-5 py-10 text-sm text-[#444653] lg:col-span-2">
                        Belum ada kendaraan tersimpan.
                    </div>
                @endforelse
            </div>
        </section>
    </section>
@endsection
