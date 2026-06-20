<?php

namespace Tests\Unit\Workflows;

use App\Services\Biometric\BiometricService;
use Tests\TestCase;

class BiometricSimilarityUnitTest extends TestCase
{
    private BiometricService $service;

    protected function setUp(): void
    {
        parent::setUp();
        // BiometricService constructor currently doesn't require dependencies that affect math
        $this->service = new BiometricService();
    }

    public function test_identical_vectors_have_perfect_similarity()
    {
        // 512-d vector for template
        $templateVector = array_fill(0, 512, 0.5);
        $template = json_encode(['embeddings' => [$templateVector]]);

        // Probe matches template exactly
        $probe = array_fill(0, 512, 0.5);

        // Act
        $result = $this->service->matchTemplateEmbedding($template, $probe);

        // Assert
        // Identical vectors should have a cosine similarity of exactly 1.0
        // Because of float precision, it might be 0.9999999
        $this->assertGreaterThan(0.99, $result['score']);
        $this->assertTrue($result['matched']);
    }

    public function test_opposite_vectors_have_low_similarity()
    {
        // Vector A: positive values
        $templateVector = array_fill(0, 512, 0.5);
        $template = json_encode(['embeddings' => [$templateVector]]);

        // Vector B: negative values
        $probe = array_fill(0, 512, -0.5);

        // Act
        $result = $this->service->matchTemplateEmbedding($template, $probe);

        // Assert
        // Opposite vectors will have a cosine similarity of -1.0
        $this->assertLessThan(0.0, $result['score']);
        $this->assertFalse($result['matched']);
    }
}
