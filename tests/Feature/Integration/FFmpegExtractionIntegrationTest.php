<?php

namespace Tests\Feature\Integration;

use App\Models\User;
use App\Services\Biometric\BiometricService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class FFmpegExtractionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        
        // Create a known person so runImageBatch doesn't fail on "empty watchlist"
        \App\Models\KnownPerson::create([
            'reference_number' => 'FFMPEG-TEST',
            'full_name' => 'FFmpeg Test',
            'status' => 'active',
            'face_template' => json_encode(array_fill(0, 512, 0.5)),
        ]);
    }

    public function test_controller_integrates_with_ffmpeg_process()
    {
        // Mock FFmpeg process failure to trigger the fallback demo frame extraction logic natively
        Process::fake([
            '*' => Process::result(output: '', errorOutput: 'Fake FFmpeg error to trigger fallback', exitCode: 1)
        ]);

        // Mock BiometricService to bypass Python HTTP call during this OS-integration test
        $mockBiometricService = Mockery::mock(BiometricService::class);
        $mockBiometricService->shouldReceive('matchTemplate')->once()->andReturn([
            'score' => 0.88,
            'threshold' => 0.45,
            'matched' => true,
            'source' => 'known_person',
            'per_probe_scores' => [0.88],
            'processed_images' => 1,
            'strong_matches' => 1,
            'required_strong_matches' => 1,
        ]);
        $this->app->instance(BiometricService::class, $mockBiometricService);

        // Upload a fake video
        $video = UploadedFile::fake()->create('evidence.mp4', 1000, 'video/mp4');

        $response = $this->actingAs($this->admin)->postJson('/recognition/search', [
            'type' => 'video',
            'file' => $video,
            'extraction_rate' => '1',
        ]);

        $response->assertOk();
        $this->assertTrue($response->json('success'));
        
        // Process::assertRan verifies that PHP successfully instructed the OS to run the ffmpeg binary
        Process::assertRan(function ($process, $result) {
            $commandString = is_array($process->command) ? implode(' ', $process->command) : $process->command;
            return str_contains($commandString, 'ffmpeg');
        });

        // Verify FootageSource database record tracks this integration
        $this->assertDatabaseHas('footage_sources', [
            'source_type' => 'video_search',
            'status' => 'processed',
        ]);
    }
}
