<?php

namespace Tests\Feature\Workflows;

use App\Models\KnownPerson;
use App\Models\User;
use App\Services\Biometric\BiometricService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class LiveRecognitionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private KnownPerson $suspect;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->suspect = KnownPerson::create([
            'reference_number' => 'LIVE-TARGET',
            'full_name' => 'Live Target Suspect',
            'status' => 'active',
            'face_template' => json_encode(array_fill(0, 512, 0.5)),
            'risk_level' => 'high',
        ]);
    }

    public function test_live_frame_match_creates_detection_and_alert()
    {
        $mockBiometricService = Mockery::mock(BiometricService::class);
        
        // Analyze capture returns the frame with extracted embeddings
        $mockBiometricService->shouldReceive('analyzeCapture')
            ->once()
            ->andReturn([
                'pose' => ['yaw' => 0, 'pitch' => 0, 'roll' => 0],
                'det_score' => 0.99,
                'bbox' => [0, 0, 100, 100],
                'embedding' => array_fill(0, 512, 0.5),
                'quality' => [],
                'faces' => [
                    [
                        'index' => 0,
                        'bbox' => [0, 0, 100, 100],
                        'det_score' => 0.99,
                        'pose' => ['yaw' => 0, 'pitch' => 0, 'roll' => 0],
                        'quality' => [],
                        'embedding' => array_fill(0, 512, 0.5),
                    ]
                ]
            ]);

        // Then we match against the template
        $mockBiometricService->shouldReceive('matchTemplateEmbedding')
            ->once()
            ->andReturn([
                'score' => 0.95,
                'threshold' => 0.45,
                'matched' => true,
                'source' => 'known_person',
            ]);

        $this->app->instance(BiometricService::class, $mockBiometricService);

        $response = $this->actingAs($this->admin)->postJson('/recognition/live-frame', [
            'image' => 'data:image/jpeg;base64,' . base64_encode('fake-image-data'),
        ]);

        $response->assertOk();
        $data = $response->json();
        
        $this->assertTrue($data['ok']);
        $this->assertNotEmpty($data['matches']);
        
        $this->assertDatabaseHas('recognition_detections', [
            'known_person_id' => $this->suspect->id,
            'matched' => true,
        ]);

        $this->assertDatabaseHas('recognition_alerts', [
            'known_person_id' => $this->suspect->id,
            'status' => 'new',
            'risk_level' => 'high',
        ]);

        // Ensure cooldown cache is set
        $this->assertTrue(Cache::has("live_alert_cooldown_{$this->suspect->id}"));
    }

    public function test_live_frame_avoids_spamming_alerts_within_cooldown()
    {
        Cache::put("live_alert_cooldown_{$this->suspect->id}", true, 30);

        $mockBiometricService = Mockery::mock(BiometricService::class);
        $mockBiometricService->shouldReceive('analyzeCapture')
            ->once()
            ->andReturn([
                'pose' => ['yaw' => 0, 'pitch' => 0, 'roll' => 0],
                'det_score' => 0.99,
                'bbox' => [0, 0, 100, 100],
                'embedding' => array_fill(0, 512, 0.5),
                'quality' => [],
                'faces' => [
                    [
                        'index' => 0,
                        'bbox' => [0, 0, 100, 100],
                        'det_score' => 0.99,
                        'pose' => ['yaw' => 0, 'pitch' => 0, 'roll' => 0],
                        'quality' => [],
                        'embedding' => array_fill(0, 512, 0.5),
                    ]
                ]
            ]);

        $mockBiometricService->shouldReceive('matchTemplateEmbedding')
            ->once()
            ->andReturn([
                'score' => 0.95,
                'threshold' => 0.45,
                'matched' => true,
                'source' => 'known_person',
            ]);

        $this->app->instance(BiometricService::class, $mockBiometricService);

        $response = $this->actingAs($this->admin)->postJson('/recognition/live-frame', [
            'image' => 'data:image/jpeg;base64,' . base64_encode('fake-image-data-2'),
        ]);

        $response->assertOk();

        // Ensure NO new detection or alert was created (because it was cached)
        $this->assertDatabaseCount('recognition_detections', 0);
        $this->assertDatabaseCount('recognition_alerts', 0);
    }
}
