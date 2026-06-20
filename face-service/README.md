# Face Service (InsightFace)

This service now performs real facial recognition using InsightFace embeddings.

## Endpoints

- `POST /enroll`
  - Request: `{ "images": ["data:image/jpeg;base64,...", ...] }`
  - Requires multi-angle captures (`FACE_MIN_ENROLL_IMAGES`, default `5`)
  - Returns an embedding template for Laravel to store in `students.face_template`

- `POST /verify`
  - Request: `{ "template": {...}, "images": ["data:image/jpeg;base64,...", ...] }`
  - Requires multi-angle verification captures (`FACE_MIN_VERIFY_IMAGES`, default `3`)
  - Returns similarity scores and `matched: true/false`

- `GET /health`
  - Reports whether InsightFace model is initialized

## Setup

Recommended runtime:

- Python `3.10 - 3.12` (best wheel compatibility for InsightFace)
- Windows users on Python `3.14` need Visual C++ Build Tools for source builds

```bash
pip install -r requirements.txt
uvicorn main:app --host 127.0.0.1 --port 8001
```

Important:

- Do not run `python main.py`.
- Always run with the face-service virtual environment:
  - `.\.venv\Scripts\python.exe -m uvicorn main:app --host 127.0.0.1 --port 8001`
  - or `start-face-service.cmd`

On first startup, InsightFace may download model assets (e.g., `buffalo_l`) to local cache.

## Environment Variables

- `INSIGHTFACE_MODEL_NAME=buffalo_l`
- `INSIGHTFACE_DET_SIZE=640`
- `INSIGHTFACE_CTX_ID=-1` (`-1` CPU, `0` GPU if available)
- `INSIGHTFACE_PROVIDERS=CPUExecutionProvider`
- `FACE_MATCH_THRESHOLD=0.45`
- `FACE_MIN_ENROLL_IMAGES=5`
- `FACE_MIN_VERIFY_IMAGES=2`
- `FACE_REQUIRED_STRONG_MATCHES=2`
- `FACE_REQUIRE_POSE_COVERAGE=false`
- `FACE_VERIFY_MODE=fast` (`fast` or `strict`)
- `FACE_YAW_LEFT_MAX=-15`
- `FACE_YAW_RIGHT_MIN=15`
- `FACE_YAW_CENTER_ABS_MAX=12`

`FACE_VERIFY_MODE` presets:

- `fast`:
  - `FACE_VERIFY_REQUIRE_READY_CAPTURE=false`
  - `FACE_VERIFY_REQUIRE_POSE_VARIATION=false`
  - `FACE_VERIFY_MIN_DET_SCORE=0.48`
- `strict`:
  - `FACE_VERIFY_REQUIRE_READY_CAPTURE=true`
  - `FACE_VERIFY_REQUIRE_POSE_VARIATION=true`
  - `FACE_VERIFY_MIN_DET_SCORE=0.55`

You can still override each individual `FACE_VERIFY_*` value explicitly if needed.

## Notes

- For stronger anti-spoofing, integrate dedicated liveness detection (blink/depth/challenge-response model).
- Current pose coverage checks use yaw estimates from InsightFace and are optional.


cd C:\xampp\htdocs\kiu\face-service
.\.venv\Scripts\python.exe -m uvicorn main:app --host 127.0.0.1 --port 8001


to kill the process 
Stop-Process -Id 4332 -Force
cd C:\xampp\htdocs\kiu\face-service
.\.venv\Scripts\python.exe -m uvicorn main:app --host 127.0.0.1 --port 8002

verifying 
Invoke-WebRequest -UseBasicParsing http://127.0.0.1:8001/health
