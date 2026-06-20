@echo off
cd /d "%~dp0"
set "INSIGHTFACE_PRELOAD_ON_START=false"
set "FACE_MATCH_THRESHOLD=0.45"
set "FACE_VERIFY_MIN_DET_SCORE=0.40"
".venv314\Scripts\python.exe" -m uvicorn main:app --host 127.0.0.1 --port 8001 > NUL 2>&1
