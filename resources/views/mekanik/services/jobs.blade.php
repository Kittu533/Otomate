@extends('layouts.mekanik')

@section('title', 'Antrean Job')

@php
    $statusBadgeClasses = $statusBadgeClasses ?? function (?string $status): string {
        return match ($status) {
            'queued' => 'bg-[#dde1ff] text-[#173bab]',
            'checked_in', 'inspection', 'in_progress' => 'bg-[#d0e1fb] text-[#38485d]',
            'ready_for_pickup', 'done' => 'bg-[#e8f5e9] text-[#2e7d32]',
            default => 'bg-[#eceef0] text-[#475569]',
        };
    };

    $queuedCount = $services->where('operational_status', 'queued')->count();
    $processCount = $services->whereIn('operational_status', ['checked_in', 'inspection', 'in_progress'])->count();
    $readyCount = $services->where('operational_status', 'ready_for_pickup')->count();
@endphp

@section('content')
    <section class="space-y-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-[24px] font-bold leading-tight text-[#191c1e] md:text-[32px]">Daftar Antrean Servis</h1>
                <p class="mt-1 text-sm text-[#444653]">
                    Kelola dan pantau kendaraan dalam pengerjaan hari ini.
                    <span class="font-semibold text-[#1e40af]">(Mekanik: {{ auth()->user()->name }})</span>
                </p>
            </div>

            <div class="flex w-full flex-col gap-3 md:w-auto md:flex-row md:items-center">
                <a
                    href="{{ route('mekanik.customers.create') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#00288e] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#1e40af]"
                >
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                    Tambah Customer & Kendaraan Baru
                </a>
                <div class="relative w-full md:w-80">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[#444653]">search</span>
                    <input
                        type="text"
                        placeholder="Cari plat nomor atau pelanggan..."
                        class="w-full rounded-lg border border-[#c4c5d5] bg-white py-2 pl-10 pr-4 text-sm text-[#191c1e] shadow-sm outline-none transition-colors placeholder:text-[#444653] focus:border-[#00288e] focus:ring-1 focus:ring-[#00288e]"
                    >
                </div>
            </div>
        </div>

        <div class="flex gap-2 overflow-x-auto pb-2">
            <span class="whitespace-nowrap rounded-full bg-[#1e40af] px-4 py-2 text-xs font-semibold text-[#a8b8ff] shadow-sm">Semua ({{ $services->count() }})</span>
            <span class="whitespace-nowrap rounded-full border border-[#c4c5d5] bg-[#eceef0] px-4 py-2 text-xs font-semibold text-[#444653]">Baru ({{ $queuedCount }})</span>
            <span class="whitespace-nowrap rounded-full border border-[#c4c5d5] bg-[#eceef0] px-4 py-2 text-xs font-semibold text-[#444653]">Proses ({{ $processCount }})</span>
            <span class="whitespace-nowrap rounded-full border border-[#c4c5d5] bg-[#eceef0] px-4 py-2 text-xs font-semibold text-[#444653]">Siap Diambil ({{ $readyCount }})</span>
        </div>

        <section class="overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm">
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full border-collapse text-left">
                    <thead class="border-b border-[#c4c5d5] bg-[#f2f4f6]">
                        <tr>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Kendaraan</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Pelanggan</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Keluhan</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Tanggal Masuk</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[#444653]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#c4c5d5]">
                        @forelse ($services as $service)
                            <tr class="transition-colors hover:bg-[#f7f9fb]">
                                <td class="px-4 py-4">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-semibold text-[#191c1e]">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</span>
                                        <span class="text-xs text-[#444653]">{{ $service->kendaraan->plat_nomor }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-sm text-[#191c1e]">{{ $service->kendaraan->customer->name }}</td>
                                <td class="px-4 py-4 text-sm text-[#191c1e]">{{ \Illuminate\Support\Str::limit($service->keluhan, 48) }}</td>
                                <td class="px-4 py-4 text-sm text-[#444653]">{{ $service->tanggal?->format('d M Y') ?? '-' }}</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-semibold {{ $statusBadgeClasses($service->operational_status) }}">
                                        {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <a
                                        href="{{ route('mekanik.services.show', $service) }}"
                                        class="inline-flex items-center rounded-lg border border-[#c4c5d5] px-3 py-2 text-xs font-semibold text-[#00288e] transition-colors hover:bg-[#dde1ff]"
                                    >
                                        Detail Job
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-[#444653]">Belum ada job untuk hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-[#c4c5d5] md:hidden">
                @forelse ($services as $service)
                    <a href="{{ route('mekanik.services.show', $service) }}" class="block p-4 transition-colors active:bg-[#f2f4f6]">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-semibold text-[#191c1e]">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</h2>
                                <p class="mt-1 text-xs text-[#444653]">{{ $service->kendaraan->plat_nomor }} • {{ $service->kendaraan->customer->name }}</p>
                            </div>
                            <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-semibold {{ $statusBadgeClasses($service->operational_status) }}">
                                {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                            </span>
                        </div>
                        <p class="mt-3 text-sm text-[#191c1e]">{{ \Illuminate\Support\Str::limit($service->keluhan, 90) }}</p>
                        <p class="mt-3 text-xs text-[#444653]">Tanggal masuk: {{ $service->tanggal?->format('d M Y') ?? '-' }}</p>
                    </a>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-[#444653]">Belum ada job untuk hari ini.</div>
                @endforelse
            </div>
        </section>
    </section>
@endsection
