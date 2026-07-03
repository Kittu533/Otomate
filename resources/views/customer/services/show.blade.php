@extends('layouts.app')

@section('content')
    <section class="w-full rounded-lg border border-stone-200 bg-white p-8 shadow-sm">
        <div class="mb-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">Service</p>
            <h1 class="mt-2 text-2xl font-semibold text-stone-900">{{ $service->kendaraan->customer->name }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $service->kendaraan->plat_nomor }}</p>
            <p class="mt-1 text-sm text-stone-600">Status: {{ str($service->operational_status)->replace('_', ' ')->title() }} ({{ $service->operational_status }})</p>
        </div>

        <div class="space-y-3">
            @foreach ($service->serviceDetails as $detail)
                <article class="rounded-md border border-stone-200 px-4 py-3">
                    <p class="font-medium text-stone-900">{{ $detail->product->name }}</p>
                    <p class="text-sm text-stone-600">Qty {{ $detail->qty }} • {{ number_format((float) $detail->subtotal, 0, ',', '.') }}</p>
                </article>
            @endforeach
        </div>

        <div class="mt-6 rounded-md border border-stone-200 p-4">
            <p class="text-sm font-semibold text-stone-900">Review Service</p>

            @if ($service->review)
                <p class="mt-3 text-sm text-stone-700">Rating: {{ $service->review->rating }}/5</p>
                <p class="mt-1 text-sm text-stone-600">{{ $service->review->review }}</p>
            @else
                @if ($errors->has('service'))
                    <p class="mt-3 text-sm text-rose-600">{{ $errors->first('service') }}</p>
                @endif

                <form method="POST" action="{{ route('customer.services.reviews.store', $service) }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="rating" class="mb-1 block text-sm font-medium text-stone-700">Rating</label>
                        <select id="rating" name="rating" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">
                            @foreach ([5, 4, 3, 2, 1] as $rating)
                                <option value="{{ $rating }}" @selected((int) old('rating', 5) === $rating)>{{ $rating }}</option>
                            @endforeach
                        </select>
                        @error('rating')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="review" class="mb-1 block text-sm font-medium text-stone-700">Ulasan</label>
                        <textarea id="review" name="review" rows="4" required class="w-full rounded-md border border-stone-300 px-3 py-2 text-sm outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-100">{{ old('review') }}</textarea>
                        @error('review')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-stone-950">
                        Kirim Review
                    </button>
                </form>
            @endif
        </div>
    </section>
@endsection
