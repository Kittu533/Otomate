@extends('layouts.mekanik')

@section('title', 'Dashboard Mekanik')

@php
    $statusBadgeClasses = $statusBadgeClasses ?? function (?string $status): string {
        return match ($status) {
            'queued' => 'bg-[#dde1ff] text-[#173bab]',
            'checked_in', 'inspection', 'in_progress' => 'bg-[#fff8e1] text-[#f57f17]',
            'ready_for_pickup', 'done' => 'bg-[#c9e6ff]/40 text-[#004c6e]',
            default => 'bg-[#eceef0] text-[#475569]',
        };
    };
@endphp

@section('content')
    @php
        $today = now()->locale('id')->translatedFormat('l, d F Y');
    @endphp

    <section class="space-y-8">
        <div class="mt-4 flex flex-col justify-between gap-4 md:mt-0 md:flex-row md:items-end">
            <div>
                <h1 class="text-[24px] font-bold text-[#191c1e] md:text-[32px]">Halo, {{ auth()->user()->name }}</h1>
                <p class="mt-1 text-sm text-[#444653]">{{ $today }}</p>
            </div>
            <div class="hidden items-center space-x-4 rounded-full border border-[#c4c5d5] bg-white p-2 shadow-sm md:flex">
                <button class="rounded-full p-2 transition-colors hover:bg-[#eceef0]">
                    <span class="material-symbols-outlined text-[#444653]">search</span>
                </button>
                <button class="rounded-full p-2 transition-colors hover:bg-[#eceef0]">
                    <span class="material-symbols-outlined text-[#444653]">notifications</span>
                </button>
                <div class="ml-2 flex h-10 w-10 items-center justify-center rounded-full bg-[#d0e1fb] text-sm font-semibold text-[#38485d]">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            <a href="{{ route('mekanik.jobs.index') }}" class="flex items-center justify-between rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm transition-shadow hover:shadow-md">
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-[#444653]">Job Baru</p>
                    <h2 class="text-[32px] font-bold text-[#00288e]">{{ $newJobCount }}</h2>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#dde1ff]">
                    <span class="material-symbols-outlined text-[#173bab]">new_releases</span>
                </div>
            </a>

            <a href="{{ route('mekanik.jobs.index') }}" class="flex items-center justify-between rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm transition-shadow hover:shadow-md">
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-[#444653]">Sedang Dikerjakan</p>
                    <h2 class="text-[32px] font-bold text-[#505f76]">{{ $inProgressCount }}</h2>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#d3e4fe]">
                    <span class="material-symbols-outlined text-[#38485d]">build_circle</span>
                </div>
            </a>

            <a href="{{ route('mekanik.jobs.index') }}" class="flex items-center justify-between rounded-xl border border-[#c4c5d5] bg-white p-6 shadow-sm transition-shadow hover:shadow-md">
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wider text-[#444653]">Menunggu Finalisasi</p>
                    <h2 class="text-[32px] font-bold text-[#003853]">{{ $readyForPickupCount }}</h2>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#c9e6ff]">
                    <span class="material-symbols-outlined text-[#004c6e]">check_circle</span>
                </div>
            </a>
        </div>

        <section class="overflow-hidden rounded-xl border border-[#c4c5d5] bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-[#c4c5d5] bg-[#f2f4f6] px-6 py-4">
                <h2 class="text-[18px] font-semibold text-[#191c1e]">Servis Aktif Hari Ini</h2>
                <a href="{{ route('mekanik.jobs.index') }}" class="inline-flex items-center text-xs font-semibold text-[#00288e] hover:underline">
                    Lihat Semua
                    <span class="material-symbols-outlined ml-1 text-sm">arrow_forward</span>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-left">
                    <thead>
                        <tr class="border-b border-[#c4c5d5] bg-[#e0e3e5]">
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Kendaraan</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Customer</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Keluhan</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Jam Masuk</th>
                            <th class="px-4 py-3 text-xs font-semibold text-[#444653]">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-[#444653]">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        @forelse ($services as $service)
                            <tr class="border-b border-[#c4c5d5] transition-colors hover:bg-[#eceef0]">
                                <td class="px-4 py-4">
                                    <div class="font-bold text-[#191c1e]">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</div>
                                    <div class="text-xs text-[#444653]">{{ $service->kendaraan->plat_nomor }}</div>
                                </td>
                                <td class="px-4 py-4 text-[#191c1e]">{{ $service->kendaraan->customer->name }}</td>
                                <td class="px-4 py-4 text-[#191c1e]">{{ \Illuminate\Support\Str::limit($service->keluhan, 42) }}</td>
                                <td class="px-4 py-4 text-[#444653]">{{ $service->tanggal?->format('H:i') ?? '-' }}</td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-bold {{ $statusBadgeClasses($service->operational_status) }}">
                                        <span class="mr-1 h-2 w-2 rounded-full bg-current"></span>
                                        {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <a href="{{ route('mekanik.services.show', $service) }}" class="inline-flex items-center justify-center rounded-full p-2 text-[#00288e] transition-colors hover:bg-[#dde1ff]">
                                        <span class="material-symbols-outlined">edit</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-[#444653]">Belum ada job hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection
