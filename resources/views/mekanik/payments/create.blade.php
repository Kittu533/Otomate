@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-3xl px-4 py-8 sm:px-6')

@section('content')
    @include('mekanik.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pembayaran</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $service->kendaraan->customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">Total servis: {{ \App\Support\Rupiah::format($service->total_biaya) }}</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('mekanik.payments.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="service_id" value="{{ $service->id }}">

            <div>
                <label for="metode" class="mb-1 block text-sm font-medium text-stone-700">Metode</label>
                <select id="metode" name="metode" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                    <option value="cash" @selected(old('metode') === 'cash')>Tunai</option>
                    <option value="transfer" @selected(old('metode') === 'transfer')>Transfer</option>
                    <option value="qris_statis" @selected(old('metode') === 'qris_statis')>QRIS Statis</option>
                    <option value="qris_dinamis" @selected(old('metode') === 'qris_dinamis')>QRIS Dinamis</option>
                    <option value="virtual_account" @selected(old('metode') === 'virtual_account')>Virtual Account</option>
                </select>
                @error('metode')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="provider" class="mb-1 block text-sm font-medium text-stone-700">Penyedia Digital</label>
                <input id="provider" name="provider" type="text" value="{{ old('provider', 'midtrans_mock') }}" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                <p class="mt-1 text-xs text-stone-500">Isi saat memakai QRIS dinamis atau virtual account.</p>
                @error('provider')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="jumlah" class="mb-1 block text-sm font-medium text-stone-700">Jumlah</label>
                <input id="jumlah" name="jumlah" type="number" value="{{ old('jumlah', (int) $service->total_biaya) }}" min="0" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('jumlah')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-stone-700">Status</label>
                <select id="status" name="status" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                    <option value="lunas" @selected(old('status', 'lunas') === 'lunas')>Lunas</option>
                    <option value="pending" @selected(old('status') === 'pending')>Menunggu Pembayaran</option>
                </select>
                <p class="mt-1 text-xs text-stone-500">Pembayaran digital akan tetap dibuat sebagai pending sampai dikonfirmasi sukses.</p>
                @error('status')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center rounded-md bg-amber-500 px-4 py-2.5 text-sm font-semibold text-stone-950 transition hover:bg-amber-400">
                Catat Pembayaran
            </button>
        </form>
    </section>
@endsection
