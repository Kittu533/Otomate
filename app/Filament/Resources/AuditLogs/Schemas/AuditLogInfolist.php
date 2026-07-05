<?php

namespace App\Filament\Resources\AuditLogs\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AuditLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('action')
                    ->label('Aksi'),
                TextEntry::make('actor.name')
                    ->label('Pelaku')
                    ->default('-'),
                TextEntry::make('subject_type')
                    ->label('Jenis')
                    ->default('-'),
                TextEntry::make('subject_id')
                    ->label('ID')
                    ->default('-'),
                TextEntry::make('ip_address')
                    ->label('IP')
                    ->default('-'),
                TextEntry::make('user_agent')
                    ->label('Perangkat')
                    ->default('-')
                    ->columnSpanFull(),
                KeyValueEntry::make('before_data')
                    ->label('Sebelum')
                    ->columnSpanFull(),
                KeyValueEntry::make('after_data')
                    ->label('Sesudah')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->label('Waktu')
                    ->dateTime(),
            ]);
    }
}
