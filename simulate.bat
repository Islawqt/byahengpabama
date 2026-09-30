@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem Files an inspector report every 20 seconds so buses move during the demo.
rem Start demo.bat first. Close this window or press Ctrl+C to stop.
php artisan demo:simulate --interval=20
pause
