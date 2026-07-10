@extends('layouts.mekanik')

@section('title', 'Input Customer')

@section('content')
    <section class="space-y-6">
        <div class="rounded-[30px] border border-[#dbe4f3] bg-white px-6 py-7 shadow-[0_24px_60px_rgba(15,23,42,0.08)] sm:px-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-[#64748B]">Input Customer</p>
                    <h1 class="mt-3 text-3xl font-semibold text-[#0f172a]">Input Pelanggan & Kendaraan</h1>
                    <p class="mt-2 max-w-2xl text-sm text-[#64748B]">Tambah pelanggan baru atau pakai nomor telepon yang sama untuk menempelkan kendaraan ke customer yang sudah ada.</p>
                </div>
                <a href="{{ route('mekanik.dashboard') }}" class="inline-flex items-center rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-2.5 text-sm font-semibold text-[#334155] transition hover:border-[#1E40AF] hover:text-[#1E40AF]">
                    Lihat Dashboard
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-[18px] border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('mekanik.customers.store') }}" class="grid gap-6 xl:grid-cols-[1fr_1fr]">
            @csrf

            <section class="rounded-[26px] border border-[#dbe4f3] bg-[#F8FAFC] p-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-xl font-semibold text-[#0f172a]">Data Pelanggan</h2>
                    <span class="rounded-full bg-[#dbeafe] px-3 py-1 text-xs font-semibold text-[#1E40AF]">Step 1</span>
                </div>

                <div class="mt-5 grid gap-4">
                    <div>
                        <label for="customer_name" class="mb-2 block text-sm font-semibold text-[#0f172a]">Nama Pelanggan</label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" required class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                        @error('customer_name')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="customer_phone" class="mb-2 block text-sm font-semibold text-[#0f172a]">Telepon</label>
                        <input id="customer_phone" name="customer_phone" type="text" value="{{ old('customer_phone') }}" required class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                        @error('customer_phone')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="customer_address" class="mb-2 block text-sm font-semibold text-[#0f172a]">Alamat</label>
                        <textarea id="customer_address" name="customer_address" rows="5" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">{{ old('customer_address') }}</textarea>
                        @error('customer_address')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <div class="space-y-6">
                <section class="rounded-[26px] border border-[#dbe4f3] bg-[#F8FAFC] p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-xl font-semibold text-[#0f172a]">Data Kendaraan</h2>
                        <span class="rounded-full bg-[#dbeafe] px-3 py-1 text-xs font-semibold text-[#1E40AF]">Step 2</span>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <p class="mb-3 text-sm font-semibold text-[#0f172a]">Jenis Kendaraan</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-center justify-center gap-3 rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-4 transition has-[:checked]:border-[#1E40AF] has-[:checked]:bg-[#dbeafe]/40">
                                    <input type="radio" name="jenis" value="mobil" class="sr-only" @checked(old('jenis', 'mobil') === 'mobil')>
                                    <span class="material-symbols-outlined text-[#1E40AF]">directions_car</span>
                                    <span class="text-sm font-semibold text-[#0f172a]">Mobil</span>
                                </label>
                                <label class="flex cursor-pointer items-center justify-center gap-3 rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-4 transition has-[:checked]:border-[#1E40AF] has-[:checked]:bg-[#dbeafe]/40">
                                    <input type="radio" name="jenis" value="motor" class="sr-only" @checked(old('jenis') === 'motor')>
                                    <span class="material-symbols-outlined text-[#1E40AF]">two_wheeler</span>
                                    <span class="text-sm font-semibold text-[#0f172a]">Motor</span>
                                </label>
                            </div>
                            @error('jenis')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="merk" class="mb-2 block text-sm font-semibold text-[#0f172a]">Merk</label>
                            <input id="merk" name="merk" type="text" value="{{ old('merk') }}" required class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                            @error('merk')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="model" class="mb-2 block text-sm font-semibold text-[#0f172a]">Model</label>
                            <input id="model" name="model" type="text" value="{{ old('model') }}" required class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                            @error('model')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="plat_nomor" class="mb-2 block text-sm font-semibold text-[#0f172a]">Plat Nomor</label>
                            <input id="plat_nomor" name="plat_nomor" type="text" value="{{ old('plat_nomor') }}" required class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm uppercase text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                            @error('plat_nomor')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="tahun" class="mb-2 block text-sm font-semibold text-[#0f172a]">Tahun</label>
                            <input id="tahun" name="tahun" type="number" value="{{ old('tahun') }}" min="1900" max="{{ now()->year + 1 }}" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                            @error('tahun')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="odometer_terakhir" class="mb-2 block text-sm font-semibold text-[#0f172a]">Odometer Terakhir</label>
                            <input id="odometer_terakhir" name="odometer_terakhir" type="number" value="{{ old('odometer_terakhir') }}" min="0" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                            @error('odometer_terakhir')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="rounded-[26px] bg-gradient-to-br from-[#1E40AF] to-[#0EA5E9] p-6 text-white shadow-[0_24px_40px_rgba(30,64,175,0.2)]">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/75">Aksi</p>
                    <p class="mt-3 text-lg font-semibold">Nomor telepon yang sama akan otomatis memakai customer yang sudah ada.</p>
                    <button type="submit" class="mt-6 inline-flex w-full items-center justify-center rounded-[18px] bg-white px-4 py-3 text-sm font-semibold text-[#1E40AF] transition hover:bg-[#eff6ff]">
                        Simpan
                    </button>
                </section>
            </div>
        </form>
    </section>
@endsection
