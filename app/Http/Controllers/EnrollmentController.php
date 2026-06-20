<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KnownPerson;
use App\Models\PersonFaceImage;
use App\Services\Biometric\BiometricService;
use App\Services\Biometric\ImageStorageService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

class EnrollmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            function (Request $request, Closure $next) {
                $user = $request->user();
                if ($user && $user->role === 'investigator') {
                    abort(403, 'Investigators cannot access enrollment.');
                }
                return $next($request);
            },
        ];
    }

    public function create()
    {
        return view('enrollment.form', [
            'title' => 'Enroll Suspect',
            'requiredImages' => (int) config('biometric.required_enrollment_images', 5),
        ]);
    }

    public function analyzeFrame(Request $request, BiometricService $biometricService)
    {
        // Release session lock to prevent blocking navigation when leaving the page
        $request->session()->save();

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
            'date_of_birth' => ['required', 'date', 'before:today'],
            'sex' => ['required', 'in:male,female,other'],
            'nationality' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'national_id' => ['required_without:passport_number', 'nullable', 'string', 'max:50', 'unique:known_persons,national_id'],
            'passport_number' => ['required_without:national_id', 'nullable', 'string', 'max:50', 'unique:known_persons,passport_number'],
            'aliases' => ['nullable', 'string', 'max:255'],
            'face_images' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withInput($request->except('face_images'))
                ->withErrors($validator);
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
                // Use default values for risk_level, status, etc. (they are required by the database)
                // If these columns are nullable, you can set null; otherwise provide defaults.
                $person = KnownPerson::create([
                    'reference_number' => $validated['reference_number'],
                    'full_name' => $validated['full_name'],
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'sex' => $validated['sex'] ?? null,
                    'nationality' => $validated['nationality'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'national_id' => $validated['national_id'] ?? null,
                    'passport_number' => $validated['passport_number'] ?? null,
                    'aliases' => $validated['aliases'] ?? null,
                    // Provide default values for mandatory fields not in the form
                    'risk_level' => 'low',        // default
                    'status' => 'active',         // default
                    'consent_reference' => null,  // optional
                    'notes' => null,              // optional
                    'primary_image_path' => $storedPaths[0] ?? null,
                    'face_template' => $template,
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

            AuditLog::record($request->user(), 'PROFILE_ENROLLED', $person, [
                'reference_number' => $person->reference_number,
                'image_count' => count($storedPaths),
            ], $request->ip(), $request->userAgent());

            return redirect()
                ->route('icis.dashboard')
                ->with('status', 'Suspect enrolled: ' . $person->full_name);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput($request->except('face_images'))
                ->withErrors(['face_images' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            return back()
                ->withInput($request->except('face_images'))
                ->withErrors(['face_images' => 'Enrollment failed: ' . $exception->getMessage()]);
        }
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