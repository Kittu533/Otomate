@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    @include('customer.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pelanggan</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Riwayat Servis</h1>
        </div>

        <div class="space-y-3">
            @forelse ($services as $service)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-medium text-stone-900">{{ $service->keluhan }}</p>
                            <p class="text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }} • {{ \App\Support\Rupiah::format($service->total_biaya) }}</p>
                            <p class="text-sm text-stone-600">Status: {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('customer.services.show', $service) }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700">
                                Detail Servis
                            </a>
                            @if ($service->payments->isNotEmpty())
                                <a href="{{ route('customer.invoices.show', $service) }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700">
                                    Lihat Tagihan
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-md border border-dashed border-stone-300 px-4 py-6 text-sm text-stone-600">
                    Belum ada histori servis untuk akun ini.
                </div>
            @endforelse
        </div>
    </section>
@endsection
