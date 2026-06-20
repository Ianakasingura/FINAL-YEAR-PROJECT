<?php

namespace Tests\Feature\Workflows;

use App\Models\KnownPerson;
use App\Models\User;
use App\Services\Biometric\BiometricService;
use App\Services\Biometric\ImageStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class EnrollmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_valid_enrollment_payload_creates_person_and_images()
    {
        $mockBiometricService = Mockery::mock(BiometricService::class);
        $mockBiometricService->shouldReceive('createTemplate')
            ->once()
            ->andReturn(json_encode(array_fill(0, 512, 0.5)));

        $mockStorageService = Mockery::mock(ImageStorageService::class);
        $mockStorageService->shouldReceive('storeCapture')
            ->times(5)
            ->andReturn('fake/path/image.jpg');

        $this->app->instance(BiometricService::class, $mockBiometricService);
        $this->app->instance(ImageStorageService::class, $mockStorageService);

        // Create 5 valid base64 strings to satisfy required_enrollment_images = 5
        $faceImages = json_encode([
            'data:image/jpeg;base64,1',
            'data:image/jpeg;base64,2',
            'data:image/jpeg;base64,3',
            'data:image/jpeg;base64,4',
            'data:image/jpeg;base64,5',
        ]);

        $response = $this->actingAs($this->admin)->post('/enrollment', [
            'reference_number' => 'ENROLL-123',
            'full_name' => 'Enrollment Target',
            'date_of_birth' => '1990-01-01',
            'sex' => 'male',
            'nationality' => 'Ugandan',
            'phone' => '0700000000',
            'national_id' => 'CM1234567890',
            'face_images' => $faceImages,
        ]);

        $response->assertRedirect('/enrollment');
        $response->assertSessionHas('status');

        $person = KnownPerson::where('reference_number', 'ENROLL-123')->first();
        $this->assertNotNull($person);
        $this->assertEquals('Enrollment Target', $person->full_name);

        $this->assertDatabaseCount('person_face_images', 5);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'PROFILE_ENROLLED',
            'entity_type' => KnownPerson::class,
            'entity_id' => $person->id,
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_enrollment_fails_with_insufficient_images()
    {
        // Provide only 3 images instead of 5
        $faceImages = json_encode([
            'data:image/jpeg;base64,1',
            'data:image/jpeg;base64,2',
            'data:image/jpeg;base64,3',
        ]);

        $response = $this->actingAs($this->admin)->post('/enrollment', [
            'reference_number' => 'ENROLL-456',
            'full_name' => 'Insufficient Target',
            'date_of_birth' => '1990-01-01',
            'sex' => 'male',
            'nationality' => 'Ugandan',
            'phone' => '0700000000',
            'national_id' => 'CM0987654321',
            'face_images' => $faceImages,
        ]);

        $response->assertSessionHasErrors(['face_images']);
        $this->assertDatabaseCount('known_persons', 0);
    }
}
