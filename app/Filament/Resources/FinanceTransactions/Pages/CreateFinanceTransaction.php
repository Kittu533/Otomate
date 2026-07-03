<?php

namespace App\Filament\Resources\FinanceTransactions\Pages;

use App\Filament\Resources\FinanceTransactions\FinanceTransactionResource;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;

class CreateFinanceTransaction extends CreateRecord
{
    protected static string $resource = FinanceTransactionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['approval_status'] = \App\Models\Transaction::requiresOwnerApproval($data['tipe'], $data['nominal'])
            ? 'pending'
            : 'approved';
        $data['approved_at'] = $data['approval_status'] === 'approved' ? now() : null;

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditService::class)->record(
            'transaction.created',
            $this->record,
            [],
            [
                'tipe' => $this->record->tipe,
                'nominal' => number_format((float) $this->record->nominal, 2, '.', ''),
                'keterangan' => $this->record->keterangan,
                'tanggal' => $this->record->tanggal?->toDateString(),
                'approval_status' => $this->record->approval_status,
            ],
        );
    }
}
