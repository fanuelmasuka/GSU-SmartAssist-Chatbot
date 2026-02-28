# GSU SmartAssist Setup Script
Write-Host "=== GSU SmartAssist Setup ===" -ForegroundColor Green

# Check if composer is installed
Write-Host "`n[1/6] Checking Composer..." -ForegroundColor Yellow
if (Get-Command composer -ErrorAction SilentlyContinue) {
    Write-Host "Composer found!" -ForegroundColor Green
} else {
    Write-Host "ERROR: Composer not found. Please install Composer first." -ForegroundColor Red
    Write-Host "Download from: https://getcomposer.org/download/" -ForegroundColor Yellow
    exit 1
}

# Check if PHP is installed
Write-Host "`n[2/6] Checking PHP..." -ForegroundColor Yellow
if (Get-Command php -ErrorAction SilentlyContinue) {
    $phpVersion = php -r "echo PHP_VERSION;"
    Write-Host "PHP $phpVersion found!" -ForegroundColor Green
} else {
    Write-Host "ERROR: PHP not found. Please install PHP 8.1 or higher." -ForegroundColor Red
    exit 1
}

# Check if Node.js is installed
Write-Host "`n[3/6] Checking Node.js..." -ForegroundColor Yellow
if (Get-Command node -ErrorAction SilentlyContinue) {
    $nodeVersion = node -v
    Write-Host "Node.js $nodeVersion found!" -ForegroundColor Green
} else {
    Write-Host "ERROR: Node.js not found. Please install Node.js first." -ForegroundColor Red
    Write-Host "Download from: https://nodejs.org/" -ForegroundColor Yellow
    exit 1
}

# Install backend dependencies
Write-Host "`n[4/6] Installing backend dependencies..." -ForegroundColor Yellow
Set-Location backend
if (Test-Path composer.json) {
    composer install --no-interaction
    if ($LASTEXITCODE -eq 0) {
        Write-Host "Backend dependencies installed!" -ForegroundColor Green
    } else {
        Write-Host "ERROR: Failed to install backend dependencies" -ForegroundColor Red
        Set-Location ..
        exit 1
    }
} else {
    Write-Host "ERROR: composer.json not found in backend directory" -ForegroundColor Red
    Set-Location ..
    exit 1
}

# Setup Laravel
Write-Host "`nSetting up Laravel..." -ForegroundColor Yellow
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env -ErrorAction SilentlyContinue
    Write-Host "Created .env file" -ForegroundColor Green
}

# Generate application key
php artisan key:generate --no-interaction
Write-Host "Generated application key" -ForegroundColor Green

# Generate JWT secret
php artisan jwt:secret --no-interaction
Write-Host "Generated JWT secret" -ForegroundColor Green

# Check database connection
Write-Host "`n[5/6] Setting up database..." -ForegroundColor Yellow
Write-Host "Please ensure MySQL is running and database 'gsu_chatbot' exists." -ForegroundColor Yellow
Write-Host "You can create it with: CREATE DATABASE gsu_chatbot;" -ForegroundColor Yellow
$dbReady = Read-Host "Is the database ready? (y/n)"
if ($dbReady -eq "y" -or $dbReady -eq "Y") {
    php artisan migrate --seed --no-interaction
    if ($LASTEXITCODE -eq 0) {
        Write-Host "Database migrated and seeded!" -ForegroundColor Green
    } else {
        Write-Host "WARNING: Database migration failed. Please check your database configuration in .env" -ForegroundColor Yellow
    }
} else {
    Write-Host "Skipping database setup. Run 'php artisan migrate --seed' later." -ForegroundColor Yellow
}

Set-Location ..

# Install frontend dependencies
Write-Host "`n[6/6] Installing frontend dependencies..." -ForegroundColor Yellow
Set-Location frontend
if (Test-Path package.json) {
    npm install
    if ($LASTEXITCODE -eq 0) {
        Write-Host "Frontend dependencies installed!" -ForegroundColor Green
    } else {
        Write-Host "ERROR: Failed to install frontend dependencies" -ForegroundColor Red
        Set-Location ..
        exit 1
    }
} else {
    Write-Host "ERROR: package.json not found in frontend directory" -ForegroundColor Red
    Set-Location ..
    exit 1
}
Set-Location ..

Write-Host "`n=== Setup Complete! ===" -ForegroundColor Green
Write-Host "`nTo start the application:" -ForegroundColor Yellow
Write-Host "1. Backend: cd backend && php artisan serve" -ForegroundColor Cyan
Write-Host "2. Frontend: cd frontend && npm start" -ForegroundColor Cyan
Write-Host "`nDefault Admin Login:" -ForegroundColor Yellow
Write-Host "Email: admin@gsu.ac.zw" -ForegroundColor Cyan
Write-Host "Password: admin123" -ForegroundColor Cyan
