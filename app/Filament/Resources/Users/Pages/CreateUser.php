<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AuditService;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        app(AuditService::class)->record(
            'user.created',
            $this->record,
            [],
            [
                'name' => $this->record->name,
                'email' => $this->record->email,
                'phone' => $this->record->phone,
                'role' => $this->record->role,
                'is_active' => $this->record->is_active,
                'password' => true,
                'password_confirmation' => true,
            ],
        );
    }
}
