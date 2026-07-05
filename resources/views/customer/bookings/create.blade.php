@extends('layouts.app')

@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-8 sm:px-6')

@section('content')
    @include('customer.partials.header')

    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Pelanggan</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">Buat Booking Servis</h1>
            <p class="mt-1 text-sm text-stone-600">Booking baru masuk dengan status permintaan masuk dan bisa dipantau dari halaman detail booking.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('customer.bookings.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="kendaraan_id" class="mb-1 block text-sm font-medium text-stone-700">Kendaraan</label>
                <select id="kendaraan_id" name="kendaraan_id" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                    @foreach ($kendaraans as $kendaraan)
                        <option value="{{ $kendaraan->id }}" @selected(old('kendaraan_id') == $kendaraan->id)>{{ $kendaraan->plat_nomor }} - {{ $kendaraan->merk }} {{ $kendaraan->model }}</option>
                    @endforeach
                </select>
                @error('kendaraan_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="preferred_date" class="mb-1 block text-sm font-medium text-stone-700">Tanggal</label>
                    <input id="preferred_date" name="preferred_date" type="date" value="{{ old('preferred_date') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                    @error('preferred_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="preferred_time" class="mb-1 block text-sm font-medium text-stone-700">Jam</label>
                    <input id="preferred_time" name="preferred_time" type="time" value="{{ old('preferred_time') }}" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                    @error('preferred_time')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="complaint" class="mb-1 block text-sm font-medium text-stone-700">Keluhan</label>
                <textarea id="complaint" name="complaint" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm">{{ old('complaint') }}</textarea>
                @error('complaint')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center rounded-md bg-amber-500 px-4 py-2.5 text-sm font-semibold text-stone-950">
                Kirim Booking
            </button>
        </form>
    </section>
@endsection
