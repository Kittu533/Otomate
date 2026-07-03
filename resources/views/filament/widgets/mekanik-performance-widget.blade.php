<x-filament-widgets::widget>
    <x-filament::section>
        <div class="space-y-4">
            <div>
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">Performa Mekanik</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Jumlah service, service selesai, omzet, dan rata-rata tiket per mekanik.</p>
                <div class="mt-2 flex flex-wrap gap-3">
                    <a
                        href="{{ route('owner.mekanik-performance.export', ['date_from' => $this->dateFrom, 'date_to' => $this->dateTo]) }}"
                        class="inline-flex text-xs font-medium text-amber-600 hover:text-amber-500 dark:text-amber-300 dark:hover:text-amber-200"
                    >
                        Export CSV
                    </a>
                    <a
                        href="{{ route('owner.mekanik-performance.export', ['date_from' => $this->dateFrom, 'date_to' => $this->dateTo, 'format' => 'xlsx']) }}"
                        class="inline-flex text-xs font-medium text-amber-600 hover:text-amber-500 dark:text-amber-300 dark:hover:text-amber-200"
                    >
                        Export XLSX
                    </a>
                </div>
            </div>

            <div class="grid gap-3 rounded-xl border border-gray-200 p-4 md:grid-cols-[1fr_1fr_auto] dark:border-white/10">
                <label class="space-y-1">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Dari tanggal</span>
                    <input
                        type="date"
                        wire:model.live="dateFrom"
                        class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    >
                </label>

                <label class="space-y-1">
                    <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Sampai tanggal</span>
                    <input
                        type="date"
                        wire:model.live="dateTo"
                        class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 dark:border-white/10 dark:bg-white/5 dark:text-white"
                    >
                </label>

                <div class="flex items-end">
                    <button
                        type="button"
                        wire:click="resetDateRange"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"
                    >
                        Reset
                    </button>
                </div>
            </div>

            <div class="space-y-3">
                @forelse ($mekaniks as $mekanik)
                    <article class="rounded-xl border border-gray-200 px-4 py-3 dark:border-white/10">
                        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $mekanik['name'] }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ $mekanik['service_count'] }} service • {{ $mekanik['completed_count'] }} selesai
                                </p>
                            </div>

                            <div class="text-sm text-gray-600 dark:text-gray-300">
                                <span>Omzet {{ number_format((float) $mekanik['revenue'], 0, ',', '.') }}</span>
                                <span class="mx-2">•</span>
                                <span>Avg {{ number_format((float) $mekanik['average_ticket'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada data performa mekanik.</p>
                @endforelse
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
