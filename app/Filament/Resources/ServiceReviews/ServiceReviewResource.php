<?php

namespace App\Filament\Resources\ServiceReviews;

use App\Filament\Resources\ServiceReviews\Pages\ListServiceReviews;
use App\Models\ServiceReview;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceReviewResource extends Resource
{
    protected static ?string $model = ServiceReview::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['customer', 'service.kendaraan'])->latest('id'))
            ->columns([
                TextColumn::make('created_at')->dateTime(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('service.kendaraan.plat_nomor')->label('Plat')->searchable(),
                TextColumn::make('rating')->badge(),
                TextColumn::make('review')->label('Ulasan')->wrap(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceReviews::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'owner'], true);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }
}
