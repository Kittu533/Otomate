<?php

namespace App\Filament\Resources\ServiceReminders;

use App\Filament\Resources\ServiceReminders\Pages\ListServiceReminders;
use App\Models\ServiceReminder;
use App\Services\AuditService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ServiceReminderResource extends Resource
{
    protected static ?string $model = ServiceReminder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBell;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['customer', 'kendaraan', 'rule'])->latest('id'))
            ->columns([
                TextColumn::make('recommended_date')->date(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('kendaraan.plat_nomor')->label('Plat')->searchable(),
                TextColumn::make('rule.name')->label('Aturan'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'sent' => 'Terkirim',
                        'failed' => 'Gagal',
                        default => $state ?? '-',
                    }),
                TextColumn::make('message')->wrap(),
            ])
            ->recordActions([
                Action::make('mark_sent')
                    ->label('Tandai Terkirim')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (ServiceReminder $record): bool => in_array($record->status, ['pending', 'failed'], true))
                    ->action(function (ServiceReminder $record): void {
                        $before = [
                            'status' => $record->status,
                            'sent_at' => $record->sent_at?->toDateTimeString(),
                        ];

                        $record->update([
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);

                        app(AuditService::class)->record(
                            'service_reminder.sent',
                            $record,
                            $before,
                            [
                                'status' => $record->status,
                                'sent_at' => $record->sent_at?->toDateTimeString(),
                            ],
                        );
                    }),
                Action::make('mark_failed')
                    ->label('Tandai Gagal')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (ServiceReminder $record): bool => in_array($record->status, ['pending', 'sent'], true))
                    ->action(function (ServiceReminder $record): void {
                        $before = [
                            'status' => $record->status,
                            'sent_at' => $record->sent_at?->toDateTimeString(),
                        ];

                        $record->update([
                            'status' => 'failed',
                        ]);

                        app(AuditService::class)->record(
                            'service_reminder.failed',
                            $record,
                            $before,
                            [
                                'status' => $record->status,
                                'sent_at' => $record->sent_at?->toDateTimeString(),
                            ],
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceReminders::route('/'),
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
