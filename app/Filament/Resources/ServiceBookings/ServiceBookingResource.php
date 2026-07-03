<?php

namespace App\Filament\Resources\ServiceBookings;

use App\Filament\Resources\ServiceBookings\Pages\ListServiceBookings;
use App\Models\Service;
use App\Models\ServiceBooking;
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

class ServiceBookingResource extends Resource
{
    protected static ?string $model = ServiceBooking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['customer', 'kendaraan'])->latest('id'))
            ->columns([
                TextColumn::make('preferred_date')->date(),
                TextColumn::make('preferred_time'),
                TextColumn::make('customer.name')->label('Customer')->searchable(),
                TextColumn::make('kendaraan.plat_nomor')->label('Plat')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('service_id')->label('Service ID'),
                TextColumn::make('complaint')->wrap(),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->visible(fn (ServiceBooking $record): bool => $record->status === 'requested')
                    ->action(function (ServiceBooking $record): void {
                        $before = ['status' => $record->status];
                        $record->update(['status' => 'confirmed']);

                        app(AuditService::class)->record(
                            'service_booking.confirmed',
                            $record,
                            $before,
                            ['status' => $record->status],
                        );
                    }),
                Action::make('reject')
                    ->visible(fn (ServiceBooking $record): bool => in_array($record->status, ['requested', 'confirmed'], true))
                    ->action(function (ServiceBooking $record): void {
                        $before = ['status' => $record->status];
                        $record->update(['status' => 'rejected']);

                        app(AuditService::class)->record(
                            'service_booking.rejected',
                            $record,
                            $before,
                            ['status' => $record->status],
                        );
                    }),
                Action::make('convert_to_service')
                    ->label('Convert')
                    ->visible(fn (ServiceBooking $record): bool => $record->status === 'confirmed' && $record->service_id === null)
                    ->schema([
                        Select::make('assigned_mekanik_id')
                            ->label('Mekanik')
                            ->required()
                            ->options(User::query()->where('role', 'mekanik')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->rules([
                                Rule::exists('users', 'id')->where('role', 'mekanik')->where('is_active', true),
                            ]),
                    ])
                    ->action(function (ServiceBooking $record, array $data): void {
                        $record->loadMissing('kendaraan');

                        $service = Service::create([
                            'kendaraan_id' => $record->kendaraan_id,
                            'mekanik_id' => (int) $data['assigned_mekanik_id'],
                            'assigned_mekanik_id' => (int) $data['assigned_mekanik_id'],
                            'tanggal' => $record->preferred_date,
                            'keluhan' => $record->complaint,
                            'status' => 'draft',
                            'operational_status' => 'queued',
                            'odometer_saat_service' => $record->kendaraan?->odometer_terakhir,
                            'total_biaya' => 0,
                        ]);

                        $before = [
                            'status' => $record->status,
                            'service_id' => $record->service_id,
                        ];

                        $record->update([
                            'status' => 'converted',
                            'service_id' => $service->id,
                        ]);

                        app(AuditService::class)->record(
                            'service_booking.converted',
                            $record,
                            $before,
                            [
                                'status' => $record->status,
                                'service_id' => $record->service_id,
                            ],
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceBookings::route('/'),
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
