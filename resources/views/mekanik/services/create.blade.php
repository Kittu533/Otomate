@extends('layouts.mekanik')

@section('title', 'Input Servis')

@php
    $items = old('items', [['product_id' => null, 'qty' => 1]]);

    if (! is_array($items) || $items === []) {
        $items = [['product_id' => null, 'qty' => 1]];
    }
@endphp

@section('content')
    <section class="space-y-6">
        <div class="rounded-[30px] border border-[#dbe4f3] bg-white px-6 py-7 shadow-[0_24px_60px_rgba(15,23,42,0.08)] sm:px-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-[#64748B]">Form Servis</p>
                    <h1 class="mt-3 text-3xl font-semibold text-[#0f172a]">Input Servis</h1>
                    <p class="mt-2 max-w-2xl text-sm text-[#64748B]">Masukkan kendaraan, keluhan, dan item layanan atau barang. Submit tetap memakai workflow servis yang sudah ada.</p>
                </div>
                <a href="{{ route('mekanik.jobs.index') }}" class="inline-flex items-center rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-2.5 text-sm font-semibold text-[#334155] transition hover:border-[#1E40AF] hover:text-[#1E40AF]">
                    Lihat Antrean
                </a>
            </div>
        </div>

        <div class="rounded-[30px] border border-[#dbe4f3] bg-white px-6 py-6 shadow-[0_24px_60px_rgba(15,23,42,0.08)] sm:px-8">
            <div class="flex items-center justify-between gap-4 overflow-x-auto pb-2 hide-scrollbar">
                <div class="flex min-w-[120px] flex-col items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#1E40AF] text-sm font-semibold text-white">1</div>
                    <p class="text-xs font-semibold text-[#1E40AF]">Kendaraan</p>
                </div>
                <div class="h-0.5 flex-1 bg-[#dbe4f3]"></div>
                <div class="flex min-w-[120px] flex-col items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#1E40AF] text-sm font-semibold text-white">2</div>
                    <p class="text-xs font-semibold text-[#1E40AF]">Keluhan</p>
                </div>
                <div class="h-0.5 flex-1 bg-[#dbe4f3]"></div>
                <div class="flex min-w-[120px] flex-col items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-[#dbeafe] text-sm font-semibold text-[#1E40AF]">3</div>
                    <p class="text-xs font-semibold text-[#64748B]">Rincian</p>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-[18px] border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('mekanik.services.store') }}" class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
            @csrf

            <div class="space-y-6">
                <section class="rounded-[26px] border border-[#dbe4f3] bg-[#F8FAFC] p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-xl font-semibold text-[#0f172a]">Konfirmasi Kendaraan</h2>
                        <span class="rounded-full bg-[#dbeafe] px-3 py-1 text-xs font-semibold text-[#1E40AF]">Wajib</span>
                    </div>

                    <div class="mt-5 grid gap-4">
                        <div>
                            <label for="kendaraan_id" class="mb-2 block text-sm font-semibold text-[#0f172a]">Kendaraan</label>
                            <select id="kendaraan_id" name="kendaraan_id" required class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                                <option value="">Pilih kendaraan</option>
                                @foreach ($kendaraans as $kendaraan)
                                    <option value="{{ $kendaraan->id }}" @selected(old('kendaraan_id') == $kendaraan->id)>
                                        {{ $kendaraan->customer->name }} - {{ $kendaraan->merk }} {{ $kendaraan->model }} ({{ $kendaraan->plat_nomor }})
                                    </option>
                                @endforeach
                            </select>
                            @error('kendaraan_id')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="odometer_saat_service" class="mb-2 block text-sm font-semibold text-[#0f172a]">Odometer Saat Servis</label>
                            <input id="odometer_saat_service" name="odometer_saat_service" type="number" value="{{ old('odometer_saat_service') }}" min="0" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                            @error('odometer_saat_service')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="rounded-[26px] border border-[#dbe4f3] bg-[#F8FAFC] p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="text-xl font-semibold text-[#0f172a]">Keluhan Pelanggan</h2>
                        <span class="text-xs font-semibold uppercase tracking-[0.22em] text-[#64748B]">Step 2</span>
                    </div>

                    <div class="mt-5">
                        <label for="keluhan" class="mb-2 block text-sm font-semibold text-[#0f172a]">Detail Keluhan</label>
                        <textarea id="keluhan" name="keluhan" required rows="6" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">{{ old('keluhan') }}</textarea>
                        <p class="mt-2 text-xs text-[#64748B]">Catat dengan detail supaya workflow pengerjaan tetap jelas.</p>
                        @error('keluhan')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </section>

                <section class="rounded-[26px] border border-[#dbe4f3] bg-[#F8FAFC] p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-xl font-semibold text-[#0f172a]">Rincian Servis</h2>
                            <p class="mt-1 text-sm text-[#64748B]">Tambah jasa atau barang yang dipakai selama servis.</p>
                        </div>
                        <button type="button" id="add-service-item" class="inline-flex items-center rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-2.5 text-sm font-semibold text-[#334155] transition hover:border-[#1E40AF] hover:text-[#1E40AF]">
                            <span class="material-symbols-outlined mr-1 text-[18px]">add</span>
                            Tambah Item
                        </button>
                    </div>

                    <div id="service-item-list" class="mt-5 space-y-4">
                        @foreach ($items as $index => $item)
                            <article data-service-item-row class="rounded-[24px] border border-[#dbe4f3] bg-white p-4 shadow-sm">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[#0f172a]">Item Servis</p>
                                        <p data-stock-label class="mt-1 text-xs text-[#64748B]">Pilih product untuk melihat stok.</p>
                                    </div>
                                    <span class="rounded-full bg-[#dbeafe] px-3 py-1 text-xs font-semibold text-[#1E40AF]">Baris {{ $index + 1 }}</span>
                                </div>

                                <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1fr)_120px_150px_auto]">
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[#64748B]">Product</label>
                                        <select name="items[{{ $index }}][product_id]" data-product-select class="w-full rounded-[18px] border border-[#cbd5e1] bg-[#F8FAFC] px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                                            <option value="">Pilih product</option>
                                            @foreach ($products as $product)
                                                <option
                                                    value="{{ $product->id }}"
                                                    data-price="{{ (float) $product->harga }}"
                                                    data-stock="{{ $product->stok?->jumlah ?? 0 }}"
                                                    data-type="{{ $product->tipe }}"
                                                    @selected(data_get($item, 'product_id') == $product->id)
                                                >
                                                    {{ $product->name }} • {{ $product->tipe === 'barang' ? 'Barang' : 'Jasa' }} • {{ \App\Support\Rupiah::format($product->harga) }} • Stok {{ $product->stok?->jumlah ?? 0 }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error("items.$index.product_id")<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[#64748B]">Qty</label>
                                        <input name="items[{{ $index }}][qty]" data-qty type="number" min="1" value="{{ data_get($item, 'qty', 1) }}" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                                        @error("items.$index.qty")<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                                    </div>

                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[#64748B]">Subtotal</label>
                                        <div class="rounded-[18px] border border-[#dbe4f3] bg-[#f8fafc] px-4 py-3">
                                            <p data-row-subtotal class="text-sm font-semibold text-[#0f172a]">Rp 0</p>
                                            <p class="mt-1 text-xs text-[#64748B]">Auto dihitung</p>
                                        </div>
                                    </div>

                                    <div class="flex items-end">
                                        <button type="button" data-remove-item class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-[#e2e8f0] text-[#c62828] transition hover:bg-[#ffebee]">
                                            <span class="material-symbols-outlined text-[20px]">delete</span>
                                        </button>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <template id="service-item-template">
                        <article data-service-item-row class="rounded-[24px] border border-[#dbe4f3] bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-semibold text-[#0f172a]">Item Servis</p>
                                    <p data-stock-label class="mt-1 text-xs text-[#64748B]">Pilih product untuk melihat stok.</p>
                                </div>
                                <span class="rounded-full bg-[#dbeafe] px-3 py-1 text-xs font-semibold text-[#1E40AF]">Baris Baru</span>
                            </div>

                            <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1fr)_120px_150px_auto]">
                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[#64748B]">Product</label>
                                    <select data-product-select class="w-full rounded-[18px] border border-[#cbd5e1] bg-[#F8FAFC] px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                                        <option value="">Pilih product</option>
                                        @foreach ($products as $product)
                                            <option
                                                value="{{ $product->id }}"
                                                data-price="{{ (float) $product->harga }}"
                                                data-stock="{{ $product->stok?->jumlah ?? 0 }}"
                                                data-type="{{ $product->tipe }}"
                                            >
                                                {{ $product->name }} • {{ $product->tipe === 'barang' ? 'Barang' : 'Jasa' }} • {{ \App\Support\Rupiah::format($product->harga) }} • Stok {{ $product->stok?->jumlah ?? 0 }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[#64748B]">Qty</label>
                                    <input data-qty type="number" min="1" value="1" class="w-full rounded-[18px] border border-[#cbd5e1] bg-white px-4 py-3 text-sm text-[#0f172a] outline-none transition focus:border-[#1E40AF] focus:ring-4 focus:ring-[#dbeafe]">
                                </div>

                                <div>
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[#64748B]">Subtotal</label>
                                    <div class="rounded-[18px] border border-[#dbe4f3] bg-[#f8fafc] px-4 py-3">
                                        <p data-row-subtotal class="text-sm font-semibold text-[#0f172a]">Rp 0</p>
                                        <p class="mt-1 text-xs text-[#64748B]">Auto dihitung</p>
                                    </div>
                                </div>

                                <div class="flex items-end">
                                    <button type="button" data-remove-item class="inline-flex h-12 w-12 items-center justify-center rounded-full border border-[#e2e8f0] text-[#c62828] transition hover:bg-[#ffebee]">
                                        <span class="material-symbols-outlined text-[20px]">delete</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </section>
            </div>

            <div class="space-y-6 xl:sticky xl:top-6 self-start">
                <section class="rounded-[26px] bg-gradient-to-br from-[#1E40AF] to-[#0EA5E9] p-6 text-white shadow-[0_24px_40px_rgba(30,64,175,0.2)]">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-white/75">Ringkasan</p>
                    <p class="mt-3 text-lg font-semibold">Subtotal akan dihitung otomatis dari product yang dipilih.</p>

                    <div class="mt-6 space-y-3">
                        <div class="rounded-[20px] bg-white/10 px-4 py-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-white/70">Subtotal Jasa</p>
                            <p data-summary-service class="mt-2 text-2xl font-semibold">Rp 0</p>
                        </div>
                        <div class="rounded-[20px] bg-white/10 px-4 py-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-white/70">Subtotal Barang</p>
                            <p data-summary-barang class="mt-2 text-2xl font-semibold">Rp 0</p>
                        </div>
                        <div class="rounded-[20px] bg-white px-4 py-4 text-[#1E40AF]">
                            <p class="text-xs uppercase tracking-[0.2em] text-[#64748B]">Total Estimasi</p>
                            <p data-summary-total class="mt-2 text-3xl font-semibold">Rp 0</p>
                        </div>
                    </div>

                    <button type="submit" class="mt-6 inline-flex w-full items-center justify-center rounded-[18px] bg-white px-4 py-3 text-sm font-semibold text-[#1E40AF] transition hover:bg-[#eff6ff]">
                        Simpan Servis
                    </button>
                    <a href="{{ route('mekanik.dashboard') }}" class="mt-3 inline-flex w-full items-center justify-center rounded-[18px] border border-white/30 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                        Batal
                    </a>
                </section>

                <section class="rounded-[26px] border border-[#dbe4f3] bg-[#F8FAFC] p-6">
                    <h3 class="text-lg font-semibold text-[#0f172a]">Catatan</h3>
                    <p class="mt-2 text-sm text-[#64748B]">Product barang akan otomatis divalidasi stoknya. Harga yang tersimpan tetap mengikuti data product saat servis dibuat.</p>
                </section>
            </div>
        </form>
    </section>
@endsection

@section('page_scripts')
    <script>
        (() => {
            const formatter = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            });

            const formatRupiah = (value) => formatter.format(Number(value || 0));
            const list = document.getElementById('service-item-list');
            const template = document.getElementById('service-item-template');
            const addButton = document.getElementById('add-service-item');
            const summaryService = document.querySelector('[data-summary-service]');
            const summaryBarang = document.querySelector('[data-summary-barang]');
            const summaryTotal = document.querySelector('[data-summary-total]');

            const getMeta = (select) => {
                const option = select.selectedOptions[0];
                return {
                    price: Number(option?.dataset.price || 0),
                    stock: Number(option?.dataset.stock || 0),
                    type: option?.dataset.type || 'jasa',
                };
            };

            const updateRow = (row) => {
                const select = row.querySelector('[data-product-select]');
                const qtyInput = row.querySelector('[data-qty]');
                const subtotalEl = row.querySelector('[data-row-subtotal]');
                const stockEl = row.querySelector('[data-stock-label]');
                const meta = getMeta(select);
                const qty = Math.max(Number(qtyInput.value || 0), 0);
                const subtotal = meta.price * qty;

                subtotalEl.textContent = formatRupiah(subtotal);
                stockEl.textContent = select.value
                    ? (meta.stock > 0 ? `Stok tersedia: ${meta.stock}` : 'Stok kosong')
                    : 'Pilih product untuk melihat stok.';
                row.dataset.itemType = select.value ? meta.type : '';
                row.dataset.itemSubtotal = String(subtotal);

                return { subtotal, type: meta.type };
            };

            const updateSummary = () => {
                let jasa = 0;
                let barang = 0;

                list.querySelectorAll('[data-service-item-row]').forEach((row) => {
                    const result = updateRow(row);
                    if (result.type === 'barang') {
                        barang += result.subtotal;
                    } else {
                        jasa += result.subtotal;
                    }
                });

                summaryService.textContent = formatRupiah(jasa);
                summaryBarang.textContent = formatRupiah(barang);
                summaryTotal.textContent = formatRupiah(jasa + barang);
            };

            const wireRow = (row) => {
                row.querySelectorAll('[data-product-select], [data-qty]').forEach((input) => {
                    input.addEventListener('change', updateSummary);
                    input.addEventListener('input', updateSummary);
                });

                row.querySelector('[data-remove-item]').addEventListener('click', () => {
                    if (list.querySelectorAll('[data-service-item-row]').length === 1) {
                        row.querySelector('[data-product-select]').value = '';
                        row.querySelector('[data-qty]').value = 1;
                        updateSummary();
                        return;
                    }

                    row.remove();
                    updateSummary();
                });
            };

            const addRow = () => {
                const row = template.content.firstElementChild.cloneNode(true);
                const itemIndex = list.querySelectorAll('[data-service-item-row]').length;
                const productSelect = row.querySelector('[data-product-select]');
                const qtyInput = row.querySelector('[data-qty]');
                const stockLabel = row.querySelector('[data-stock-label]');
                const rowLabel = row.querySelector('.rounded-full');

                productSelect.name = `items[${itemIndex}][product_id]`;
                qtyInput.name = `items[${itemIndex}][qty]`;
                rowLabel.textContent = `Baris ${itemIndex + 1}`;
                stockLabel.textContent = 'Pilih product untuk melihat stok.';

                list.appendChild(row);
                wireRow(row);
                updateSummary();
            };

            list.querySelectorAll('[data-service-item-row]').forEach((row) => wireRow(row));
            addButton.addEventListener('click', addRow);
            updateSummary();
        })();
    </script>
@endsection
