<x-filament-panels::page>
    <div class="admin-dashboard-shell">
        <section class="admin-dashboard-hero">
            <div>
                <p class="admin-dashboard-eyebrow">{{ $todayLabel }}</p>
                <h1 class="admin-dashboard-title">{{ $headline }}</h1>
                <p class="admin-dashboard-copy">
                    {{ $copy }}
                </p>
            </div>
        </section>

        <section class="admin-dashboard-kpis">
            @foreach ($summaryCards as $card)
                <a href="{{ $card['url'] ?: '#' }}" class="admin-dashboard-kpi">
                    <span class="admin-dashboard-kpi-label">{{ $card['label'] }}</span>
                    <strong class="admin-dashboard-kpi-value">{{ $card['value'] }}</strong>
                    <span class="admin-dashboard-kpi-detail">{{ $card['detail'] }}</span>
                </a>
            @endforeach
        </section>

        <div class="admin-dashboard-charts">
            {{ $this->content }}
        </div>
    </div>
</x-filament-panels::page>
