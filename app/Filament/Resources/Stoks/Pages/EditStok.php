<?php

namespace App\Filament\Resources\Stoks\Pages;

use App\Filament\Resources\Stoks\StokResource;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;

class EditStok extends EditRecord
{
    protected static string $resource = StokResource::class;

    /** @var array<string, mixed> */
    private array $beforeData = [];

    /** @var array<string, mixed> */
    private array $afterData = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->beforeData = StokResource::auditData($this->record);
        $data['jumlah'] = $this->record->jumlah;
        $this->afterData = [
            'product_id' => $data['product_id'],
            'jumlah' => $data['jumlah'],
            'satuan' => $data['satuan'],
            'minimum_threshold' => (int) $data['minimum_threshold'],
        ];

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->beforeData === $this->afterData) {
            return;
        }

        app(AuditService::class)->record(
            'stok.updated',
            $this->record,
            $this->beforeData,
            $this->afterData,
        );
    }
}
