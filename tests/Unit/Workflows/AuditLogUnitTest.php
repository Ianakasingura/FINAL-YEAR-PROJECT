<?php

namespace Tests\Unit\Workflows;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_record_creates_entry_with_metadata()
    {
        $admin = User::factory()->create();

        $details = ['key' => 'value', 'status' => 'escalated'];

        AuditLog::record(
            $admin,
            'UNIT_TEST_ACTION',
            $admin, // Use the user itself as the entity for testing
            $details,
            '127.0.0.1',
            'TestBrowser/1.0'
        );

        $log = AuditLog::first();

        $this->assertNotNull($log);
        $this->assertEquals('UNIT_TEST_ACTION', $log->action);
        $this->assertEquals($admin->id, $log->user_id);
        $this->assertEquals(User::class, $log->entity_type);
        $this->assertEquals($admin->id, $log->entity_id);
        $this->assertEquals('127.0.0.1', $log->ip_address);
        $this->assertEquals('TestBrowser/1.0', $log->user_agent);
        $this->assertEquals($details, $log->details);
    }
}
