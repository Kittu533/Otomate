<?php

namespace App\Filament\Resources\Stoks\Pages;

use App\Filament\Resources\Stoks\StokResource;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;

class CreateStok extends CreateRecord
{
    protected static string $resource = StokResource::class;

    protected function afterCreate(): void
    {
        app(AuditService::class)->record(
            'stok.created',
            $this->record,
            [],
            StokResource::auditData($this->record),
        );
    }
}
