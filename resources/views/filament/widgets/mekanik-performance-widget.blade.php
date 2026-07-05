@php use App\Support\Rupiah; @endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="owner-shell">
            <div>
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">Performa Mekanik</h2>
                <p class="owner-copy">Jumlah servis, servis selesai, omzet, dan rata-rata tiket per mekanik.</p>
                <div class="mt-2 flex flex-wrap gap-3">
                    <a
                        href="{{ route('owner.mekanik-performance.export', ['date_from' => $this->dateFrom, 'date_to' => $this->dateTo]) }}"
                        class="owner-pill"
                    >
                        Unduh CSV
                    </a>
                    <a
                        href="{{ route('owner.mekanik-performance.export', ['date_from' => $this->dateFrom, 'date_to' => $this->dateTo, 'format' => 'xlsx']) }}"
                        class="owner-pill"
                    >
                        Unduh XLSX
                    </a>
                </div>
            </div>

            <div class="owner-toolbar md:grid-cols-[1fr_1fr_auto] lg:grid-cols-[1fr_1fr_auto]">
                <label class="space-y-1">
                    <span class="text-xs font-medium text-stone-600 dark:text-stone-300">Dari tanggal</span>
                    <input
                        type="date"
                        wire:model.live="dateFrom"
                        class="owner-field w-full"
                    >
                </label>

                <label class="space-y-1">
                    <span class="text-xs font-medium text-stone-600 dark:text-stone-300">Sampai tanggal</span>
                    <input
                        type="date"
                        wire:model.live="dateTo"
                        class="owner-field w-full"
                    >
                </label>

                <div class="flex items-end">
                    <button
                        type="button"
                        wire:click="resetDateRange"
                        class="owner-button-secondary w-full"
                    >
                        Atur Ulang
                    </button>
                </div>
            </div>

            <div class="space-y-3">
                @forelse ($mekaniks as $mekanik)
                    <article class="owner-card">
                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $mekanik['name'] }}</p>
                                <p class="owner-copy">
                                    {{ $mekanik['service_count'] }} servis • {{ $mekanik['completed_count'] }} selesai
                                </p>
                            </div>

                            <div class="text-sm text-stone-600 dark:text-stone-300">
                                <span>Omzet {{ Rupiah::format($mekanik['revenue']) }}</span>
                                <span class="mx-2">•</span>
                                <span>Avg {{ Rupiah::format($mekanik['average_ticket']) }}</span>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="owner-copy">Belum ada data performa mekanik.</p>
                @endforelse
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
