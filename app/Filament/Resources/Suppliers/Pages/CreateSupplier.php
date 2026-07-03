<?php

namespace App\Filament\Resources\Suppliers\Pages;

use App\Filament\Resources\Suppliers\SupplierResource;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplier extends CreateRecord
{
    protected static string $resource = SupplierResource::class;

    protected function afterCreate(): void
    {
        app(AuditService::class)->record(
            'supplier.created',
            $this->record,
            [],
            SupplierResource::auditData($this->record),
        );
    }
}
