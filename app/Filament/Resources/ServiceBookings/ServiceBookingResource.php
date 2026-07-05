<?php

namespace App\Filament\Resources\ServiceBookings;

use App\Filament\Resources\ServiceBookings\Pages\ListServiceBookings;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ServiceBookingSlotService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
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
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('kendaraan.plat_nomor')->label('Plat')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => \App\Support\UiLabel::bookingStatus($state)),
                TextColumn::make('service_id')->label('ID Servis'),
                TextColumn::make('complaint')->wrap(),
            ])
            ->recordActions([
                Action::make('confirm')
                    ->label('Konfirmasi')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (ServiceBooking $record): bool => $record->status === 'requested')
                    ->schema([
                        Textarea::make('review_note')
                            ->label('Catatan Tinjauan')
                            ->required(),
                    ])
                    ->action(function (ServiceBooking $record, array $data): void {
                        $slotService = app(ServiceBookingSlotService::class);

                        Cache::lock($slotService->lockKey(
                            $record->preferred_date?->toDateString() ?? '',
                            $record->preferred_time,
                        ), 10)->block(5, function () use ($data, $record, $slotService): void {
                            DB::transaction(function () use ($data, $record, $slotService): void {
                                $booking = ServiceBooking::query()
                                    ->lockForUpdate()
                                    ->findOrFail($record->getKey());

                                if ($booking->status !== 'requested') {
                                    throw ValidationException::withMessages([
                                        'review_note' => 'Booking ini sudah tidak bisa dikonfirmasi.',
                                    ]);
                                }

                                if ($slotService->occupiedCount(
                                    $booking->preferred_date?->toDateString() ?? '',
                                    $booking->preferred_time,
                                ) > $slotService->slotCapacity()) {
                                    throw ValidationException::withMessages([
                                        'review_note' => 'Slot booking sudah penuh.',
                                    ]);
                                }

                                $before = [
                                    'status' => $booking->status,
                                    'reviewed_by' => $booking->reviewed_by,
                                    'reviewed_at' => static::formatAuditTimestamp($booking->reviewed_at),
                                    'review_note' => $booking->review_note,
                                    'confirmed_capacity_snapshot' => $booking->confirmed_capacity_snapshot,
                                ];

                                $booking->update([
                                    'status' => 'confirmed',
                                    'reviewed_by' => auth()->id(),
                                    'reviewed_at' => now(),
                                    'review_note' => $data['review_note'],
                                    'confirmed_capacity_snapshot' => $slotService->slotCapacity(),
                                ]);

                                app(AuditService::class)->record(
                                    'service_booking.confirmed',
                                    $booking,
                                    $before,
                                    [
                                        'status' => $booking->status,
                                        'reviewed_by' => $booking->reviewed_by,
                                        'reviewed_at' => $booking->reviewed_at?->toDateTimeString(),
                                        'review_note' => $booking->review_note,
                                        'confirmed_capacity_snapshot' => $booking->confirmed_capacity_snapshot,
                                    ],
                                );
                            });
                        });
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (ServiceBooking $record): bool => in_array($record->status, ['requested', 'confirmed'], true))
                    ->schema([
                        Textarea::make('review_note')
                            ->label('Catatan Tinjauan')
                            ->required(),
                    ])
                    ->action(function (ServiceBooking $record, array $data): void {
                        DB::transaction(function () use ($data, $record): void {
                            $booking = ServiceBooking::query()
                                ->lockForUpdate()
                                ->findOrFail($record->getKey());

                            if (! in_array($booking->status, ['requested', 'confirmed'], true)) {
                                throw ValidationException::withMessages([
                                    'review_note' => 'Booking ini sudah tidak bisa ditolak.',
                                ]);
                            }

                            $before = [
                                'status' => $booking->status,
                                'reviewed_by' => $booking->reviewed_by,
                                'reviewed_at' => static::formatAuditTimestamp($booking->reviewed_at),
                                'review_note' => $booking->review_note,
                            ];

                            $booking->update([
                                'status' => 'rejected',
                                'reviewed_by' => auth()->id(),
                                'reviewed_at' => now(),
                                'review_note' => $data['review_note'],
                            ]);

                            app(AuditService::class)->record(
                                'service_booking.rejected',
                                $booking,
                                $before,
                                [
                                    'status' => $booking->status,
                                    'reviewed_by' => $booking->reviewed_by,
                                    'reviewed_at' => $booking->reviewed_at?->toDateTimeString(),
                                    'review_note' => $booking->review_note,
                                ],
                            );
                        });
                    }),
                Action::make('assign')
                    ->label('Tugaskan')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->color('primary')
                    ->button()
                    ->iconPosition('before')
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
                        DB::transaction(function () use ($data, $record): void {
                            $assignedMekanikId = (int) $data['assigned_mekanik_id'];
                            $booking = ServiceBooking::query()
                                ->with('kendaraan')
                                ->lockForUpdate()
                                ->findOrFail($record->getKey());

                            if ($booking->status !== 'confirmed' || $booking->service_id !== null) {
                                throw ValidationException::withMessages([
                                    'assigned_mekanik_id' => 'Booking ini sudah tidak bisa ditugaskan.',
                                ]);
                            }

                            $mekanikIsAssignable = User::query()
                                ->whereKey($assignedMekanikId)
                                ->where('role', 'mekanik')
                                ->where('is_active', true)
                                ->exists();

                            if (! $mekanikIsAssignable) {
                                throw ValidationException::withMessages([
                                    'assigned_mekanik_id' => 'Mekanik tidak lagi aktif atau tidak valid untuk penugasan.',
                                ]);
                            }

                            $service = Service::create([
                                'kendaraan_id' => $booking->kendaraan_id,
                                'mekanik_id' => $assignedMekanikId,
                                'assigned_mekanik_id' => $assignedMekanikId,
                                'tanggal' => $booking->preferred_date,
                                'keluhan' => $booking->complaint,
                                'status' => 'submitted',
                                'operational_status' => 'queued',
                                'odometer_saat_service' => $booking->kendaraan?->odometer_terakhir,
                                'total_biaya' => 0,
                            ]);

                            app(AuditService::class)->record(
                                'service.submitted',
                                $service,
                                [],
                                [
                                    'kendaraan_id' => $service->kendaraan_id,
                                    'mekanik_id' => $service->mekanik_id,
                                    'assigned_mekanik_id' => $service->assigned_mekanik_id,
                                    'status' => $service->status,
                                    'operational_status' => $service->operational_status,
                                    'odometer_saat_service' => $service->odometer_saat_service,
                                    'total_biaya' => number_format((float) $service->total_biaya, 2, '.', ''),
                                ],
                            );

                            $before = [
                                'status' => $booking->status,
                                'assigned_mekanik_id' => $booking->assigned_mekanik_id,
                                'service_id' => $booking->service_id,
                            ];

                            $booking->update([
                                'status' => 'assigned',
                                'assigned_mekanik_id' => $assignedMekanikId,
                                'service_id' => $service->id,
                            ]);

                            app(AuditService::class)->record(
                                'service_booking.assigned',
                                $booking,
                                $before,
                                [
                                    'status' => $booking->status,
                                    'assigned_mekanik_id' => $booking->assigned_mekanik_id,
                                    'service_id' => $booking->service_id,
                                ],
                            );
                        });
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

    private static function formatAuditTimestamp(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value->toDateTimeString();
    }
}
