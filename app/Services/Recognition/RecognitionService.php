<?php

namespace App\Services\Recognition;

use App\Models\EnrollmentProfile;
use App\Models\FootageSource;
use App\Models\KnownPerson;
use App\Models\RecognitionAlert;
use App\Models\RecognitionDetection;
use App\Models\RecognitionEvent;
use App\Models\RecognitionJob;
use App\Models\User;
use App\Services\Biometric\BiometricService;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RecognitionService
{
    public function __construct(private readonly BiometricService $biometricService)
    {
    }

    /**
     * Analyze one sampled camera frame and compare it against stored face templates.
     *
     * @return array{
     *   ok:bool,
     *   analyzed_at:string,
     *   face:array<string,mixed>|null,
     *   matches:array<int,array<string,mixed>>,
     *   candidate_count:int,
     *   message:string|null
     * }
     */
    public function analyzeLiveFrame(string $imagePayload, ?User $actor = null, string $location = 'Live Camera Feed'): array
    {
        $analysis = null;
        try {
            $analysis = $this->biometricService->analyzeCapture(
                $imagePayload,
                'verify',
                true,
                (int) config('biometric.live_max_faces', 5)
            );
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'analyzed_at' => now()->toIso8601String(),
                'face' => null,
                'matches' => [],
                'candidate_count' => 0,
                'message' => $exception->getMessage(),
            ];
        }

        $threshold = (float) config('biometric.recognition_match_threshold', 0.45);
        $minDetectionScore = (float) config('biometric.live_min_detection_score', 0.55);
        $candidates = $this->liveCandidates();
        $analysisFaces = isset($analysis['faces']) && is_array($analysis['faces'])
            ? $analysis['faces']
            : [];

        if ($analysisFaces === [] && !empty($analysis['bbox'])) {
            $analysisFaces[] = [
                'index' => 0,
                'bbox' => $analysis['bbox'] ?? null,
                'det_score' => $analysis['det_score'] ?? null,
                'pose' => $analysis['pose'] ?? null,
                'quality' => $analysis['quality'] ?? null,
                'embedding' => $analysis['embedding'] ?? null,
            ];
        }

        $faceResults = [];
        $allMatches = [];

        foreach (array_values($analysisFaces) as $faceIndex => $faceAnalysis) {
            $bbox = $faceAnalysis['bbox'] ?? null;
            if (!is_array($bbox) || count($bbox) !== 4) {
                continue;
            }

            $detScore = $faceAnalysis['det_score'] ?? null;
            if (is_numeric($detScore) && (float) $detScore < $minDetectionScore) {
                continue;
            }

            $matches = [];
            $probeEmbedding = $faceAnalysis['embedding'] ?? null;

            foreach ($candidates as $candidate) {
                if (!is_array($probeEmbedding) || $probeEmbedding === []) {
                    continue;
                }

                try {
                    $result = $this->biometricService->matchTemplateEmbedding($candidate['template'], $probeEmbedding);
                } catch (Throwable) {
                    continue;
                }

                $score = $result['score'];
                $resultThreshold = $result['threshold'] ?? $threshold;
                $matched = (bool) $result['matched'];
                if ($score !== null && $resultThreshold !== null && $score >= $resultThreshold) {
                    $matched = true;
                }

                if (!$matched) {
                    continue;
                }

                $match = [
                    'face_index' => $faceIndex,
                    'source' => $candidate['source'],
                    'id' => $candidate['id'],
                    'reference' => $candidate['reference'],
                    'name' => $candidate['name'],
                    'risk_level' => $candidate['risk_level'],
                    'score' => $score,
                    'score_percent' => $score === null ? null : round($score * 100, 2),
                    'threshold' => $resultThreshold,
                    'threshold_percent' => $resultThreshold === null ? null : round($resultThreshold * 100, 2),
                    'match_source' => $result['source'],
                ];

                $matches[] = $match;
                $allMatches[] = $match;
            }

            usort($matches, function (array $a, array $b) {
                return ($b['score'] ?? -1) <=> ($a['score'] ?? -1);
            });

            $topMatch = $matches[0] ?? null;
            $faceResults[] = [
                'index' => $faceIndex,
                'bbox' => array_map(fn ($value) => (float) $value, array_values($bbox)),
                'det_score' => is_numeric($detScore) ? (float) $detScore : null,
                'pose' => $faceAnalysis['pose'] ?? null,
                'quality' => $faceAnalysis['quality'] ?? null,
                'identity' => $topMatch === null
                    ? [
                        'status' => 'unknown',
                        'label' => 'UNKNOWN',
                        'confidence' => null,
                        'confidence_percent' => null,
                        'threshold_percent' => round($threshold * 100, 2),
                    ]
                    : [
                        'status' => 'matched',
                        'label' => $topMatch['name'],
                        'confidence' => $topMatch['score'],
                        'confidence_percent' => $topMatch['score_percent'],
                        'threshold_percent' => $topMatch['threshold_percent'],
                    ],
                'matches' => array_slice($matches, 0, 5),
            ];
        }

        usort($allMatches, function (array $a, array $b) {
            return ($b['score'] ?? -1) <=> ($a['score'] ?? -1);
        });

        if ($allMatches !== []) {
            $this->recordEvent('live_frame_match', $actor, null, [
                'match_count' => count($allMatches),
                'top_match' => $allMatches[0],
                'det_score' => $analysis['det_score'] ?? null,
            ]);
        }

        $firstFace = $faceResults[0] ?? null;
        $topIdentity = null;
        foreach ($faceResults as $faceResult) {
            if (($faceResult['identity']['status'] ?? null) === 'matched') {
                $topIdentity = $faceResult['identity'];
                break;
            }
        }
        $topIdentity ??= $firstFace['identity'] ?? [
            'status' => 'unknown',
            'label' => 'UNKNOWN',
            'confidence' => null,
            'confidence_percent' => null,
            'threshold_percent' => round($threshold * 100, 2),
        ];

        // Create live alert if matched
        if ($topIdentity['status'] === 'matched' && $firstFace) {
            $personId = null;
            $topMatchArray = $firstFace['matches'][0] ?? null;
            if ($topMatchArray && $topMatchArray['source'] === 'known_person') {
                $personId = $topMatchArray['id'];
            }
            
            if ($personId) {
                // Cooldown cache (30 seconds per person)
                $cacheKey = "live_alert_cooldown_{$personId}";
                if (!\Illuminate\Support\Facades\Cache::has($cacheKey)) {
                    \Illuminate\Support\Facades\Cache::put($cacheKey, true, 30);
                    
                    // Save the image
                    $path = null;
                    if (preg_match('/^data:image\/(\w+);base64,/', $imagePayload, $type)) {
                        $data = substr($imagePayload, strpos($imagePayload, ',') + 1);
                        $ext = strtolower($type[1]);
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                            $ext = 'jpg';
                        }
                        $decodedData = base64_decode($data);
                        if ($decodedData !== false) {
                            $filename = 'live_alert_' . time() . '_' . \Illuminate\Support\Str::random(10) . '.' . $ext;
                            $path = 'recognition/probes/' . $filename;
                            \Illuminate\Support\Facades\Storage::disk('public')->put($path, $decodedData);
                        }
                    }

                    $detection = \App\Models\RecognitionDetection::create([
                        'recognition_job_id' => null,
                        'known_person_id' => $personId,
                        'probe_image_path' => $path,
                        'score' => $topIdentity['confidence'],
                        'threshold' => $topIdentity['threshold_percent'] / 100,
                        'matched' => true,
                        'status' => 'alerted',
                        'metadata' => [
                            'source' => 'live_camera',
                            'location' => $location
                        ]
                    ]);

                    \App\Models\RecognitionAlert::create([
                        'recognition_detection_id' => $detection->id,
                        'known_person_id' => $personId,
                        'status' => \App\Models\RecognitionAlert::STATUS_NEW,
                        'risk_level' => $topMatchArray['risk_level'],
                        'message' => sprintf(
                            'Live camera match for %s with score %s. Human review required.',
                            $topIdentity['label'],
                            number_format($topIdentity['confidence'], 3)
                        )
                    ]);
                }
            }
        }

        return [
            'ok' => true,
            'analyzed_at' => now()->toIso8601String(),
            'face' => [
                'bbox' => $firstFace['bbox'] ?? ($analysis['bbox'] ?? null),
                'det_score' => $firstFace['det_score'] ?? ($analysis['det_score'] ?? null),
                'pose' => $firstFace['pose'] ?? ($analysis['pose'] ?? null),
                'quality' => $firstFace['quality'] ?? ($analysis['quality'] ?? null),
            ],
            'faces' => $faceResults,
            'face_count' => count($faceResults),
            'identity' => $topIdentity,
            'matches' => array_slice($allMatches, 0, 5),
            'candidate_count' => count($candidates),
            'message' => $allMatches === [] ? 'UNKNOWN: no database match above confidence threshold.' : null,
        ];
    }

    /**
     * @param array<int,string> $probePayloads
     * @param array<int,string> $probePaths
     */
    public function runImageBatch(
        FootageSource $source,
        array $probePayloads,
        array $probePaths,
        ?User $actor = null
    ): RecognitionJob {
        if ($probePayloads === []) {
            throw new RuntimeException('Upload at least one CCTV-style image sample.');
        }

        $job = RecognitionJob::create([
            'job_number' => $this->nextJobNumber(),
            'footage_source_id' => $source->id,
            'source_type' => 'image_batch',
            'status' => RecognitionJob::STATUS_PROCESSING,
            'threshold' => (float) config('biometric.recognition_match_threshold', 0.45),
            'frames_processed' => count($probePayloads),
            'created_by' => $actor?->id,
            'started_at' => now(),
        ]);

        $source->status = 'processing';
        $source->save();

        $this->recordEvent('recognition_job_started', $actor, $job, [
            'footage_source_id' => $source->id,
            'frames' => count($probePayloads),
        ]);

        try {
            $persons = KnownPerson::query()
                ->where('status', KnownPerson::STATUS_ACTIVE)
                ->whereNotNull('face_template')
                ->orderBy('full_name')
                ->get();

            if ($persons->isEmpty()) {
                throw new RuntimeException('Register at least one active watchlist profile before running recognition.');
            }

            $detections = 0;
            $alerts = 0;

            foreach ($persons as $person) {
                $result = $this->biometricService->matchTemplate((string) $person->face_template, $probePayloads);
                $threshold = $result['threshold'] ?? (float) config('biometric.recognition_match_threshold', 0.45);
                $score = $result['score'];
                $matched = (bool) $result['matched'];

                if ($score !== null && $threshold !== null && $score >= $threshold) {
                    $matched = true;
                }

                $detection = RecognitionDetection::create([
                    'recognition_job_id' => $job->id,
                    'known_person_id' => $person->id,
                    'probe_image_path' => $probePaths[0] ?? null,
                    'score' => $score,
                    'threshold' => $threshold,
                    'matched' => $matched,
                    'status' => $matched ? 'alerted' : 'candidate',
                    'metadata' => [
                        'source' => $result['source'],
                        'per_probe_scores' => $result['per_probe_scores'],
                        'processed_images' => $result['processed_images'],
                        'strong_matches' => $result['strong_matches'],
                        'required_strong_matches' => $result['required_strong_matches'],
                        'probe_image_count' => count($probePayloads),
                    ],
                ]);
                $detections++;

                if ($matched) {
                    RecognitionAlert::create([
                        'recognition_detection_id' => $detection->id,
                        'known_person_id' => $person->id,
                        'status' => RecognitionAlert::STATUS_NEW,
                        'risk_level' => $person->risk_level,
                        'message' => sprintf(
                            'Candidate match for %s (%s) with score %s. Human review required.',
                            $person->full_name,
                            $person->reference_number,
                            $score === null ? 'unavailable' : number_format($score, 3)
                        ),
                    ]);
                    $alerts++;
                }
            }

            $job->status = RecognitionJob::STATUS_COMPLETED;
            $job->detections_count = $detections;
            $job->completed_at = now();
            $job->save();

            $source->status = 'processed';
            $source->save();

            $this->recordEvent('recognition_job_completed', $actor, $job, [
                'detections' => $detections,
                'alerts' => $alerts,
            ]);
        } catch (Throwable $exception) {
            $job->status = RecognitionJob::STATUS_FAILED;
            $job->error_message = $exception->getMessage();
            $job->completed_at = now();
            $job->save();

            $source->status = 'failed';
            $source->save();

            $this->recordEvent('recognition_job_failed', $actor, $job, [
                'error' => $exception->getMessage(),
            ]);
        }

        return $job->load(['footageSource', 'detections.knownPerson', 'detections.alert']);
    }

    private function nextJobNumber(): string
    {
        do {
            $number = 'ICIS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (RecognitionJob::query()->where('job_number', $number)->exists());

        return $number;
    }

    /**
     * @return array<int,array{
     *   source:string,
     *   id:int,
     *   reference:string,
     *   name:string,
     *   risk_level:string,
     *   template:string
     * }>
     */
    private function liveCandidates(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('live_candidates', 15, function () {
            $knownPersons = KnownPerson::query()
                ->where('status', KnownPerson::STATUS_ACTIVE)
                ->whereNotNull('face_template')
                ->get()
                ->map(fn (KnownPerson $person) => [
                    'source' => 'known_person',
                    'id' => $person->id,
                    'reference' => $person->reference_number,
                    'name' => $person->full_name,
                    'risk_level' => $person->risk_level,
                    'template' => (string) $person->face_template,
                ]);

            $enrolledFaces = EnrollmentProfile::query()
                ->whereNotNull('face_template')
                ->get()
                ->map(fn (EnrollmentProfile $profile) => [
                    'source' => 'enrollment',
                    'id' => $profile->id,
                    'reference' => $profile->student_number,
                    'name' => $profile->full_name,
                    'risk_level' => 'medium',
                    'template' => (string) $profile->face_template,
                ]);

            return collect($knownPersons->all())
                ->merge($enrolledFaces->all())
                ->values()
                ->all();
        });
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function recordEvent(string $type, ?User $actor, mixed $subject, array $payload = []): void
    {
        RecognitionEvent::create([
            'event_type' => $type,
            'actor_id' => $actor?->id,
            'subject_type' => is_object($subject) ? get_class($subject) : null,
            'subject_id' => is_object($subject) && isset($subject->id) ? $subject->id : null,
            'event_payload' => $payload,
        ]);
    }
}
