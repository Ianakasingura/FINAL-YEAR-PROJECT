@echo off
setlocal

set "ROOT=%~dp0"
set "PY=%ROOT%\.venv\Scripts\python.exe"

if not exist "%PY%" (
  echo [ERROR] Python venv not found at: %PY%
  echo Create it first:
  echo   cd /d "%ROOT%"
  echo   py -3.11 -m venv .venv
  echo   .venv\Scripts\pip install -r requirements.txt
  exit /b 1
)

echo Starting KIU face-service on http://127.0.0.1:8001
echo Using: %PY%
echo.
"%PY%" -m uvicorn main:app --host 127.0.0.1 --port 8001

