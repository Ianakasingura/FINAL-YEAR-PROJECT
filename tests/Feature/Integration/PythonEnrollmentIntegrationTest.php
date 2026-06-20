<?php

namespace Tests\Feature\Integration;

use App\Services\Biometric\BiometricService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PythonEnrollmentIntegrationTest extends TestCase
{
    private BiometricService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BiometricService();
        
        // Ensure demo mode is off for this test to actually test the HTTP layer
        config(['biometric.demo_accept_any' => false]);
    }

    public function test_create_template_integrates_with_python_service()
    {
        // Mock a successful 512-d template generation from the Python microservice
        $fakeTemplate = ['embeddings' => [array_fill(0, 512, 0.5)]];
        
        Http::fake([
            '*/enroll' => Http::response([
                'template' => $fakeTemplate
            ], 200)
        ]);

        $images = ['img1', 'img2', 'img3', 'img4', 'img5'];
        
        $result = $this->service->createTemplate($images);

        // Verify the template string is correctly JSON encoded from the HTTP response
        $this->assertIsString($result);
        $decoded = json_decode($result, true);
        $this->assertArrayHasKey('embeddings', $decoded);
        
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/enroll') &&
                   count($request['images']) === 5;
        });
    }

    public function test_python_timeout_throws_runtime_exception()
    {
        // Simulate a cURL timeout exception (e.g. cURL error 28)
        Http::fake([
            '*/enroll' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
            }
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/timed out/i');

        $this->service->createTemplate(['img1']);
    }
}
