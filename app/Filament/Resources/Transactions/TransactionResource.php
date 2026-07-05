<?php

namespace App\Filament\Resources\Transactions;

use App\Filament\Resources\Transactions\Pages\ListTransactions;
use App\Models\Transaction;
use App\Services\AuditService;
use App\Services\PaymentService;
use App\Services\StokService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'))
            ->columns([
                TextColumn::make('tanggal')
                    ->date(),
                TextColumn::make('tipe')
                    ->badge(),
                TextColumn::make('nominal')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('approval_status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending' => 'Menunggu Persetujuan',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state ?? '-',
                    }),
                TextColumn::make('keterangan')
                    ->wrap(),
                TextColumn::make('approval_reason')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->wrap(),
                IconColumn::make('is_void')
                    ->label('Dibatalkan')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('approve_expense')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (Transaction $record): bool => auth()->user()?->role === 'owner'
                        && $record->tipe === 'pengeluaran'
                        && $record->approval_status === 'pending')
                    ->action(function (Transaction $record): void {
                        $before = [
                            'approval_status' => $record->approval_status,
                            'approved_by' => $record->approved_by,
                            'approval_reason' => $record->approval_reason,
                        ];

                        $record->update([
                            'approval_status' => 'approved',
                            'approved_by' => auth()->id(),
                            'approval_reason' => null,
                            'approved_at' => now(),
                        ]);

                        app(AuditService::class)->record(
                            'transaction.approved',
                            $record,
                            $before,
                            [
                                'approval_status' => $record->approval_status,
                                'approved_by' => $record->approved_by,
                                'approval_reason' => $record->approval_reason,
                            ],
                        );
                    }),
                Action::make('reject_expense')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (Transaction $record): bool => auth()->user()?->role === 'owner'
                        && $record->tipe === 'pengeluaran'
                        && $record->approval_status === 'pending')
                    ->schema([
                        TextInput::make('approval_reason')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (Transaction $record, array $data): void {
                        $before = [
                            'approval_status' => $record->approval_status,
                            'approved_by' => $record->approved_by,
                            'approval_reason' => $record->approval_reason,
                        ];

                        $record->update([
                            'approval_status' => 'rejected',
                            'approved_by' => auth()->id(),
                            'approval_reason' => $data['approval_reason'],
                            'approved_at' => now(),
                        ]);

                        app(AuditService::class)->record(
                            'transaction.rejected',
                            $record,
                            $before,
                            [
                                'approval_status' => $record->approval_status,
                                'approved_by' => $record->approved_by,
                                'approval_reason' => $record->approval_reason,
                            ],
                        );
                    }),
                Action::make('void')
                    ->label('Batalkan')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before')
                    ->schema([
                        TextInput::make('void_reason')
                            ->required()
                            ->rules([
                                fn (Transaction $record): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                                    if ($record->is_void) {
                                        $fail('Transaksi ini sudah dibatalkan.');
                                    }
                                },
                            ])
                            ->maxLength(500),
                    ])
                    ->action(function (Transaction $record, array $data): void {
                        $before = [
                            'is_void' => $record->is_void,
                            'void_reason' => $record->void_reason,
                        ];

                        $transaction = app(PaymentService::class)->void(
                            $record,
                            $data['void_reason'],
                            app(StokService::class),
                        );

                        app(AuditService::class)->record(
                            'transaction.voided',
                            $transaction,
                            $before,
                            [
                                'is_void' => $transaction->is_void,
                                'void_reason' => $transaction->void_reason,
                            ],
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTransactions::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return static::isAdminOrOwner();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    private static function isAdminOrOwner(): bool
    {
        return in_array(auth()->user()?->role, ['admin', 'owner'], true);
    }
}
