@extends('layouts.customer-prototype')

@section('title', 'Booking Baru')

@section('content')
    @include('customer.partials.prototype-navigation', ['active' => 'bookings'])

    <main class="flex-1 w-full pt-20 md:pt-24 px-gutter-mobile md:px-gutter-desktop pb-24 md:pb-8">
        <div class="max-w-3xl mx-auto">
            <div class="mb-8">
                <a class="inline-flex items-center text-primary font-body-sm text-body-sm hover:underline mb-4" href="{{ route('customer.bookings.index') }}">
                    <span class="material-symbols-outlined text-sm mr-1">arrow_back</span>
                    Kembali
                </a>
                <h1 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg-mobile md:font-headline-lg text-on-background mb-2">Booking Baru</h1>
                <p class="text-body-md font-body-md text-on-surface-variant">Jadwalkan servis kendaraan Anda dengan mudah.</p>
            </div>

            <div class="bg-surface-container-lowest rounded-xl shadow-[0_4px_24px_rgba(0,0,0,0.02)] border border-outline-variant overflow-hidden">
                <form class="p-6 md:p-8 space-y-8" method="POST" action="{{ route('customer.bookings.store') }}">
                    @csrf

                    @if ($errors->any())
                        <div class="rounded-lg border border-error bg-error-container px-4 py-3 text-body-sm text-on-error-container">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <section class="space-y-4">
                        <h2 class="text-headline-sm font-headline-sm text-on-background flex items-center gap-2 border-b border-surface-variant pb-2">
                            <span class="material-symbols-outlined text-primary">directions_car</span>
                            Detail Kendaraan
                        </h2>
                        <div>
                            <label class="block text-body-sm font-body-sm text-on-surface font-semibold mb-2" for="kendaraan_id">Pilih Kendaraan *</label>
                            <div class="relative">
                                <select class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md text-on-surface appearance-none focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-shadow" id="kendaraan_id" name="kendaraan_id" required>
                                    <option disabled @selected(! old('kendaraan_id')) value="">Pilih kendaraan yang terdaftar...</option>
                                    @foreach ($kendaraans as $kendaraan)
                                        <option value="{{ $kendaraan->id }}" @selected((string) old('kendaraan_id') === (string) $kendaraan->id)>{{ $kendaraan->plat_nomor }} - {{ $kendaraan->merk }} {{ $kendaraan->model }} ({{ $kendaraan->tahun }})</option>
                                    @endforeach
                                </select>
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-on-surface-variant">
                                    <span class="material-symbols-outlined">expand_more</span>
                                </div>
                            </div>
                            @error('kendaraan_id')<p class="mt-2 text-body-sm text-error">{{ $message }}</p>@enderror
                        </div>
                    </section>

                    <section class="space-y-4">
                        <h2 class="text-headline-sm font-headline-sm text-on-background flex items-center gap-2 border-b border-surface-variant pb-2">
                            <span class="material-symbols-outlined text-primary">build</span>
                            Layanan & Keluhan
                        </h2>
                        <div>
                            <label class="block text-body-sm font-body-sm text-on-surface font-semibold mb-2" for="complaint">Keluhan / Detail Masalah</label>
                            <textarea class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-shadow resize-none" id="complaint" name="complaint" placeholder="Jelaskan masalah yang dialami kendaraan Anda..." required rows="4">{{ old('complaint') }}</textarea>
                            @error('complaint')<p class="mt-2 text-body-sm text-error">{{ $message }}</p>@enderror
                        </div>
                    </section>

                    <section class="space-y-4">
                        <h2 class="text-headline-sm font-headline-sm text-on-background flex items-center gap-2 border-b border-surface-variant pb-2">
                            <span class="material-symbols-outlined text-primary">schedule</span>
                            Jadwal
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-body-sm font-body-sm text-on-surface font-semibold mb-2" for="preferred_date">Tanggal *</label>
                                <input class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-shadow" id="preferred_date" min="{{ now()->toDateString() }}" name="preferred_date" type="date" value="{{ old('preferred_date') }}" required/>
                                @error('preferred_date')<p class="mt-2 text-body-sm text-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-body-sm font-body-sm text-on-surface font-semibold mb-2" for="preferred_time">Waktu Kedatangan *</label>
                                <input class="w-full bg-surface-container-low border border-outline-variant rounded-lg px-4 py-3 text-body-md font-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-shadow" id="preferred_time" name="preferred_time" type="time" value="{{ old('preferred_time') }}" required/>
                                @error('preferred_time')<p class="mt-2 text-body-sm text-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pt-2">
                        <p class="text-body-sm text-on-surface-variant">Booking baru akan masuk sebagai permintaan dan bisa dipantau dari halaman detail booking.</p>
                        <button class="w-full md:w-auto bg-primary hover:bg-on-primary-fixed-variant text-on-primary font-label-md text-label-md py-3 px-6 rounded-full transition-colors flex items-center justify-center gap-2" type="submit">
                            <span class="material-symbols-outlined fill">send</span>
                            Kirim Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
@endsection
