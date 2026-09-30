@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem Replaces the database with a backup. Asks you to type YES first and
rem backs up the current data before restoring. Stop start.bat first.
php artisan app:restore %*
set "RESULT=%errorlevel%"
echo %cmdcmdline% | findstr /i /c:"%~nx0" >nul && pause
exit /b %RESULT%
