<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    /** @var array<string, mixed> */
    private array $beforeData = [];

    /** @var array<string, mixed> */
    private array $afterData = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->beforeData = ProductResource::auditData($this->record);
        $this->afterData = [
            'kategori_id' => $data['kategori_id'],
            'name' => $data['name'],
            'harga' => number_format((float) $data['harga'], 2, '.', ''),
            'satuan' => $data['satuan'],
            'tipe' => $data['tipe'],
        ];

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->beforeData === $this->afterData) {
            return;
        }

        app(AuditService::class)->record(
            'product.updated',
            $this->record,
            $this->beforeData,
            $this->afterData,
        );
    }
}
