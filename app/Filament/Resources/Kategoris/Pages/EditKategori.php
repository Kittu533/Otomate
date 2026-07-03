<?php

namespace App\Filament\Resources\Kategoris\Pages;

use App\Filament\Resources\Kategoris\KategoriResource;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;

class EditKategori extends EditRecord
{
    protected static string $resource = KategoriResource::class;

    /** @var array<string, mixed> */
    private array $beforeData = [];

    /** @var array<string, mixed> */
    private array $afterData = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->beforeData = [
            'name' => $this->record->name,
            'tipe' => $this->record->tipe,
        ];

        $this->afterData = [
            'name' => $data['name'],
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
            'kategori.updated',
            $this->record,
            $this->beforeData,
            $this->afterData,
        );
    }
}
