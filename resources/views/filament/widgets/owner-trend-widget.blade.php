<x-filament-widgets::widget>
    <x-filament::section>
        <div class="space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $heading }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $description }}</p>
                    <div class="mt-2 flex flex-wrap gap-3">
                        <a
                            href="{{ route('owner.trends.export', ['period' => $period, 'date_from' => $this->dateFrom, 'date_to' => $this->dateTo]) }}"
                            class="inline-flex text-xs font-medium text-amber-600 hover:text-amber-500 dark:text-amber-300 dark:hover:text-amber-200"
                        >
                            Export CSV
                        </a>
                        <a
                            href="{{ route('owner.trends.export', ['period' => $period, 'date_from' => $this->dateFrom, 'date_to' => $this->dateTo, 'format' => 'xlsx']) }}"
                            class="inline-flex text-xs font-medium text-amber-600 hover:text-amber-500 dark:text-amber-300 dark:hover:text-amber-200"
                        >
                            Export XLSX
                        </a>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach ([
                        'daily_7' => '7 Hari',
                        'daily_30' => '30 Hari',
                        'weekly_12' => '12 Minggu',
                        'monthly_6' => '6 Bulan',
                    ] as $value => $label)
                        <button
                            type="button"
                            wire:click="$set('period', '{{ $value }}')"
                            class="{{ $period === $value ? 'border-amber-500 bg-amber-50 text-amber-700 dark:border-amber-400/60 dark:bg-amber-400/10 dark:text-amber-200' : 'border-gray-200 bg-white text-gray-600 dark:border-white/10 dark:bg-white/5 dark:text-gray-300' }} rounded-full border px-3 py-1 text-xs font-medium transition"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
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
                @foreach ($rows as $row)
                    <article class="rounded-xl border border-gray-200 px-4 py-3 dark:border-white/10">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-24">
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $row['date_label'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $row['date_key'] }}</p>
                            </div>

                            <div class="grid flex-1 gap-3 md:grid-cols-3">
                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                        <span>Revenue</span>
                                        <span>{{ number_format((float) $row['revenue'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-gray-100 dark:bg-white/10">
                                        <div class="h-2 rounded-full bg-amber-400" style="width: {{ $row['revenue'] > 0 ? max(6, (int) round(($row['revenue'] / $maxRevenue) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                        <span>Margin</span>
                                        <span>{{ number_format((float) $row['margin'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-gray-100 dark:bg-white/10">
                                        <div class="h-2 rounded-full bg-emerald-400" style="width: {{ $row['margin'] > 0 ? max(6, (int) round(($row['margin'] / $maxMargin) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                        <span>Volume</span>
                                        <span>{{ $row['volume'] }} service</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-gray-100 dark:bg-white/10">
                                        <div class="h-2 rounded-full bg-sky-400" style="width: {{ $row['volume'] > 0 ? max(6, (int) round(($row['volume'] / $maxVolume) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
