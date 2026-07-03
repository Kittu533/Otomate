<?php

namespace App\Filament\Widgets;

use App\Services\OwnerTrendService;
use Filament\Widgets\Widget;

class OwnerTrendWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.owner-trend-widget';

    protected int | string | array $columnSpan = 'full';

    public string $period = 'daily_7';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    protected function getViewData(): array
    {
        return app(OwnerTrendService::class)->getReport($this->period, $this->dateFrom, $this->dateTo);
    }

    public function resetDateRange(): void
    {
        $this->dateFrom = null;
        $this->dateTo = null;
    }
}
