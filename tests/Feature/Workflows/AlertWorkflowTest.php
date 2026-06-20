<?php

namespace Tests\Feature\Workflows;

use App\Models\IncidentCase;
use App\Models\KnownPerson;
use App\Models\RecognitionAlert;
use App\Models\RecognitionDetection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private RecognitionAlert $alert;
    private KnownPerson $suspect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->suspect = KnownPerson::create([
            'reference_number' => 'REF-12345',
            'full_name' => 'Target Suspect',
            'status' => 'active',
            'risk_level' => 'high',
            'face_template' => json_encode(array_fill(0, 512, 0.5)),
        ]);

        $detection = RecognitionDetection::create([
            'known_person_id' => $this->suspect->id,
            'score' => 0.95,
            'threshold' => 0.45,
            'matched' => true,
            'status' => 'alerted',
        ]);

        $this->alert = RecognitionAlert::create([
            'recognition_detection_id' => $detection->id,
            'known_person_id' => $this->suspect->id,
            'status' => RecognitionAlert::STATUS_NEW,
            'risk_level' => 'high',
            'message' => 'Test match detected.',
        ]);
    }

    public function test_alert_can_be_marked_as_useful()
    {
        $response = $this->actingAs($this->admin)->patch("/alerts/{$this->alert->id}/useful");

        $response->assertRedirect();
        $this->assertEquals(RecognitionAlert::STATUS_CONFIRMED, $this->alert->fresh()->status);
        $this->assertEquals($this->admin->id, $this->alert->fresh()->reviewed_by);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ALERT_MARKED_USEFUL',
            'entity_type' => RecognitionAlert::class,
            'entity_id' => $this->alert->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_alert_can_be_escalated_to_critical()
    {
        $response = $this->actingAs($this->admin)->patch("/alerts/{$this->alert->id}/escalate");

        $response->assertRedirect();
        
        // Check alert is escalated
        $this->assertEquals('critical', $this->alert->fresh()->risk_level);
        $this->assertEquals(RecognitionAlert::STATUS_REVIEWING, $this->alert->fresh()->status);
        
        // Check underlying suspect is also escalated
        $this->assertEquals('critical', $this->suspect->fresh()->risk_level);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ALERT_ESCALATED',
            'entity_type' => RecognitionAlert::class,
            'entity_id' => $this->alert->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_alert_can_be_reviewed_and_linked_to_case()
    {
        $incident = IncidentCase::create([
            'case_number' => 'CASE-001',
            'title' => 'Test Investigation',
            'status' => 'open',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->post("/alerts/{$this->alert->id}/review", [
            'status' => RecognitionAlert::STATUS_CONFIRMED,
            'incident_case_id' => $incident->id,
            'review_notes' => 'Match looks highly accurate based on visuals.',
        ]);

        $response->assertRedirect();

        $freshAlert = $this->alert->fresh();
        $this->assertEquals(RecognitionAlert::STATUS_CONFIRMED, $freshAlert->status);
        $this->assertEquals($incident->id, $freshAlert->incident_case_id);
        $this->assertEquals('Match looks highly accurate based on visuals.', $freshAlert->review_notes);
        $this->assertEquals($this->admin->id, $freshAlert->reviewed_by);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ALERT_REVIEWED',
            'entity_type' => RecognitionAlert::class,
            'entity_id' => $this->alert->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_alert_can_be_deleted()
    {
        $response = $this->actingAs($this->admin)->delete("/alerts/{$this->alert->id}");

        $response->assertRedirect();
        $this->assertModelMissing($this->alert);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ALERT_DELETED',
            'user_id' => $this->admin->id,
            // Cannot use entity_id checks reliably when soft-deletes are not used, but we check if action exists
        ]);
    }
}
