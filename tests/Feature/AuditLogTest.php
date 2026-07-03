<?php

namespace Tests\Feature;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_service_records_sanitized_payload_with_request_context(): void
    {
        Route::post('/_test/audit-log', function (AuditService $auditService) {
            $subject = User::factory()->create([
                'email' => 'subject@example.test',
                'role' => 'customer',
            ]);

            $auditService->record(
                'user.updated',
                $subject,
                [
                    'name' => 'Before Name',
                    'password' => 'hidden',
                    'meta' => [
                        'api_token' => 'hidden',
                        'phone' => '08123',
                    ],
                ],
                [
                    'name' => 'After Name',
                    'password_confirmation' => 'hidden',
                    'settings' => [
                        'private_key' => 'hidden',
                        'timezone' => 'Asia/Jakarta',
                    ],
                ],
            );

            return response()->noContent();
        });

        $admin = User::factory()->create([
            'email' => 'admin-audit@example.test',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeaders(['User-Agent' => 'AuditLogTest/1.0'])
            ->post('/_test/audit-log')
            ->assertNoContent();

        $audit = AuditLog::query()->firstOrFail();

        $this->assertSame($admin->id, $audit->actor_user_id);
        $this->assertSame('user.updated', $audit->action);
        $this->assertSame('User', $audit->subject_type);
        $this->assertSame('203.0.113.10', $audit->ip_address);
        $this->assertSame('AuditLogTest/1.0', $audit->user_agent);
        $this->assertSame('Before Name', $audit->before_data['name']);
        $this->assertArrayNotHasKey('password', $audit->before_data);
        $this->assertArrayNotHasKey('api_token', $audit->before_data['meta']);
        $this->assertSame('08123', $audit->before_data['meta']['phone']);
        $this->assertSame('After Name', $audit->after_data['name']);
        $this->assertArrayNotHasKey('password_confirmation', $audit->after_data);
        $this->assertArrayNotHasKey('private_key', $audit->after_data['settings']);
        $this->assertSame('Asia/Jakarta', $audit->after_data['settings']['timezone']);
    }

    public function test_admin_can_access_audit_log_resource(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        AuditLog::create([
            'actor_user_id' => $admin->id,
            'action' => 'audit.viewed',
        ]);

        $this->actingAs($admin)
            ->get(AuditLogResource::getUrl('index'))
            ->assertOk();
    }

    public function test_mekanik_cannot_access_audit_log_resource(): void
    {
        $mekanik = User::factory()->create([
            'role' => 'mekanik',
            'is_active' => true,
        ]);

        $this->actingAs($mekanik)
            ->get('/admin/audit-logs')
            ->assertForbidden();
    }
}
