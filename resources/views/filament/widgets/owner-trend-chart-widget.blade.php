@php
    use App\Support\Rupiah;
    use Filament\Widgets\View\Components\ChartWidgetComponent;
    use Illuminate\View\ComponentAttributeBag;

    $color = $this->getColor();
    $type = $this->getType();
    $maxHeight = $this->getMaxHeight();
    $hasMaxHeight = filled($maxHeight) && $maxHeight !== '100%';
    $selectedPoint = $this->selectedPoint;
@endphp

<x-filament-widgets::widget class="fi-wi-chart">
    <x-filament::section
        :heading="$this->getHeading()"
        :description="$this->getDescription()"
    >
        <x-slot name="afterHeader">
            <div class="flex flex-wrap gap-2">
                @foreach ($this->getFilters() ?? [] as $value => $label)
                    <button
                        type="button"
                        wire:click="$set('filter', '{{ $value }}')"
                        class="{{ $this->filter === $value ? 'border-amber-500 bg-amber-400/10 text-amber-200' : 'border-white/10 bg-white/5 text-stone-300' }} owner-pill"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </x-slot>

        <div class="owner-shell">
            <div class="owner-action-bar">
                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('owner.trends.export', $this->exportQuery) }}"
                        class="owner-button-primary"
                    >
                        Unduh CSV
                    </a>
                    <a
                        href="{{ route('owner.trends.export', array_merge($this->exportQuery, ['format' => 'xlsx'])) }}"
                        class="owner-button-secondary"
                    >
                        Unduh XLSX
                    </a>
                </div>

                <div class="flex flex-wrap gap-2 text-xs text-stone-500 dark:text-stone-400">
                    <span class="owner-pill">Periode {{ $this->getFilters()[$this->filter ?: 'daily_7'] ?? '7 Hari' }}</span>
                    @if ($this->dateFrom || $this->dateTo)
                        <span class="owner-pill">Rentang {{ $this->dateFrom ?: 'awal' }} - {{ $this->dateTo ?: 'akhir' }}</span>
                    @else
                        <span class="owner-pill">Klik titik grafik untuk buka detail</span>
                    @endif
                </div>
            </div>

            <div class="owner-toolbar md:grid-cols-[1fr_1fr_auto]">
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

            <div class="grid gap-4 xl:grid-cols-[minmax(0,2.2fr)_22rem]">
                <div class="owner-chart-panel">
                    <div
                        @if ($pollingInterval = $this->getPollingInterval())
                            wire:poll.{{ $pollingInterval }}="updateChartData"
                        @endif
                    >
                        <div
                            x-load
                            x-load-src="{{ \Filament\Support\Facades\FilamentAsset::getAlpineComponentSrc('chart', 'filament/widgets') }}"
                            wire:ignore
                            data-chart-type="{{ $type }}"
                            x-data="(() => {
                                const base = chart({
                                    cachedData: @js($this->getCachedData()),
                                    options: @js($this->getOptions()),
                                    type: @js($type),
                                })

                                return {
                                    ...base,
                                    handlePointClick(event) {
                                        const instance = this.getChart()

                                        if (! instance) {
                                            return
                                        }

                                        const elements = instance.getElementsAtEventForMode(
                                            event,
                                            'nearest',
                                            { intersect: false },
                                            true,
                                        )

                                        if (! elements.length) {
                                            return
                                        }

                                        this.$wire.selectPoint(elements[0].index)
                                    },
                                }
                            })()"
                            {{
                                (new ComponentAttributeBag)
                                    ->color(ChartWidgetComponent::class, $color)
                                    ->class([
                                        'fi-wi-chart-canvas-ctn',
                                        'fi-wi-chart-canvas-ctn-no-aspect-ratio' => $hasMaxHeight,
                                    ])
                            }}
                        >
                            <canvas
                                x-ref="canvas"
                                x-on:click="handlePointClick($event)"
                                @style([
                                    'width: 100%',
                                    'height: 100%; max-height: 100%' => ! $hasMaxHeight,
                                    ('max-height: ' . e($maxHeight)) => $hasMaxHeight,
                                ])
                            ></canvas>

                            <span x-ref="backgroundColorElement" class="fi-wi-chart-bg-color"></span>
                            <span x-ref="borderColorElement" class="fi-wi-chart-border-color"></span>
                            <span x-ref="gridColorElement" class="fi-wi-chart-grid-color"></span>
                            <span x-ref="textColorElement" class="fi-wi-chart-text-color"></span>
                        </div>
                    </div>
                </div>

                <aside class="owner-detail-panel">
                    @if ($selectedPoint)
                        <div class="space-y-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-amber-300">Detail Periode</p>
                                <h3 class="mt-2 text-lg font-semibold text-white">{{ $selectedPoint['date_label'] }}</h3>
                                <p class="text-sm text-stone-400">{{ $selectedPoint['start_date'] }} - {{ $selectedPoint['end_date'] }}</p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1">
                                <article class="owner-detail-card">
                                    <p class="owner-detail-label">Pendapatan</p>
                                    <p class="owner-detail-value">{{ Rupiah::format($selectedPoint['revenue']) }}</p>
                                </article>
                                <article class="owner-detail-card">
                                    <p class="owner-detail-label">Margin</p>
                                    <p class="owner-detail-value">{{ Rupiah::format($selectedPoint['margin']) }}</p>
                                </article>
                                <article class="owner-detail-card">
                                    <p class="owner-detail-label">Volume Servis</p>
                                    <p class="owner-detail-value">{{ number_format((int) $selectedPoint['volume']) }} servis</p>
                                </article>
                                <article class="owner-detail-card">
                                    <p class="owner-detail-label">Rata-rata Tiket</p>
                                    <p class="owner-detail-value">{{ Rupiah::format($selectedPoint['average_ticket']) }}</p>
                                </article>
                            </div>

                            <dl class="space-y-3">
                                <div class="owner-detail-row">
                                    <dt class="owner-detail-label">Jumlah Transaksi</dt>
                                    <dd class="owner-detail-copy">{{ number_format((int) $selectedPoint['transaction_count']) }} transaksi</dd>
                                </div>
                                <div class="owner-detail-row">
                                    <dt class="owner-detail-label">Top Mekanik</dt>
                                    <dd class="owner-detail-copy">{{ $selectedPoint['top_mekanik_label'] }}</dd>
                                </div>
                                <div class="owner-detail-row">
                                    <dt class="owner-detail-label">Top Layanan</dt>
                                    <dd class="owner-detail-copy">{{ $selectedPoint['top_service_label'] }}</dd>
                                </div>
                            </dl>

                            <a
                                href="{{ $this->selectedPointHistoryUrl }}"
                                class="owner-button-secondary w-full text-center"
                            >
                                Buka Riwayat Transaksi
                            </a>
                        </div>
                    @else
                        <p class="owner-copy">Belum ada data untuk periode ini.</p>
                    @endif
                </aside>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
