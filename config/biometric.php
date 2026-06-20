<?php

return [
    /*
    |--------------------------------------------------------------------------
    | External Biometric Service
    |--------------------------------------------------------------------------
    |
    | If set, Laravel will call this service for template creation and face
    | verification. Leave null to use local fallback logic.
    |
    */
    'service_url' => env('BIOMETRIC_SERVICE_URL'),
    'timeout_seconds' => (int) env('BIOMETRIC_TIMEOUT_SECONDS', 8),
    'analyze_timeout_seconds' => (int) env('BIOMETRIC_ANALYZE_TIMEOUT_SECONDS', min((int) env('BIOMETRIC_TIMEOUT_SECONDS', 8), 8)),
    'enroll_timeout_seconds' => (int) env('BIOMETRIC_ENROLL_TIMEOUT_SECONDS', env('BIOMETRIC_TIMEOUT_SECONDS', 8)),
    'required_enrollment_images' => (int) env('BIOMETRIC_REQUIRED_ENROLLMENT_IMAGES', 5),
    'required_verification_images' => (int) env('BIOMETRIC_REQUIRED_VERIFICATION_IMAGES', 3),
    'duplicate_face_threshold' => (float) env('BIOMETRIC_DUPLICATE_FACE_THRESHOLD', 0.58),
    'recognition_match_threshold' => (float) env('BIOMETRIC_RECOGNITION_MATCH_THRESHOLD', 0.70),
    'live_max_faces' => max(1, (int) env('BIOMETRIC_LIVE_MAX_FACES', 5)),
    'live_min_detection_score' => (float) env('BIOMETRIC_LIVE_MIN_DETECTION_SCORE', 0.55),

    /*
    |--------------------------------------------------------------------------
    | Demo Mode
    |--------------------------------------------------------------------------
    |
    | For development/demo runs without a face model, enable this to allow
    | local verification to pass when a student has an enrolled template.
    | Set to false in production.
    |
    */
    'demo_accept_any' => (bool) env('BIOMETRIC_DEMO_ACCEPT_ANY', true),

    /*
    |--------------------------------------------------------------------------
    | Kiosk Session TTL
    |--------------------------------------------------------------------------
    */
    'session_ttl_minutes' => (int) env('BIOMETRIC_SESSION_TTL_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Kiosk Token and Printing
    |--------------------------------------------------------------------------
    */
    'token_sequence_pad_length' => max(1, (int) env('KIOSK_TOKEN_PAD_LENGTH', 3)),
    'auto_print' => (bool) env('KIOSK_AUTO_PRINT', false),
];

