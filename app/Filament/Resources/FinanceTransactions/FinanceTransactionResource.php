<?php

namespace App\Filament\Resources\FinanceTransactions;

use App\Filament\Resources\FinanceTransactions\Pages\CreateFinanceTransaction;
use App\Filament\Resources\FinanceTransactions\Pages\ListFinanceTransactions;
use App\Models\Transaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FinanceTransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tipe')
                    ->required()
                    ->options([
                        'pemasukan' => 'Pemasukan',
                        'pengeluaran' => 'Pengeluaran',
                    ]),
                TextInput::make('nominal')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                TextInput::make('keterangan')
                    ->required()
                    ->maxLength(500),
                DatePicker::make('tanggal')
                    ->required()
                    ->default(now()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->whereNull('service_id')
                ->whereNull('payment_id')
                ->latest('id'))
            ->columns([
                TextColumn::make('tanggal')
                    ->date(),
                TextColumn::make('tipe')
                    ->badge(),
                TextColumn::make('nominal')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('approval_status')
                    ->badge(),
                TextColumn::make('keterangan')
                    ->wrap(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinanceTransactions::route('/'),
            'create' => CreateFinanceTransaction::route('/create'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
