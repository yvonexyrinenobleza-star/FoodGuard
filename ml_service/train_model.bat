@echo off
cd /d %~dp0
.venv\Scripts\python.exe train.py --data datasets/raw --epochs 8 --batch-size 8
pause
