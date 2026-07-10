@php
    $dashboardActive = ($active ?? '') === 'dashboard';
    $servicesActive = ($active ?? '') === 'services';
    $bookingActive = ($active ?? '') === 'bookings';
@endphp

<nav class="hidden md:flex fixed top-0 left-0 w-full z-50 justify-between items-center px-gutter-desktop h-16 bg-surface border-b border-outline-variant transition-all hover:bg-surface-container">
    <div class="flex items-center gap-8">
        <span class="text-headline-md font-headline-md font-bold text-primary">Otomate</span>
        <div class="flex gap-6">
            <a class="{{ $dashboardActive ? 'text-primary border-b-2 border-primary font-bold' : 'text-on-surface-variant' }} font-body-md text-body-md py-5 hover:bg-surface-container transition-colors flex items-center" href="{{ route('customer.dashboard') }}">Dashboard</a>
            <a class="{{ $servicesActive ? 'text-primary border-b-2 border-primary font-bold' : 'text-on-surface-variant' }} font-body-md text-body-md py-5 hover:bg-surface-container transition-colors flex items-center" href="{{ route('customer.services.index') }}">Riwayat Servis</a>
            <a class="{{ $bookingActive ? 'text-primary border-b-2 border-primary font-bold' : 'text-on-surface-variant' }} font-body-md text-body-md py-5 hover:bg-surface-container transition-colors flex items-center" href="{{ route('customer.bookings.index') }}">Booking Servis</a>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <a class="bg-primary text-on-primary px-4 py-2 rounded-lg text-label-md font-label-md hover:opacity-80 transition-opacity" href="{{ route('customer.bookings.create') }}">Booking Baru</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-on-surface-variant font-body-md text-body-md py-2 px-3 hover:bg-surface-container transition-colors rounded-lg" type="submit">Keluar</button>
        </form>
    </div>
</nav>

<nav class="md:hidden fixed bottom-0 left-0 w-full z-50 flex justify-around items-center h-16 px-4 pb-safe bg-surface border-t border-outline-variant shadow-lg rounded-t-xl">
    <a class="flex flex-col items-center justify-center {{ $dashboardActive ? 'text-primary font-bold' : 'text-on-surface-variant' }} w-16 h-full active:bg-surface-container-high duration-150 transition-all rounded-xl" href="{{ route('customer.dashboard') }}">
        <span class="material-symbols-outlined {{ $dashboardActive ? 'fill' : '' }}">home</span>
        <span class="text-[10px] font-label-md mt-1">Beranda</span>
    </a>
    <a class="flex flex-col items-center justify-center {{ $servicesActive ? 'text-primary font-bold' : 'text-on-surface-variant' }} w-16 h-full active:bg-surface-container-high duration-150 transition-all rounded-xl" href="{{ route('customer.services.index') }}">
        <span class="material-symbols-outlined {{ $servicesActive ? 'fill' : '' }}">history</span>
        <span class="text-[10px] font-label-md mt-1">Riwayat</span>
    </a>
    <a class="flex flex-col items-center justify-center {{ $bookingActive ? 'text-primary font-bold' : 'text-on-surface-variant' }} w-16 h-full active:bg-surface-container-high duration-150 transition-all rounded-xl relative" href="{{ route('customer.bookings.index') }}">
        @if ($bookingActive)
            <div class="absolute -top-3 bg-primary-container text-on-primary-container p-2 rounded-full shadow-sm">
                <span class="material-symbols-outlined fill text-[20px]">add_circle</span>
            </div>
            <span class="text-[10px] font-label-md mt-5">Booking</span>
        @else
            <span class="material-symbols-outlined">add_circle</span>
            <span class="text-[10px] font-label-md mt-1">Booking</span>
        @endif
    </a>
    <form action="{{ route('logout') }}" method="POST" class="flex flex-col items-center justify-center text-on-surface-variant w-16 h-full active:bg-surface-container-high duration-150 transition-all rounded-xl">
        @csrf
        <button type="submit" class="flex flex-col items-center justify-center">
            <span class="material-symbols-outlined">person</span>
            <span class="text-[10px] font-label-md mt-1">Keluar</span>
        </button>
    </form>
</nav>
