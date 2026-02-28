@echo off
echo ========================================
echo Starting GSU SmartAssist
echo ========================================
echo.

REM Add Node.js to PATH for this session
set "PATH=%PATH%;C:\Program Files\nodejs"

echo [1/2] Starting Frontend Server...
start "GSU Frontend Server" cmd /k "cd /d %~dp0frontend && npm start"

timeout /t 2 /nobreak >nul

echo [2/2] Starting Backend Server...
echo.
echo NOTE: Backend requires PHP (XAMPP).
echo If you see an error, PHP is not installed or not in PATH.
echo.

REM Set PHP path
set PHP_CMD=C:\Users\CHARLZTECH\Videos\xampp\php\php.exe
if exist "%PHP_CMD%" (
    echo Found PHP at %PHP_CMD%
) else (
    echo ERROR: PHP not found at %PHP_CMD%
    pause
    exit /b 1
)

start "GSU Backend Server" cmd /k "cd /d %~dp0backend && "%PHP_CMD%" artisan serve"

echo.
echo ========================================
echo Servers Starting!
echo ========================================
echo.
echo Frontend: http://localhost:3000
echo Backend:  http://localhost:8000
echo.
echo Check the server windows for status.
echo.
pause
