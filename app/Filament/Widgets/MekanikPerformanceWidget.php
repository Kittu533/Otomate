<?php

namespace App\Filament\Widgets;

use App\Services\OwnerMekanikPerformanceService;
use Filament\Widgets\Widget;

class MekanikPerformanceWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.mekanik-performance-widget';

    protected int | string | array $columnSpan = 'full';

    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public static function canView(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    protected function getViewData(): array
    {
        return app(OwnerMekanikPerformanceService::class)->getReport($this->dateFrom, $this->dateTo);
    }

    public function resetDateRange(): void
    {
        $this->dateFrom = null;
        $this->dateTo = null;
    }
}
