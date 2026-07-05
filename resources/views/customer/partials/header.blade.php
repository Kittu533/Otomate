<div class="mb-6 flex flex-col gap-3 rounded-lg border border-stone-200 bg-stone-950 px-4 py-4 text-stone-50 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-300">Otomate Pelanggan</p>
        <p class="mt-1 text-sm text-stone-300">{{ auth()->user()?->name }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('customer.dashboard') }}" class="rounded-md border border-stone-700 px-3 py-2 text-sm font-medium text-stone-100 transition hover:border-stone-500">
            Beranda
        </a>
        <a href="{{ route('customer.bookings.index') }}" class="rounded-md border border-stone-700 px-3 py-2 text-sm font-medium text-stone-100 transition hover:border-stone-500">
            Booking Servis
        </a>
        <a href="{{ route('customer.services.index') }}" class="rounded-md border border-stone-700 px-3 py-2 text-sm font-medium text-stone-100 transition hover:border-stone-500">
            Riwayat Servis
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded-md bg-amber-400 px-3 py-2 text-sm font-semibold text-stone-950 transition hover:bg-amber-300">
                Keluar
            </button>
        </form>
    </div>
</div>
