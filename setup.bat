@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem Pause at the end only when started by double-click, so the window stays readable.
set "PAUSE_AT_END=0"
echo %cmdcmdline% | findstr /i /c:"%~nx0" >nul && set "PAUSE_AT_END=1"

echo.
echo ==== ByahengPabama setup ====

where php >nul 2>&1
if errorlevel 1 (
    echo [FAIL] PHP was not found.
    echo        Install XAMPP 8.2 or newer, add C:\xampp\php to your PATH,
    echo        then open a NEW Command Prompt and run setup.bat again.
    goto :fail
)

php scripts\preflight.php
if errorlevel 1 goto :fail

if not exist .env (
    copy /Y .env.example .env >nul
    echo Created .env from .env.example
)

echo.
echo ---- Installing PHP packages [composer install] ----
call composer install --no-interaction --prefer-dist --no-progress
if errorlevel 1 (
    echo [FAIL] composer install did not finish. Read the error above.
    echo        If it mentions "zip", enable extension=zip in php.ini.
    goto :fail
)

echo.
echo ---- Installing JavaScript packages [npm ci] ----
call npm ci --no-audit --no-fund
if errorlevel 1 (
    echo [FAIL] npm ci did not finish. Read the error above.
    echo        Check your internet connection, then run setup.bat again.
    goto :fail
)

echo.
echo ---- Building CSS and JavaScript [npm run build] ----
call npm run build
if errorlevel 1 (
    echo [FAIL] npm run build did not finish. Read the error above.
    goto :fail
)

echo.
echo ---- Preparing the database and demo data ----
php artisan config:clear >nul 2>&1
php artisan app:install
if errorlevel 1 goto :fail

php artisan demo:check
if errorlevel 1 goto :fail

if "%PAUSE_AT_END%"=="1" pause
exit /b 0

:fail
echo.
echo Setup stopped. Fix the problem above, then run setup.bat again.
if "%PAUSE_AT_END%"=="1" pause
exit /b 1
