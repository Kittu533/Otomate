@extends('layouts.customer-prototype')

@section('title', 'Detail Servis')

@section('content')
    @php
        $payment = $service->payments->sortByDesc('id')->first();
    @endphp

    @include('customer.partials.prototype-navigation', ['active' => 'services'])

    <main class="md:pt-16 pb-24 md:pb-8 min-h-screen">
        <div class="bg-surface-container-lowest border-b border-outline-variant px-gutter-mobile md:px-gutter-desktop py-6">
            <div class="max-w-5xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <a href="{{ route('customer.services.index') }}" class="text-on-surface-variant hover:text-primary transition-colors p-1 rounded-full bg-surface-container-low md:hidden">
                            <span class="material-symbols-outlined">arrow_back</span>
                        </a>
                        <h1 class="text-headline-lg-mobile md:text-headline-lg font-headline-lg-mobile md:font-headline-lg">Detail Servis #{{ $service->id }}</h1>
                        <span class="bg-secondary-container text-on-secondary-container px-2 py-1 rounded-full text-label-md font-label-md inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] fill">check_circle</span>
                            {{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}
                        </span>
                    </div>
                    <p class="text-body-md font-body-md text-on-surface-variant flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px]">calendar_month</span> {{ $service->tanggal?->format('d M Y') ?? '-' }}
                    </p>
                </div>
                <div class="flex gap-3">
                    <a href="{{ route('customer.services.index') }}" class="flex items-center gap-2 bg-surface-container text-on-surface px-4 py-2 rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors">
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                        Kembali
                    </a>
                    @if ($payment)
                        <a href="{{ route('customer.invoices.show', $service) }}" class="flex items-center gap-2 bg-primary text-on-primary px-4 py-2 rounded-lg font-label-md text-label-md hover:opacity-90 transition-opacity shadow-sm">
                            <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            Lihat Invoice
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="max-w-5xl mx-auto px-gutter-mobile md:px-gutter-desktop py-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <section class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 shadow-sm overflow-hidden relative">
                    <div class="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                        <span class="material-symbols-outlined text-[120px]">directions_car</span>
                    </div>
                    <h2 class="text-headline-sm font-headline-sm mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">directions_car</span>
                        Informasi Kendaraan
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1">Merek & Model</p>
                            <p class="text-body-lg font-body-lg font-semibold">{{ $service->kendaraan->merk }} {{ $service->kendaraan->model }}</p>
                        </div>
                        <div>
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1">Nomor Polisi</p>
                            <p class="text-body-lg font-body-lg font-semibold">{{ $service->kendaraan->plat_nomor }}</p>
                        </div>
                        <div>
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1">Tahun</p>
                            <p class="text-body-lg font-body-lg font-semibold">{{ $service->kendaraan->tahun }}</p>
                        </div>
                        <div>
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1">Kilometer</p>
                            <p class="text-body-lg font-body-lg font-semibold">{{ number_format((int) ($service->odometer_saat_service ?? $service->kendaraan->odometer_terakhir), 0, ',', '.') }} km</p>
                        </div>
                    </div>
                </section>

                <section class="bg-surface-container-lowest rounded-xl border border-outline-variant shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-outline-variant flex justify-between items-center bg-surface-bright">
                        <h2 class="text-headline-sm font-headline-sm flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary">build</span>
                            Rincian Pekerjaan & Suku Cadang
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-surface-container-low border-b border-outline-variant">
                                    <th class="p-table-cell-padding text-label-md font-label-md text-on-surface-variant font-semibold">Item / Deskripsi</th>
                                    <th class="p-table-cell-padding text-label-md font-label-md text-on-surface-variant font-semibold w-24">Qty</th>
                                    <th class="p-table-cell-padding text-label-md font-label-md text-on-surface-variant font-semibold text-right rounded-tr-lg">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="text-body-md font-body-md">
                                @forelse ($service->serviceDetails as $detail)
                                    <tr class="border-b border-outline-variant hover:bg-surface-container-lowest/50 transition-colors">
                                        <td class="p-table-cell-padding">
                                            <div class="flex items-center gap-2">
                                                <span class="material-symbols-outlined text-secondary text-[18px]">settings</span>
                                                <div>
                                                    <p class="font-semibold text-on-surface">{{ $detail->product->name }}</p>
                                                    <p class="text-body-sm font-body-sm text-on-surface-variant">{{ $service->keluhan }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-table-cell-padding text-center">{{ $detail->qty }}</td>
                                        <td class="p-table-cell-padding text-right font-semibold">{{ \App\Support\Rupiah::format($detail->subtotal) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="p-table-cell-padding text-body-sm text-on-surface-variant">Belum ada rincian item untuk servis ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 shadow-sm">
                    <h2 class="text-headline-sm font-headline-sm mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">rate_review</span>
                        Ulasan Anda
                    </h2>
                    @if ($service->review)
                        <div class="bg-surface p-5 rounded-lg border border-outline-variant/50">
                            <div class="flex gap-2 mb-4">
                                @for ($i = 1; $i <= 5; $i++)
                                    <span class="material-symbols-outlined text-[32px] {{ $i <= $service->review->rating ? 'text-amber-500 fill' : 'text-outline-variant' }}">star</span>
                                @endfor
                            </div>
                            <p class="text-body-md font-body-md text-on-surface-variant">{{ $service->review->review }}</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('customer.services.reviews.store', $service) }}" class="bg-surface p-5 rounded-lg border border-outline-variant/50 space-y-4" data-rating-root data-initial-rating="{{ (int) old('rating', 0) }}">
                            @csrf
                            <p class="text-body-md font-body-md text-on-surface-variant">Bagaimana pengalaman servis Anda? Berikan ulasan untuk membantu kami meningkatkan layanan.</p>
                            <div class="flex gap-2 mb-2" data-rating-stars>
                                @for ($rating = 1; $rating <= 5; $rating++)
                                    <button type="button" data-rating-value="{{ $rating }}" class="material-symbols-outlined text-[32px] text-outline-variant transition">star</button>
                                @endfor
                            </div>
                            <input type="hidden" name="rating" value="{{ (int) old('rating', 0) }}" data-rating-input>
                            @error('rating')<p class="text-error text-body-sm">{{ $message }}</p>@enderror
                            <textarea name="review" rows="3" class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg p-3 text-body-md font-body-md focus:border-primary focus:ring-1 focus:ring-primary outline-none transition-all" placeholder="Tuliskan pengalaman Anda di sini...">{{ old('review') }}</textarea>
                            @error('review')<p class="text-error text-body-sm">{{ $message }}</p>@enderror
                            <button class="bg-primary text-on-primary px-6 py-2 rounded-lg font-label-md text-label-md hover:bg-primary-container transition-colors w-full md:w-auto" type="submit">Kirim Ulasan</button>
                        </form>
                    @endif
                </section>
            </div>

            <div class="space-y-6">
                <section class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 shadow-sm sticky top-24">
                    <h2 class="text-headline-sm font-headline-sm mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">payments</span>
                        Ringkasan Servis
                    </h2>
                    <div class="space-y-4">
                        <div class="flex justify-between gap-4">
                            <span class="text-body-sm text-on-surface-variant">Pelanggan</span>
                            <span class="text-body-sm font-semibold text-right">{{ $service->kendaraan->customer->name }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span class="text-body-sm text-on-surface-variant">Status</span>
                            <span class="text-body-sm font-semibold text-right">{{ \App\Support\UiLabel::serviceStatus($service->operational_status) }}</span>
                        </div>
                        <div class="flex justify-between gap-4">
                            <span class="text-body-sm text-on-surface-variant">Pembayaran</span>
                            <span class="text-body-sm font-semibold text-right">{{ $payment ? \App\Support\UiLabel::paymentStatus($payment->status) : 'Belum ada pembayaran' }}</span>
                        </div>
                        <div class="pt-4 border-t border-outline-variant">
                            <p class="text-label-md font-label-md text-on-surface-variant mb-1 uppercase">Total Biaya</p>
                            <p class="text-headline-md font-headline-md font-bold text-primary">{{ \App\Support\Rupiah::format($service->total_biaya) }}</p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main>
@endsection

@section('page_scripts')
    <script>
        document.querySelectorAll('[data-rating-root]').forEach((root) => {
            const input = root.querySelector('[data-rating-input]');
            const stars = Array.from(root.querySelectorAll('[data-rating-value]'));
            let rating = Number(root.dataset.initialRating || input.value || 0);

            const paint = (value) => {
                stars.forEach((star) => {
                    const current = Number(star.dataset.ratingValue);
                    star.classList.toggle('text-amber-500', current <= value);
                    star.classList.toggle('fill', current <= value);
                    star.classList.toggle('text-outline-variant', current > value);
                });
            };

            paint(rating);

            stars.forEach((star) => {
                star.addEventListener('click', () => {
                    rating = Number(star.dataset.ratingValue);
                    input.value = rating;
                    paint(rating);
                });
            });
        });
    </script>
@endsection
