@extends('layouts.app')

@section('main_class', 'mx-auto flex min-h-screen w-full max-w-3xl items-center justify-center px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Mekanik</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Input Customer & Kendaraan</h1>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('mekanik.customers.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf

            <div>
                <label for="customer_name" class="mb-1 block text-sm font-medium text-stone-700">Nama Customer</label>
                <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('customer_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="customer_phone" class="mb-1 block text-sm font-medium text-stone-700">Telepon</label>
                <input id="customer_phone" name="customer_phone" type="text" value="{{ old('customer_phone') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('customer_phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="md:col-span-2">
                <label for="customer_address" class="mb-1 block text-sm font-medium text-stone-700">Alamat</label>
                <textarea id="customer_address" name="customer_address" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">{{ old('customer_address') }}</textarea>
                @error('customer_address')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="jenis" class="mb-1 block text-sm font-medium text-stone-700">Jenis Kendaraan</label>
                <select id="jenis" name="jenis" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                    <option value="motor" @selected(old('jenis') === 'motor')>Motor</option>
                    <option value="mobil" @selected(old('jenis') === 'mobil')>Mobil</option>
                </select>
                @error('jenis')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="merk" class="mb-1 block text-sm font-medium text-stone-700">Merk</label>
                <input id="merk" name="merk" type="text" value="{{ old('merk') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('merk')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="model" class="mb-1 block text-sm font-medium text-stone-700">Model</label>
                <input id="model" name="model" type="text" value="{{ old('model') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('model')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="plat_nomor" class="mb-1 block text-sm font-medium text-stone-700">Plat Nomor</label>
                <input id="plat_nomor" name="plat_nomor" type="text" value="{{ old('plat_nomor') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('plat_nomor')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="tahun" class="mb-1 block text-sm font-medium text-stone-700">Tahun</label>
                <input id="tahun" name="tahun" type="number" value="{{ old('tahun') }}" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('tahun')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="odometer_terakhir" class="mb-1 block text-sm font-medium text-stone-700">Odometer Terakhir</label>
                <input id="odometer_terakhir" name="odometer_terakhir" type="number" value="{{ old('odometer_terakhir') }}" class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                @error('odometer_terakhir')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center rounded-md bg-amber-500 px-4 py-2.5 text-sm font-semibold text-stone-950 transition hover:bg-amber-400 md:col-span-2">
                Simpan
            </button>
        </form>
    </section>
@endsection
