<?php

namespace App\Services\Biometric;

use App\Models\EnrollmentProfile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class BiometricService
{
    /**
     * @return array{
     *   pose: array<string,float>|null,
     *   det_score: float|null,
     *   bbox: array<int,float>|null,
     *   quality: array<string,mixed>|null,
     *   embedding: array<int,float>|null,
     *   message: string|null
     * }
     */
    public function analyzeCapture(
        string $imagePayload,
        ?string $mode = null,
        bool $includeEmbedding = false,
        int $maxFaces = 1
    ): array
    {
        $serviceUrl = $this->serviceUrl();
        if ($serviceUrl === null) {
            throw new RuntimeException('Biometric service URL is not configured.');
        }

        $normalizedMode = null;
        if ($mode !== null) {
            $normalizedMode = strtolower(trim($mode));
            if (!in_array($normalizedMode, ['enroll', 'verify'], true)) {
                $normalizedMode = null;
            }
        }

        $timeoutSeconds = (int) config('biometric.analyze_timeout_seconds', 8);
        try {
            $requestPayload = ['image' => $imagePayload];
            if ($normalizedMode !== null) {
                $requestPayload['mode'] = $normalizedMode;
            }
            if ($includeEmbedding) {
                $requestPayload['include_embedding'] = true;
            }
            $requestPayload['max_faces'] = max(1, min(12, $maxFaces));

            $response = $this->requestFaceService(
                $serviceUrl.'/analyze',
                $requestPayload,
                $timeoutSeconds,
                0
            );
        } catch (\Throwable $exception) {
            $message = strtolower((string) $exception->getMessage());
            if (str_contains($message, 'timed out') || str_contains($message, 'curl error 28')) {
                throw new RuntimeException(
                    sprintf(
                        'Face analysis request timed out after %d seconds. Retry or increase BIOMETRIC_ANALYZE_TIMEOUT_SECONDS.',
                        $timeoutSeconds
                    )
                );
            }
            throw new RuntimeException('Face analysis service is not reachable.');
        }

        if ($response->status() === 404 || $response->status() === 405) {
            return $this->analyzeCaptureLegacy($serviceUrl, $imagePayload);
        }

        if (!$response->ok()) {
            $detail = trim((string) $response->json('detail', ''));
            throw new RuntimeException($detail !== '' ? $detail : 'Face analysis failed for this frame.');
        }

        $pose = $response->json('pose');
        $detScore = $response->json('det_score');
        $bbox = $response->json('bbox');
        $quality = $response->json('quality');
        $embedding = $response->json('embedding');
        $message = $response->json('message');
        $faces = $this->normalizeAnalysisFaces($response->json('faces'), $includeEmbedding);

        if ($pose !== null && !is_array($pose)) {
            throw new RuntimeException('Face analysis service returned an invalid response.');
        }

        if ($detScore !== null && !is_numeric($detScore)) {
            throw new RuntimeException('Face analysis service returned an invalid detection score.');
        }

        if ($bbox !== null) {
            if (!is_array($bbox) || count($bbox) !== 4) {
                throw new RuntimeException('Face analysis service returned an invalid bounding box.');
            }
            $bbox = array_map(fn ($value) => (float) $value, array_values($bbox));
        }

        if ($quality !== null && !is_array($quality)) {
            throw new RuntimeException('Face analysis service returned an invalid quality payload.');
        }

        $normalizedEmbedding = null;
        if ($embedding !== null) {
            if (!is_array($embedding)) {
                throw new RuntimeException('Face analysis service returned an invalid embedding.');
            }
            $normalizedEmbedding = $this->normalizeEmbeddingVector($embedding);
            if ($normalizedEmbedding === null) {
                throw new RuntimeException('Face analysis service returned an empty embedding.');
            }
        }

        return [
            'pose' => $pose,
            'det_score' => is_numeric($detScore) ? (float) $detScore : null,
            'bbox' => $bbox,
            'quality' => $quality,
            'embedding' => $normalizedEmbedding,
            'faces' => $faces,
            'face_count' => count($faces),
            'message' => is_string($message) ? $message : null,
        ];
    }

    /**
     * @return array{
     *   pose: array<string,float>|null,
     *   det_score: float|null,
     *   bbox: array<int,float>|null,
     *   quality: array<string,mixed>|null,
     *   embedding: array<int,float>|null,
     *   message: string|null
     * }
     */
    private function analyzeCaptureLegacy(string $serviceUrl, string $imagePayload): array
    {
        $timeoutSeconds = (int) config('biometric.analyze_timeout_seconds', 8);
        try {
            $response = $this->requestFaceService(
                $serviceUrl.'/template',
                ['image' => $imagePayload],
                $timeoutSeconds,
                0
            );
        } catch (\Throwable $exception) {
            $message = strtolower((string) $exception->getMessage());
            if (str_contains($message, 'timed out') || str_contains($message, 'curl error 28')) {
                throw new RuntimeException(
                    sprintf(
                        'Face analysis request timed out after %d seconds. Retry or increase BIOMETRIC_ANALYZE_TIMEOUT_SECONDS.',
                        $timeoutSeconds
                    )
                );
            }
            throw new RuntimeException('Face analysis service is not reachable.');
        }

        if (!$response->ok()) {
            $detail = trim((string) $response->json('detail', ''));
            throw new RuntimeException($detail !== '' ? $detail : 'Face analysis failed for this frame.');
        }

        $template = $response->json('template');
        if (!is_array($template)) {
            throw new RuntimeException('Face analysis service returned an invalid response.');
        }

        $poses = $template['poses'] ?? [];
        $scores = $template['det_scores'] ?? [];
        $pose = is_array($poses) && isset($poses[0]) && is_array($poses[0]) ? $poses[0] : null;
        $detScore = is_array($scores) && isset($scores[0]) ? (float) $scores[0] : null;

        return [
            'pose' => $pose,
            'det_score' => $detScore,
            'bbox' => null,
            'quality' => null,
            'embedding' => null,
            'faces' => [],
            'face_count' => 0,
            'message' => null,
        ];
    }

    /**
     * @param array<int,string> $imagePayloads
     */
    public function createTemplate(array $imagePayloads): string
    {
        $demoMode = (bool) config('biometric.demo_accept_any', true);

        try {
            $remoteTemplate = $this->createTemplateRemotely($imagePayloads);
        } catch (\Throwable $exception) {
            if (!$demoMode) {
                throw $exception;
            }

            $remoteTemplate = null;
        }

        if ($remoteTemplate !== null) {
            return $remoteTemplate;
        }

        if (!$demoMode) {
            throw new RuntimeException(
                'Biometric service is unavailable for enrollment. Please retry when face service is online.'
            );
        }

        $hashes = array_map(
            fn (string $payload) => hash('sha256', $this->decodeBase64Image($payload)),
            $imagePayloads
        );

        return json_encode([
            'mode' => 'fallback-hash-v1',
            'hashes' => $hashes,
        ], JSON_THROW_ON_ERROR);
    }

    public function findDuplicateEnrollmentForTemplate(string $template, ?int $excludeProfileId = null): ?EnrollmentProfile
    {
        $candidateTemplate = $this->decodeTemplate($template);
        if ($candidateTemplate === null) {
            return null;
        }

        $query = EnrollmentProfile::query()
            ->whereNotNull('face_template');

        if ($excludeProfileId !== null) {
            $query->where('id', '!=', $excludeProfileId);
        }

        $threshold = (float) config('biometric.duplicate_face_threshold', 0.58);
        foreach ($query->cursor() as $profile) {
            if (!$profile instanceof EnrollmentProfile || empty($profile->face_template)) {
                continue;
            }

            $existingTemplate = $this->decodeTemplate((string) $profile->face_template);
            if ($existingTemplate === null) {
                continue;
            }

            if ($this->templatesLikelySamePerson($candidateTemplate, $existingTemplate, $threshold)) {
                return $profile;
            }
        }

        return null;
    }

    /**
     * Compare a probe image batch against one stored template and return reviewable scoring data.
     *
     * @param array<int,string> $probeImagePayloads
     * @return array{
     *   matched:bool,
     *   score:float|null,
     *   threshold:float|null,
     *   per_probe_scores:array<int,float>,
     *   processed_images:int,
     *   strong_matches:int,
     *   required_strong_matches:int,
     *   source:string
     * }
     */
    public function matchTemplate(string $template, array $probeImagePayloads): array
    {
        if (trim($template) === '') {
            throw new InvalidArgumentException('Stored face template is empty.');
        }

        if ($probeImagePayloads === []) {
            throw new InvalidArgumentException('At least one probe image is required.');
        }

        $remoteResult = $this->matchTemplateRemotely($template, $probeImagePayloads);
        if ($remoteResult !== null) {
            return $remoteResult;
        }

        $decodedTemplate = $this->decodeTemplate($template);
        $threshold = (float) config('biometric.recognition_match_threshold', 0.45);

        if (
            $decodedTemplate !== null
            && (($decodedTemplate['mode'] ?? null) === 'fallback-hash-v1')
            && isset($decodedTemplate['hashes'])
            && is_array($decodedTemplate['hashes'])
        ) {
            $probeHashes = array_map(
                fn (string $payload) => hash('sha256', $this->decodeBase64Image($payload)),
                $probeImagePayloads
            );
            $enrolled = array_values(array_filter($decodedTemplate['hashes'], 'is_string'));
            $matches = 0;

            foreach ($probeHashes as $hash) {
                if (in_array($hash, $enrolled, true)) {
                    $matches++;
                }
            }

            $score = count($probeHashes) > 0 ? $matches / count($probeHashes) : 0.0;

            return [
                'matched' => $matches > 0,
                'score' => $score,
                'threshold' => 1.0,
                'per_probe_scores' => array_fill(0, count($probeHashes), $score),
                'processed_images' => count($probeHashes),
                'strong_matches' => $matches,
                'required_strong_matches' => 1,
                'source' => 'fallback-hash',
            ];
        }

        return [
            'matched' => false,
            'score' => null,
            'threshold' => $threshold,
            'per_probe_scores' => [],
            'processed_images' => 0,
            'strong_matches' => 0,
            'required_strong_matches' => 1,
            'source' => 'unavailable',
        ];
    }

    /**
     * Compare one already-extracted probe embedding against one stored template.
     *
     * @param array<int,float|int|string> $probeEmbedding
     * @return array{
     *   matched:bool,
     *   score:float|null,
     *   threshold:float|null,
     *   per_probe_scores:array<int,float>,
     *   processed_images:int,
     *   strong_matches:int,
     *   required_strong_matches:int,
     *   source:string
     * }
     */
    public function matchTemplateEmbedding(string $template, array $probeEmbedding): array
    {
        if (trim($template) === '') {
            throw new InvalidArgumentException('Stored face template is empty.');
        }

        $threshold = (float) config('biometric.recognition_match_threshold', 0.45);
        $decodedTemplate = $this->decodeTemplate($template);
        $templateEmbeddings = $decodedTemplate === null ? [] : $this->extractNormalizedEmbeddings($decodedTemplate);
        $normalizedProbe = $this->normalizeEmbeddingVector($probeEmbedding);

        if ($templateEmbeddings === [] || $normalizedProbe === null) {
            return [
                'matched' => false,
                'score' => null,
                'threshold' => $threshold,
                'per_probe_scores' => [],
                'processed_images' => 0,
                'strong_matches' => 0,
                'required_strong_matches' => 1,
                'source' => 'unavailable',
            ];
        }

        $score = $this->maxCosineSimilarity($templateEmbeddings, [$normalizedProbe]);
        $matched = $score >= $threshold;

        return [
            'matched' => $matched,
            'score' => $score,
            'threshold' => $threshold,
            'per_probe_scores' => [$score],
            'processed_images' => 1,
            'strong_matches' => $matched ? 1 : 0,
            'required_strong_matches' => 1,
            'source' => 'local-embedding',
        ];
    }

    /**
     * @param array<int,string> $imagePayloads
     */
    private function createTemplateRemotely(array $imagePayloads): ?string
    {
        $serviceUrl = $this->serviceUrl();
        if ($serviceUrl === null) {
            return null;
        }

        $timeoutSeconds = (int) config('biometric.enroll_timeout_seconds', config('biometric.timeout_seconds', 8));

        try {
            $response = Http::timeout($timeoutSeconds)
                ->post($serviceUrl.'/enroll', ['images' => $imagePayloads]);
        } catch (\Throwable $exception) {
            $message = strtolower($exception->getMessage());
            if (str_contains($message, 'timed out') || str_contains($message, 'curl error 28')) {
                throw new RuntimeException(
                    sprintf(
                        'Face service request timed out after %d seconds. Increase BIOMETRIC_ENROLL_TIMEOUT_SECONDS or retry.',
                        $timeoutSeconds
                    )
                );
            }

            throw new RuntimeException(
                'Face service is not reachable at the configured BIOMETRIC_SERVICE_URL.'
            );
        }

        if (!$response->ok()) {
            $detail = trim((string) $response->json('detail', ''));
            throw new RuntimeException(
                $detail !== ''
                    ? $detail
                    : sprintf('Biometric enrollment failed with status %d.', $response->status())
            );
        }

        $template = $response->json('template');
        if (is_array($template)) {
            return json_encode($template, JSON_THROW_ON_ERROR);
        }

        if (!is_string($template) || trim($template) === '') {
            throw new RuntimeException('Biometric service returned an invalid template.');
        }

        return $template;
    }

    /**
     * @param array<int,string> $probeImagePayloads
     * @return array{
     *   matched:bool,
     *   score:float|null,
     *   threshold:float|null,
     *   per_probe_scores:array<int,float>,
     *   processed_images:int,
     *   strong_matches:int,
     *   required_strong_matches:int,
     *   source:string
     * }|null
     */
    private function matchTemplateRemotely(string $template, array $probeImagePayloads): ?array
    {
        $serviceUrl = $this->serviceUrl();
        if ($serviceUrl === null) {
            return null;
        }

        $templatePayload = $this->decodeTemplate($template) ?? $template;

        try {
            $request = Http::timeout((int) config('biometric.timeout_seconds', 8));
            $response = count($probeImagePayloads) === 1
                ? $request->post($serviceUrl.'/verify-single', [
                    'template' => $templatePayload,
                    'image' => $probeImagePayloads[0],
                ])
                : $request->post($serviceUrl.'/verify', [
                    'template' => $templatePayload,
                    'images' => $probeImagePayloads,
                ]);
        } catch (\Throwable) {
            return null;
        }

        if ($response->status() === 422) {
            $detail = trim((string) $response->json('detail', ''));
            if ($detail !== '') {
                throw new RuntimeException($detail);
            }
        }

        if (!$response->ok()) {
            return null;
        }

        $scores = $response->json('per_probe_scores', []);
        if (!is_array($scores)) {
            $scores = [];
        }

        $normalizedScores = [];
        foreach ($scores as $score) {
            if (is_numeric($score)) {
                $normalizedScores[] = (float) $score;
            }
        }

        $score = $response->json('score');
        $threshold = $response->json('threshold');

        return [
            'matched' => (bool) $response->json('matched', false),
            'score' => is_numeric($score) ? (float) $score : null,
            'threshold' => is_numeric($threshold) ? (float) $threshold : null,
            'per_probe_scores' => $normalizedScores,
            'processed_images' => (int) $response->json('processed_images', count($normalizedScores)),
            'strong_matches' => (int) $response->json('strong_matches', 0),
            'required_strong_matches' => (int) $response->json('required_strong_matches', 1),
            'source' => 'face-service',
        ];
    }

    private function serviceUrl(): ?string
    {
        $value = trim((string) config('biometric.service_url', ''));

        return $value === '' ? null : rtrim($value, '/');
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function requestFaceService(string $url, array $payload, int $timeoutSeconds, int $retries = 2): Response
    {
        $request = Http::connectTimeout(3)
            ->timeout($timeoutSeconds);

        if ($retries > 0) {
            $request = $request->retry($retries, 180, function (\Throwable $exception) {
                if ($exception instanceof ConnectionException) {
                    return true;
                }

                $message = strtolower((string) $exception->getMessage());
                return str_contains($message, 'timed out') || str_contains($message, 'curl error 28');
            }, throw: false);
        }

        return $request->post($url, $payload);
    }

    /**
     * @param array<string,mixed> $candidate
     * @param array<string,mixed> $existing
     */
    private function templatesLikelySamePerson(array $candidate, array $existing, float $threshold): bool
    {
        if (
            ($candidate['mode'] ?? null) === 'fallback-hash-v1'
            && ($existing['mode'] ?? null) === 'fallback-hash-v1'
        ) {
            return $this->fallbackTemplatesOverlap($candidate, $existing);
        }

        $candidateEmbeddings = $this->extractNormalizedEmbeddings($candidate);
        $existingEmbeddings = $this->extractNormalizedEmbeddings($existing);
        if ($candidateEmbeddings === [] || $existingEmbeddings === []) {
            return false;
        }

        // Fast prefilter to skip expensive full pairwise matching for obviously different faces.
        $candidateCentroid = $this->normalizedCentroid($candidateEmbeddings);
        $existingCentroid = $this->normalizedCentroid($existingEmbeddings);
        if ($candidateCentroid !== null && $existingCentroid !== null) {
            $centroidSimilarity = $this->cosineForVectors($candidateCentroid, $existingCentroid);
            if ($centroidSimilarity < ($threshold - 0.08)) {
                return false;
            }
        }

        return $this->maxCosineSimilarity($candidateEmbeddings, $existingEmbeddings) >= $threshold;
    }

    /**
     * @param array<string,mixed> $a
     * @param array<string,mixed> $b
     */
    private function fallbackTemplatesOverlap(array $a, array $b): bool
    {
        $hashesA = array_values(array_filter($a['hashes'] ?? [], 'is_string'));
        $hashesB = array_values(array_filter($b['hashes'] ?? [], 'is_string'));
        if ($hashesA === [] || $hashesB === []) {
            return false;
        }

        foreach ($hashesA as $hash) {
            if (in_array($hash, $hashesB, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string,mixed> $template
     * @return array<int,array<int,float>>
     */
    private function extractNormalizedEmbeddings(array $template): array
    {
        $rawEmbeddings = $template['embeddings'] ?? null;
        if (!is_array($rawEmbeddings)) {
            return [];
        }

        $normalized = [];
        foreach ($rawEmbeddings as $embedding) {
            if (!is_array($embedding)) {
                continue;
            }

            $vector = $this->normalizeEmbeddingVector($embedding);
            if ($vector === null) {
                continue;
            }

            $normalized[] = $vector;
        }

        return $normalized;
    }

    /**
     * @param mixed $rawFaces
     * @return array<int,array<string,mixed>>
     */
    private function normalizeAnalysisFaces(mixed $rawFaces, bool $includeEmbedding): array
    {
        if (!is_array($rawFaces)) {
            return [];
        }

        $faces = [];
        foreach ($rawFaces as $index => $rawFace) {
            if (!is_array($rawFace)) {
                continue;
            }

            $bbox = $rawFace['bbox'] ?? null;
            if ($bbox !== null) {
                if (!is_array($bbox) || count($bbox) !== 4) {
                    $bbox = null;
                } else {
                    $bbox = array_map(fn ($value) => (float) $value, array_values($bbox));
                }
            }

            $detScore = $rawFace['det_score'] ?? null;
            $pose = $rawFace['pose'] ?? null;
            $quality = $rawFace['quality'] ?? null;
            $embedding = null;

            if ($includeEmbedding && isset($rawFace['embedding']) && is_array($rawFace['embedding'])) {
                $embedding = $this->normalizeEmbeddingVector($rawFace['embedding']);
            }

            $faces[] = [
                'index' => is_numeric($rawFace['index'] ?? null) ? (int) $rawFace['index'] : (int) $index,
                'bbox' => $bbox,
                'det_score' => is_numeric($detScore) ? (float) $detScore : null,
                'pose' => is_array($pose) ? $pose : null,
                'quality' => is_array($quality) ? $quality : null,
                'embedding' => $embedding,
                'message' => is_string($rawFace['message'] ?? null) ? $rawFace['message'] : null,
            ];
        }

        return $faces;
    }

    /**
     * @param array<int,mixed> $embedding
     * @return array<int,float>|null
     */
    private function normalizeEmbeddingVector(array $embedding): ?array
    {
        $vector = [];
        $normSum = 0.0;

        foreach ($embedding as $value) {
            if (!is_numeric($value)) {
                return null;
            }

            $floatValue = (float) $value;
            $vector[] = $floatValue;
            $normSum += $floatValue * $floatValue;
        }

        if ($vector === [] || $normSum <= 0.0) {
            return null;
        }

        $norm = sqrt($normSum);
        foreach ($vector as $index => $value) {
            $vector[$index] = $value / $norm;
        }

        return $vector;
    }

    /**
     * @param array<int,array<int,float>> $a
     * @param array<int,array<int,float>> $b
     */
    private function maxCosineSimilarity(array $a, array $b): float
    {
        $max = -1.0;

        foreach ($a as $vectorA) {
            $length = count($vectorA);
            if ($length === 0) {
                continue;
            }

            foreach ($b as $vectorB) {
                if (count($vectorB) !== $length) {
                    continue;
                }

                $dot = 0.0;
                for ($i = 0; $i < $length; $i++) {
                    $dot += $vectorA[$i] * $vectorB[$i];
                }

                if ($dot > $max) {
                    $max = $dot;
                }
            }
        }

        return $max;
    }

    /**
     * @param array<int,array<int,float>> $vectors
     * @return array<int,float>|null
     */
    private function normalizedCentroid(array $vectors): ?array
    {
        if ($vectors === []) {
            return null;
        }

        $length = count($vectors[0]);
        if ($length === 0) {
            return null;
        }

        $sum = array_fill(0, $length, 0.0);
        $count = 0;

        foreach ($vectors as $vector) {
            if (count($vector) !== $length) {
                continue;
            }
            for ($i = 0; $i < $length; $i++) {
                $sum[$i] += $vector[$i];
            }
            $count++;
        }

        if ($count === 0) {
            return null;
        }

        $normSum = 0.0;
        for ($i = 0; $i < $length; $i++) {
            $sum[$i] /= $count;
            $normSum += $sum[$i] * $sum[$i];
        }

        if ($normSum <= 0.0) {
            return null;
        }

        $norm = sqrt($normSum);
        for ($i = 0; $i < $length; $i++) {
            $sum[$i] /= $norm;
        }

        return $sum;
    }

    /**
     * @param array<int,float> $a
     * @param array<int,float> $b
     */
    private function cosineForVectors(array $a, array $b): float
    {
        if (count($a) !== count($b) || count($a) === 0) {
            return -1.0;
        }

        $dot = 0.0;
        $length = count($a);
        for ($i = 0; $i < $length; $i++) {
            $dot += $a[$i] * $b[$i];
        }

        return $dot;
    }

    private function decodeBase64Image(string $payload): string
    {
        $raw = trim($payload);
        if ($raw === '') {
            throw new InvalidArgumentException('Empty image payload.');
        }

        if (preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,/', $raw) === 1) {
            $raw = substr($raw, strpos($raw, ',') + 1);
        }

        $raw = str_replace(' ', '+', $raw);
        $decoded = base64_decode($raw, true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Invalid base64 image payload.');
        }

        return $decoded;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function decodeTemplate(string $template): ?array
    {
        try {
            $decoded = json_decode($template, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }
}



