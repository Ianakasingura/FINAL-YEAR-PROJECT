<?php

namespace Tests\Feature\Integration;

use App\Models\KnownPerson;
use App\Models\User;
use App\Services\Biometric\BiometricService;
use App\Services\Recognition\RecognitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Tests\TestCase;

class LiveCooldownCacheIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private KnownPerson $suspect;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        
        $this->suspect = KnownPerson::create([
            'reference_number' => 'CACHE-TEST',
            'full_name' => 'Cache Suspect',
            'status' => 'active',
            'face_template' => json_encode(array_fill(0, 512, 0.5)),
            'risk_level' => 'high',
        ]);
    }

    public function test_recognition_service_integrates_with_cache_to_prevent_duplicate_alerts()
    {
        // 1. Initially, cache is empty
        $cacheKey = "live_alert_cooldown_{$this->suspect->id}";
        $this->assertFalse(Cache::has($cacheKey));

        // Mock BiometricService to simulate a successful match
        $mockBiometricService = Mockery::mock(BiometricService::class);
        $mockBiometricService->shouldReceive('analyzeCapture')->times(2)->andReturn([
            'pose' => null, 'det_score' => 0.99, 'bbox' => [0, 0, 10, 10], 'quality' => null,
            'embedding' => array_fill(0, 512, 0.5),
            'faces' => [['index' => 0, 'bbox' => [0,0,10,10], 'det_score' => 0.99, 'embedding' => array_fill(0, 512, 0.5)]]
        ]);
        $mockBiometricService->shouldReceive('matchTemplateEmbedding')->times(2)->andReturn([
            'score' => 0.95, 'threshold' => 0.45, 'matched' => true, 'source' => 'known_person'
        ]);

        $service = new RecognitionService($mockBiometricService);

        // 2. Run first live frame analysis (Should trigger alert and set cache)
        $service->analyzeLiveFrame('fake-image-1', $this->admin);

        // Verify cache is now set
        $this->assertTrue(Cache::has($cacheKey));
        $this->assertDatabaseCount('recognition_alerts', 1);

        // 3. Run second live frame immediately (Cache should block duplicate alert insertion)
        $service->analyzeLiveFrame('fake-image-2', $this->admin);

        // Verify no second alert was created despite successful facial match
        $this->assertDatabaseCount('recognition_alerts', 1);
    }
}
