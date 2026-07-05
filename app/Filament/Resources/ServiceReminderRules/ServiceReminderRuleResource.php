<?php

namespace App\Filament\Resources\ServiceReminderRules;

use App\Filament\Resources\ServiceReminderRules\Pages\CreateServiceReminderRule;
use App\Filament\Resources\ServiceReminderRules\Pages\EditServiceReminderRule;
use App\Filament\Resources\ServiceReminderRules\Pages\ListServiceReminderRules;
use App\Models\ServiceReminderRule;
use App\Services\AuditService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceReminderRuleResource extends Resource
{
    protected static ?string $model = ServiceReminderRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('vehicle_type')
                    ->options([
                        'motor' => 'Motor',
                        'mobil' => 'Mobil',
                    ]),
                TextInput::make('days_interval')
                    ->numeric()
                    ->minValue(1),
                TextInput::make('km_interval')
                    ->numeric()
                    ->minValue(1),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'))
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('vehicle_type')->badge(),
                TextColumn::make('days_interval'),
                TextColumn::make('km_interval'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->iconPosition('before'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceReminderRules::route('/'),
            'create' => CreateServiceReminderRule::route('/create'),
            'edit' => EditServiceReminderRule::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return static::isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public static function auditData(ServiceReminderRule $rule): array
    {
        return [
            'name' => $rule->name,
            'vehicle_type' => $rule->vehicle_type,
            'days_interval' => $rule->days_interval,
            'km_interval' => $rule->km_interval,
            'is_active' => $rule->is_active,
        ];
    }

    private static function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }
}
