@extends('layouts.app')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Invoice</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $service->kendaraan->customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }}</p>
        </div>

        <div class="space-y-3">
            @foreach ($service->serviceDetails as $detail)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $detail->product->name }}</p>
                    <p class="text-sm text-stone-600">Qty {{ $detail->qty }} • {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-6 text-sm text-stone-700">
            <p>Metode: {{ $payment->metode }}</p>
            <p>Total: {{ number_format((float) $payment->jumlah, 0, ',', '.') }}</p>
        </div>
    </section>
@endsection
