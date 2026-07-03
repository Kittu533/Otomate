@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-4xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Mekanik</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Input Service</h1>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('mekanik.services.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <div class="md:col-span-2">
                <label for="kendaraan_id" class="mb-1 block text-sm font-medium text-stone-700">Kendaraan</label>
                <select id="kendaraan_id" name="kendaraan_id" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                    @foreach ($kendaraans as $kendaraan)
                        <option value="{{ $kendaraan->id }}" @selected(old('kendaraan_id') == $kendaraan->id)>
                            {{ $kendaraan->customer->name }} - {{ $kendaraan->merk }} {{ $kendaraan->model }} ({{ $kendaraan->plat_nomor }})
                        </option>
                    @endforeach
                </select>
                @error('kendaraan_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="md:col-span-2">
                <label for="keluhan" class="mb-1 block text-sm font-medium text-stone-700">Keluhan</label>
                <textarea id="keluhan" name="keluhan" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">{{ old('keluhan') }}</textarea>
                @error('keluhan')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="odometer_saat_service" class="mb-1 block text-sm font-medium text-stone-700">Odometer Saat Service</label>
                <input id="odometer_saat_service" name="odometer_saat_service" type="number" value="{{ old('odometer_saat_service') }}" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('odometer_saat_service')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
            @for ($i = 0; $i < 2; $i++)
                <div class="rounded-md border border-stone-200 p-4">
                    <label for="items_{{ $i }}_product_id" class="mb-1 block text-sm font-medium text-stone-700">Product {{ $i + 1 }}</label>
                    <select id="items_{{ $i }}_product_id" name="items[{{ $i }}][product_id]" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                        <option value="">Pilih product</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected(old("items.$i.product_id") == $product->id)>{{ $product->name }}</option>
                        @endforeach
                    </select>
                    @error("items.$i.product_id")<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror

                    <label for="items_{{ $i }}_qty" class="mb-1 mt-3 block text-sm font-medium text-stone-700">Qty</label>
                    <input id="items_{{ $i }}_qty" name="items[{{ $i }}][qty]" type="number" min="1" value="{{ old("items.$i.qty") }}" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                    @error("items.$i.qty")<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endfor
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center rounded-md bg-amber-500 px-4 py-2.5 text-sm font-semibold text-stone-950 transition hover:bg-amber-400 md:col-span-2">
                Simpan Service
            </button>
        </form>
    </section>
@endsection
