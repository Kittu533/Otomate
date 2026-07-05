<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['kendaraan.customer', 'assignedMekanik'])->latest('id'))
            ->columns([
                TextColumn::make('tanggal')->date(),
                TextColumn::make('kendaraan.customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('kendaraan.plat_nomor')->label('Plat')->searchable(),
                TextColumn::make('assignedMekanik.name')->label('Mekanik Tertugas'),
                TextColumn::make('status')->badge(),
                TextColumn::make('operational_status')->badge(),
            ])
            ->recordActions([
                Action::make('assign')
                    ->label('Tugaskan')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('primary')
                    ->button()
                    ->iconPosition('before')
                    ->schema([
                        Select::make('assigned_mekanik_id')
                            ->label('Mekanik')
                            ->required()
                            ->options(User::query()->where('role', 'mekanik')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->rules([
                                Rule::exists('users', 'id')->where('role', 'mekanik')->where('is_active', true),
                            ]),
                    ])
                    ->action(function (Service $record, array $data): void {
                        $before = [
                            'assigned_mekanik_id' => $record->assigned_mekanik_id,
                        ];

                        $record->update([
                            'assigned_mekanik_id' => (int) $data['assigned_mekanik_id'],
                        ]);

                        app(AuditService::class)->record(
                            'service.assigned',
                            $record,
                            $before,
                            [
                                'assigned_mekanik_id' => $record->assigned_mekanik_id,
                            ],
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    private static function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }
}
