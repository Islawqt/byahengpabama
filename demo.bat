@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem Usage: demo.bat [port]   (default 8000)
set "PORT=%~1"
if "%PORT%"=="" set "PORT=8000"

php artisan demo:reset --port=%PORT% --check-port
if errorlevel 1 goto :fail

echo   Keep this window open during the demo. Press Ctrl+C to stop.
echo   To make buses move by themselves, double-click simulate.bat.
echo.

php artisan serve --host=0.0.0.0 --port=%PORT% --tries=1
exit /b 0

:fail
echo.
echo The demo did not start. Fix the problem above, then run demo.bat again.
echo For a full check, run: php artisan demo:check
pause
exit /b 1
