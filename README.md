# VISIORA ICIS

VISIORA is an Intelligent Criminal Identification System proof-of-concept for consent-based face enrollment, simulated CCTV recognition, alert review, case management, and audit-ready reporting.

The current implementation focuses on the proposal-safe academic scope:

- consent-based watchlist enrollment
- simulated CCTV image-batch intake
- face-template matching through the existing FastAPI/InsightFace biometric service
- candidate detection scoring
- reviewable alerts
- incident case files
- audit logs and evaluation reports
- basic dashboard and audit/event records

This prototype is not integrated with live national CCTV infrastructure and must not be used for automated enforcement decisions. Recognition output is treated as a candidate match that requires human review.

## Current Stack

- Laravel 12, PHP 8.2+
- MySQL for the main app
- Blade UI with vanilla forms
- Python FastAPI biometric service in `face-service/`
- InsightFace embeddings through the face service

## Main ICIS Routes

- Dashboard: `/`
- Watchlist profiles: `/persons`
- Enroll watchlist profile: `/persons/create`
- Original guided face enrollment: `/enrollment`
- Run recognition: `/recognition/upload`
- Live camera recognition: `/recognition/live`
- Recognition job details: `/recognition/jobs/{job}`
- Alert review: `/alerts`
- Incident cases: `/cases`
- Reports: `/reports`
- Audit log: `/audit`
- Security users: `/staff/admin/users`
- Login: `/staff/login`

The original guided face enrollment flow is preserved. Live camera recognition samples frames from the browser video stream, keeps a one-second rolling buffer in browser memory, sends the newest frame to Laravel for analysis, detects up to the configured face limit, and compares each detected face against both ICIS watchlist templates and guided enrollment templates. Live frames are not written to disk unless a storage endpoint is added later.

For production-grade browser head tracking, the recommended next upgrade is MediaPipe Face Landmarker in video mode with multiple faces enabled. The current page uses analyzer bounding boxes as the authority and only uses the browser `FaceDetector` API as a short fallback before analyzer results arrive.

Legacy university-service screens are no longer part of the active VISIORA route surface.

## Setup

1. Configure `.env` for MySQL.
2. Run migrations:

```bash
php artisan migrate
```

3. Start Laravel:

```bash
php artisan serve
```

4. Start the face service:

```bash
cd face-service
.\.venv314\Scripts\python.exe -m uvicorn main:app --host 127.0.0.1 --port 8001
```

5. Set the biometric service URL:

```env
BIOMETRIC_SERVICE_URL=http://127.0.0.1:8001
BIOMETRIC_ANALYZE_TIMEOUT_SECONDS=20
BIOMETRIC_DEMO_ACCEPT_ANY=false
BIOMETRIC_REQUIRED_ENROLLMENT_IMAGES=5
BIOMETRIC_REQUIRED_VERIFICATION_IMAGES=3
BIOMETRIC_RECOGNITION_MATCH_THRESHOLD=0.70
BIOMETRIC_LIVE_MAX_FACES=5
BIOMETRIC_LIVE_MIN_DETECTION_SCORE=0.55
```

## Ngrok and Camera Access

Use the HTTPS ngrok URL, not the HTTP URL:

```text
https://screen-unspoiled-unsteady.ngrok-free.dev/staff/login
```

For an ngrok tunnel, set:

```env
APP_URL=https://screen-unspoiled-unsteady.ngrok-free.dev
APP_FORCE_HTTPS=true
TRUSTED_PROXIES=*
```

Browsers only allow camera access on secure origins such as `https://...` or local `http://localhost`. Other phones or computers must open the HTTPS ngrok URL, then accept the browser camera permission prompt.

## Default Accounts

- Admin: `admin@visiora.local` / `password123`
- Investigator: `investigator@visiora.local` / `password123`
- Analyst: `analyst@visiora.local` / `password123`

Change these passwords before any real demonstration.

## Notes

The repo also includes `ICIS_RESHAPE_PLAN.md`, which maps the old university-service modules to the new ICIS modules and outlines the next implementation phases, including richer video frame extraction and formal evaluation datasets.
