@echo off
echo ========================================
echo GSU SmartAssist Installation Script
echo ========================================
echo.

echo [1/5] Installing backend dependencies...
cd backend
call composer install --no-interaction
if errorlevel 1 (
    echo ERROR: Backend installation failed!
    pause
    exit /b 1
)
echo Backend dependencies installed successfully!
echo.

echo [2/5] Setting up Laravel...
if not exist .env (
    copy .env.example .env
    echo Created .env file
)
call php artisan key:generate --no-interaction
call php artisan jwt:secret --no-interaction
echo Laravel setup complete!
echo.

echo [3/5] Database setup...
echo Please ensure MySQL is running and database 'gsu_chatbot' exists.
echo Press any key to continue with migration (or Ctrl+C to skip)...
pause >nul
call php artisan migrate --seed --no-interaction
if errorlevel 1 (
    echo WARNING: Database migration failed. Please check your .env file.
) else (
    echo Database migrated and seeded successfully!
)
echo.

cd ..

echo [4/5] Installing frontend dependencies...
cd frontend
call npm install
if errorlevel 1 (
    echo ERROR: Frontend installation failed!
    pause
    exit /b 1
)
echo Frontend dependencies installed successfully!
echo.

cd ..

echo ========================================
echo Installation Complete!
echo ========================================
echo.
echo To start the application:
echo   1. Backend:  cd backend ^&^& php artisan serve
echo   2. Frontend: cd frontend ^&^& npm start
echo.
echo Default Admin Login:
echo   Email: admin@gsu.ac.zw
echo   Password: admin123
echo.
pause
