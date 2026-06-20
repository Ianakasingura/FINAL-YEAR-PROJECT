<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KnownPerson;
use App\Models\PersonFaceImage;
use App\Services\Biometric\BiometricService;
use App\Services\Biometric\ImageStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Throwable;

class KnownPersonController extends Controller
{
    public function index()
    {
        $persons = KnownPerson::query()
            ->withCount(['faceImages', 'alerts'])
            ->latest()
            ->paginate(15);

        return view('icis.persons.index', ['persons' => $persons]);
    }

    public function create()
    {
        return view('icis.persons.create', [
            'requiredImages' => (int) config('biometric.required_enrollment_images', 5),
        ]);
    }

    public function analyzeFrame(Request $request, BiometricService $biometricService)
    {
        $validator = Validator::make($request->all(), [
            'image' => ['required', 'string', 'max:6000000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'message' => $validator->errors()->first('image'),
            ], 422);
        }

        try {
            $analysis = $biometricService->analyzeCapture($request->input('image'), 'enroll');
        } catch (Throwable $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'pose' => $analysis['pose'] ?? null,
            'det_score' => $analysis['det_score'] ?? null,
            'bbox' => $analysis['bbox'] ?? null,
            'quality' => $analysis['quality'] ?? null,
            'message' => $analysis['message'] ?? null,
        ]);
    }

    public function store(Request $request, BiometricService $biometricService, ImageStorageService $imageStorageService)
    {
        $requiredImages = (int) config('biometric.required_enrollment_images', 5);

        $validator = Validator::make($request->all(), [
            'reference_number' => ['required', 'string', 'max:80', 'unique:known_persons,reference_number'],
            'full_name' => ['required', 'string', 'max:255'],
            'aliases' => ['nullable', 'string', 'max:255'],
            'risk_level' => ['required', Rule::in([
                KnownPerson::RISK_LOW,
                KnownPerson::RISK_MEDIUM,
                KnownPerson::RISK_HIGH,
                KnownPerson::RISK_CRITICAL,
            ])],
            'status' => ['required', Rule::in([
                KnownPerson::STATUS_ACTIVE,
                KnownPerson::STATUS_INACTIVE,
                KnownPerson::STATUS_ARCHIVED,
            ])],
            'consent_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'face_images' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return back()->withInput($request->except('face_images'))->withErrors($validator);
        }

        $validated = $validator->validated();

        try {
            $faceImages = $this->extractFaceImages($validated['face_images'], $requiredImages);
            $template = $biometricService->createTemplate($faceImages);

            $storedPaths = [];
            foreach ($faceImages as $index => $payload) {
                $storedPaths[] = $imageStorageService->storeCapture(
                    $payload,
                    'faces/known-persons',
                    $validated['reference_number'] . '_' . ($index + 1)
                );
            }

            $person = DB::transaction(function () use ($validated, $storedPaths, $template, $request) {
                $person = KnownPerson::create([
                    'reference_number' => $validated['reference_number'],
                    'full_name' => $validated['full_name'],
                    'aliases' => $validated['aliases'] ?? null,
                    'risk_level' => $validated['risk_level'],
                    'status' => $validated['status'],
                    'consent_reference' => $validated['consent_reference'] ?? null,
                    'primary_image_path' => $storedPaths[0] ?? null,
                    'face_template' => $template,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => $request->user()?->id,
                    'enrolled_at' => now(),
                ]);

                foreach ($storedPaths as $index => $path) {
                    PersonFaceImage::create([
                        'known_person_id' => $person->id,
                        'image_path' => $path,
                        'capture_label' => 'capture_' . ($index + 1),
                    ]);
                }

                return $person;
            });
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput($request->except('face_images'))
                ->withErrors(['face_images' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            return back()
                ->withInput($request->except('face_images'))
                ->withErrors(['face_images' => 'Suspect enrollment failed: ' . $exception->getMessage()]);
        }

        AuditLog::record($request->user(), 'PROFILE_ENROLLED', $person, [
            'reference_number' => $person->reference_number,
            'image_count' => count($storedPaths),
        ], $request->ip(), $request->userAgent());

        return redirect()
            ->route('icis.persons.show', $person)
            ->with('status', 'Suspect enrolled: ' . $person->full_name);
    }

    public function show(KnownPerson $person)
    {
        $person->load(['faceImages', 'detections.recognitionJob.footageSource', 'alerts']);
        return view('icis.persons.show', ['person' => $person]);
    }

    /**
     * Soft delete a suspect.
     */
    public function destroy(KnownPerson $person)
    {
        if (request()->user()->role !== 'admin') {
            abort(403, 'Only administrators can delete suspect records.');
        }

        $person->delete();

        AuditLog::record(request()->user(), 'SUSPECT_DELETED', $person, [
            'reference_number' => $person->reference_number,
            'full_name' => $person->full_name,
        ], request()->ip(), request()->userAgent());

        return redirect()->route('icis.persons.index')
            ->with('status', 'Suspect ' . $person->full_name . ' has been deleted.');
    }

    private function extractFaceImages(string $jsonPayload, int $minimum): array
    {
        try {
            $decoded = json_decode($jsonPayload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            throw new InvalidArgumentException('Invalid face image payload.');
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException('Face image payload must be an array.');
        }

        $images = array_values(array_filter($decoded, fn($item) => is_string($item) && trim($item) !== ''));
        if (count($images) < $minimum) {
            throw new InvalidArgumentException(
                sprintf('Please capture at least %d clear face angles.', $minimum)
            );
        }

        return $images;
    }
}