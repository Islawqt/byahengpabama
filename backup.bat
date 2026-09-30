@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

rem Saves the database to backups\byahengpabama-YYYY-MM-DD-HHMM.sql (keeps the newest 30).
php artisan app:backup
set "RESULT=%errorlevel%"
echo %cmdcmdline% | findstr /i /c:"%~nx0" >nul && pause
exit /b %RESULT%
