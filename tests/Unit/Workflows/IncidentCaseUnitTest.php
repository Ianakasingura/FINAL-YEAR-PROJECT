<?php

namespace Tests\Unit\Workflows;

use App\Models\IncidentCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentCaseUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_incident_case_constants_and_creation()
    {
        $this->assertEquals('open', IncidentCase::STATUS_OPEN);
        $this->assertEquals('closed', IncidentCase::STATUS_CLOSED);

        $admin = User::factory()->create();

        $case = IncidentCase::create([
            'case_number' => 'TEST-CASE-123',
            'title' => 'Test Investigation Case',
            'status' => IncidentCase::STATUS_OPEN,
            'created_by' => $admin->id,
        ]);

        $this->assertInstanceOf(IncidentCase::class, $case);
        $this->assertEquals('TEST-CASE-123', $case->case_number);
        $this->assertEquals(IncidentCase::STATUS_OPEN, $case->status);
    }
}
