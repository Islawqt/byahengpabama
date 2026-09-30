@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem Starts ByahengPabama. It never changes or resets data.
rem Usage: start.bat [port]   (default 8000)
set "PORT=%~1"
if "%PORT%"=="" set "PORT=8000"

php artisan app:urls --port=%PORT% --check-port
if errorlevel 1 goto :fail

echo   Keep this window open. Press Ctrl+C to stop ByahengPabama.
echo.

php artisan serve --host=0.0.0.0 --port=%PORT% --tries=1
exit /b 0

:fail
echo.
echo ByahengPabama did not start. Fix the problem above, then run start.bat again.
pause
exit /b 1
