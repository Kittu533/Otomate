<?php

namespace App\Filament\Resources\ServiceReminderRules\Pages;

use App\Filament\Resources\ServiceReminderRules\ServiceReminderRuleResource;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;

class EditServiceReminderRule extends EditRecord
{
    protected static string $resource = ServiceReminderRuleResource::class;

    /** @var array<string, mixed> */
    private array $beforeData = [];

    /** @var array<string, mixed> */
    private array $afterData = [];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->beforeData = ServiceReminderRuleResource::auditData($this->record);
        $this->afterData = [
            'name' => $data['name'],
            'vehicle_type' => $data['vehicle_type'] ?? null,
            'days_interval' => $data['days_interval'] !== null ? (int) $data['days_interval'] : null,
            'km_interval' => $data['km_interval'] !== null ? (int) $data['km_interval'] : null,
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
            'service_reminder_rule.updated',
            $this->record,
            $this->beforeData,
            $this->afterData,
        );
    }
}
