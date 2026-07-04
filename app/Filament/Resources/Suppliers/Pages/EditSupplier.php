<?php

namespace App\Filament\Resources\Suppliers\Pages;

use App\Filament\Resources\Suppliers\SupplierResource;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;

class EditSupplier extends EditRecord
{
    protected static string $resource = SupplierResource::class;

    /** @var array<string, mixed> */
    private array $beforeData = [];

    /** @var array<string, mixed> */
    private array $afterData = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->beforeData = SupplierResource::auditData($this->record);
        $this->afterData = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->beforeData === $this->afterData) {
            return;
        }

        app(AuditService::class)->record(
            'supplier.updated',
            $this->record,
            $this->beforeData,
            $this->afterData,
        );
    }
}
