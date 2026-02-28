@echo off
echo ========================================
echo GSU SmartAssist - Dependency Installer
echo ========================================
echo.

echo This script will check for required software and install project dependencies.
echo.
echo Required Software:
echo  1. XAMPP (includes PHP)
echo  2. Composer (PHP package manager)
echo  3. Node.js (includes npm)
echo.
pause

echo.
echo Running PowerShell installer...
echo.

powershell -ExecutionPolicy Bypass -File "%~dp0install_dependencies.ps1"

pause
