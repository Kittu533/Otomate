<?php

namespace App\Filament\Resources\ServiceReminderRules\Pages;

use App\Filament\Resources\ServiceReminderRules\ServiceReminderRuleResource;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;

class CreateServiceReminderRule extends CreateRecord
{
    protected static string $resource = ServiceReminderRuleResource::class;

    protected function afterCreate(): void
    {
        app(AuditService::class)->record(
            'service_reminder_rule.created',
            $this->record,
            [],
            ServiceReminderRuleResource::auditData($this->record),
        );
    }
}
