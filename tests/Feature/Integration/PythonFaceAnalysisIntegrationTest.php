<?php

namespace Tests\Feature\Integration;

use App\Services\Biometric\BiometricService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PythonFaceAnalysisIntegrationTest extends TestCase
{
    private BiometricService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BiometricService();
    }

    public function test_analyze_capture_integrates_with_python_service()
    {
        // We simulate the exact JSON response that the Python FastAPI microservice returns
        Http::fake([
            '*/analyze' => Http::response([
                'pose' => ['yaw' => 0.1, 'pitch' => -0.2, 'roll' => 0.05],
                'det_score' => 0.99,
                'bbox' => [10.5, 20.0, 110.5, 120.0],
                'quality' => ['sharpness' => 0.8],
                'embedding' => array_fill(0, 512, 0.5),
                'faces' => [
                    [
                        'index' => 0,
                        'bbox' => [10.5, 20.0, 110.5, 120.0],
                        'det_score' => 0.99,
                        'pose' => ['yaw' => 0.1, 'pitch' => -0.2, 'roll' => 0.05],
                        'quality' => ['sharpness' => 0.8],
                        'embedding' => array_fill(0, 512, 0.5),
                    ]
                ],
                'message' => 'Face analyzed successfully'
            ], 200)
        ]);

        $result = $this->service->analyzeCapture('fake-image-payload', 'verify', true);

        // Verify the integration mapped the HTTP response into PHP arrays correctly
        $this->assertIsArray($result);
        $this->assertEquals(0.99, $result['det_score']);
        $this->assertIsArray($result['embedding']);
        $this->assertCount(512, $result['embedding']); // Normalization maintains size
        $this->assertEquals('Face analyzed successfully', $result['message']);
        
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/analyze') &&
                   $request['mode'] === 'verify' &&
                   $request['include_embedding'] === true;
        });
    }
}
