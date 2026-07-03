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
                TextEntry::make('action'),
                TextEntry::make('actor.name')
                    ->label('Actor')
                    ->default('-'),
                TextEntry::make('subject_type')
                    ->default('-'),
                TextEntry::make('subject_id')
                    ->default('-'),
                TextEntry::make('ip_address')
                    ->default('-'),
                TextEntry::make('user_agent')
                    ->default('-')
                    ->columnSpanFull(),
                KeyValueEntry::make('before_data')
                    ->label('Before')
                    ->columnSpanFull(),
                KeyValueEntry::make('after_data')
                    ->label('After')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime(),
            ]);
    }
}
