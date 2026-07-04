<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AuditService;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var array<string, mixed> */
    private array $beforeData = [];

    /** @var array<string, mixed> */
    private array $afterData = [];

    private bool $didDisable = false;

    private bool $didResetPassword = false;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->beforeData = $this->auditData($this->record);
        $this->afterData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'],
            'is_active' => (bool) $data['is_active'],
            'password' => $data['password'] ?? null,
            'password_confirmation' => $data['password_confirmation'] ?? null,
        ];
        $this->didDisable = $this->record->is_active && ! $data['is_active'];
        $this->didResetPassword = filled($data['password'] ?? null);

        return $data;
    }

    protected function afterSave(): void
    {
        $auditService = app(AuditService::class);

        if ($this->beforeData !== $this->auditData($this->record)) {
            $auditService->record('user.updated', $this->record, $this->beforeData, $this->afterData);
        }

        if ($this->didDisable) {
            $auditService->record(
                'user.disabled',
                $this->record,
                ['is_active' => true],
                ['is_active' => false],
            );
        }

        if ($this->didResetPassword) {
            $auditService->record(
                'user.password_reset',
                $this->record,
                [],
                [
                    'password' => true,
                    'password_confirmation' => true,
                ],
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditData(object $record): array
    {
        return [
            'name' => $record->name,
            'email' => $record->email,
            'phone' => $record->phone,
            'role' => $record->role,
            'is_active' => (bool) $record->is_active,
        ];
    }
}
