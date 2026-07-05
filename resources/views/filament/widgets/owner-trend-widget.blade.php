@php use App\Support\Rupiah; @endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="owner-shell">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $heading }}</h2>
                    <p class="owner-copy">{{ $description }}</p>
                    <div class="mt-2 flex flex-wrap gap-3">
                        <a
                            href="{{ route('owner.trends.export', ['period' => $period, 'date_from' => $this->dateFrom, 'date_to' => $this->dateTo]) }}"
                            class="owner-pill"
                        >
                            Unduh CSV
                        </a>
                        <a
                            href="{{ route('owner.trends.export', ['period' => $period, 'date_from' => $this->dateFrom, 'date_to' => $this->dateTo, 'format' => 'xlsx']) }}"
                            class="owner-pill"
                        >
                            Unduh XLSX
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
                            class="{{ $period === $value ? 'border-amber-500 bg-amber-50 text-amber-700 dark:border-amber-400/60 dark:bg-amber-400/10 dark:text-amber-200' : 'border-stone-200 bg-white text-stone-600 dark:border-white/10 dark:bg-white/5 dark:text-stone-300' }} owner-pill transition"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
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
                @foreach ($rows as $row)
                    <article class="owner-card">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-24">
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $row['date_label'] }}</p>
                                <p class="text-xs text-stone-500 dark:text-stone-400">{{ $row['date_key'] }}</p>
                            </div>

                            <div class="grid flex-1 gap-3 md:grid-cols-3">
                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs text-stone-500 dark:text-stone-400">
                                        <span>Pendapatan</span>
                                        <span>{{ Rupiah::format($row['revenue']) }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-stone-100 dark:bg-white/10">
                                        <div class="h-2 rounded-full bg-amber-400" style="width: {{ $row['revenue'] > 0 ? max(6, (int) round(($row['revenue'] / $maxRevenue) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs text-stone-500 dark:text-stone-400">
                                        <span>Margin</span>
                                        <span>{{ Rupiah::format($row['margin']) }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-stone-100 dark:bg-white/10">
                                        <div class="h-2 rounded-full bg-emerald-400" style="width: {{ $row['margin'] > 0 ? max(6, (int) round(($row['margin'] / $maxMargin) * 100)) : 0 }}%"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs text-stone-500 dark:text-stone-400">
                                        <span>Volume</span>
                                        <span>{{ $row['volume'] }} servis</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-stone-100 dark:bg-white/10">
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
