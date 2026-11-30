@echo off
cd /d %~dp0
if not exist .venv\Scripts\python.exe (
  echo Create the virtual environment and install requirements first.
  pause
  exit /b 1
)
.venv\Scripts\python.exe -m uvicorn src.api:app --host 127.0.0.1 --port 8002
