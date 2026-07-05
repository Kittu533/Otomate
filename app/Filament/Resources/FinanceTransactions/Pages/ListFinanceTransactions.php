<?php

namespace App\Filament\Resources\FinanceTransactions\Pages;

use App\Filament\Resources\FinanceTransactions\FinanceTransactionResource;
use App\Filament\Widgets\FinanceRecapWidget;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListFinanceTransactions extends ListRecords
{
    protected static string $resource = FinanceTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Transaksi')
                ->icon(Heroicon::OutlinedPlus)
                ->button()
                ->iconPosition('before'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            FinanceRecapWidget::class,
        ];
    }
}
