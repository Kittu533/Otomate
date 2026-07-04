<?php

namespace App\Filament\Resources\Kategoris\Pages;

use App\Filament\Resources\Kategoris\KategoriResource;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;

class CreateKategori extends CreateRecord
{
    protected static string $resource = KategoriResource::class;

    protected function afterCreate(): void
    {
        app(AuditService::class)->record(
            'kategori.created',
            $this->record,
            [],
            [
                'name' => $this->record->name,
                'tipe' => $this->record->tipe,
            ],
        );
    }
}
