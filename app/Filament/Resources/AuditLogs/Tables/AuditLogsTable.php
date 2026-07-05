<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('action')
                    ->label('Aksi')
                    ->searchable(),
                TextColumn::make('actor.name')
                    ->label('Pelaku')
                    ->placeholder('-'),
                TextColumn::make('subject_type')
                    ->label('Jenis')
                    ->placeholder('-'),
                TextColumn::make('subject_id')
                    ->label('ID')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat Detail')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->iconPosition('before'),
            ])
            ->toolbarActions([]);
    }
}
