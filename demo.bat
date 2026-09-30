@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem DEMO: a separate "byahengpabama_demo" database on port 8001, refreshed
rem on every start. Your real data (start.bat, port 8000) is never touched.
rem Usage: demo.bat [port]   (default 8001)

set "APP_ENV=demo"
set "PORT=%~1"
if "%PORT%"=="" set "PORT=8001"

php scripts\configure-env.php --demo
if errorlevel 1 goto :fail

php artisan demo:reset --port=%PORT% --check-port
if errorlevel 1 goto :fail

choice /C YN /N /M "  Start the bus simulator (buses move every 20 seconds)? [Y/N] "
if errorlevel 2 goto :serve
start "ByahengPabama DEMO bus simulator" cmd /c php artisan sample:simulate --interval=20

:serve
echo.
echo   Keep this window open during the demo. Press Ctrl+C to stop.
echo.
php artisan serve --host=0.0.0.0 --port=%PORT% --tries=1
exit /b 0

:fail
echo.
echo The demo did not start. Fix the problem above, then run demo.bat again.
echo Your real data was not touched.
pause
exit /b 1
