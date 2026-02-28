# GSU SmartAssist - Dependency Installation Script
# This script will help install required software and project dependencies

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "GSU SmartAssist - Dependency Installer" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Check for PHP
Write-Host "Checking for PHP..." -ForegroundColor Yellow
$phpFound = $false
$phpPath = $null

$phpLocations = @(
    "C:\xampp\php\php.exe",
    "C:\Program Files\xampp\php\php.exe",
    "C:\laragon\bin\php\*\php.exe"
)

foreach ($location in $phpLocations) {
    if (Test-Path $location -ErrorAction SilentlyContinue) {
        $phpPath = (Resolve-Path $location).Path
        Write-Host "[OK] Found PHP at: $phpPath" -ForegroundColor Green
        $phpFound = $true
        break
    }
}

if (-not $phpFound) {
    Write-Host "[MISSING] PHP not found" -ForegroundColor Red
    Write-Host ""
    Write-Host "PHP is required. Please install XAMPP:" -ForegroundColor Yellow
    Write-Host "1. Download from: https://www.apachefriends.org/download.html" -ForegroundColor White
    Write-Host "2. Install to C:\xampp" -ForegroundColor White
    Write-Host "3. Run this script again after installation" -ForegroundColor White
    Write-Host ""
}

# Check for Composer
Write-Host "Checking for Composer..." -ForegroundColor Yellow
$composerFound = $false
$composerPath = $null

if (Get-Command composer -ErrorAction SilentlyContinue) {
    $composerPath = (Get-Command composer).Source
    Write-Host "[OK] Found Composer at: $composerPath" -ForegroundColor Green
    $composerFound = $true
} else {
    Write-Host "[MISSING] Composer not found" -ForegroundColor Red
    Write-Host ""
    Write-Host "Composer is required for backend dependencies." -ForegroundColor Yellow
    Write-Host "Download from: https://getcomposer.org/download/" -ForegroundColor White
    Write-Host ""
}

# Check for Node.js
Write-Host "Checking for Node.js..." -ForegroundColor Yellow
$nodeFound = $false
$nodePath = $null

if (Get-Command node -ErrorAction SilentlyContinue) {
    $nodePath = (Get-Command node).Source
    Write-Host "[OK] Found Node.js at: $nodePath" -ForegroundColor Green
    $nodeFound = $true
} else {
    Write-Host "[MISSING] Node.js not found" -ForegroundColor Red
    Write-Host ""
    Write-Host "Node.js is required. Please install:" -ForegroundColor Yellow
    Write-Host "1. Download from: https://nodejs.org/ (LTS version)" -ForegroundColor White
    Write-Host "2. Install with default settings" -ForegroundColor White
    Write-Host "3. Restart PowerShell and run this script again" -ForegroundColor White
    Write-Host ""
}

# Check for npm
Write-Host "Checking for npm..." -ForegroundColor Yellow
$npmFound = $false
$npmPath = $null

if (Get-Command npm -ErrorAction SilentlyContinue) {
    $npmPath = (Get-Command npm).Source
    Write-Host "[OK] Found npm at: $npmPath" -ForegroundColor Green
    $npmFound = $true
} else {
    Write-Host "[MISSING] npm not found (comes with Node.js)" -ForegroundColor Red
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Installation Status" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Install backend dependencies if PHP and Composer are available
if ($phpFound -and $composerFound) {
    Write-Host "[INSTALLING] Backend dependencies (Composer packages)..." -ForegroundColor Yellow
    Write-Host "This may take 5-10 minutes..." -ForegroundColor Gray
    Write-Host ""
    
    Push-Location "backend"
    try {
        composer install --no-interaction
        if ($LASTEXITCODE -eq 0) {
            Write-Host "[OK] Backend dependencies installed successfully!" -ForegroundColor Green
        } else {
            Write-Host "[ERROR] Failed to install backend dependencies" -ForegroundColor Red
        }
    } catch {
        Write-Host "[ERROR] Error installing backend dependencies: $_" -ForegroundColor Red
    }
    Pop-Location
    Write-Host ""
} else {
    Write-Host "[SKIPPED] Backend dependencies - PHP or Composer not available" -ForegroundColor Yellow
    Write-Host ""
}

# Install frontend dependencies if npm is available
if ($npmFound) {
    Write-Host "[INSTALLING] Frontend dependencies (npm packages)..." -ForegroundColor Yellow
    Write-Host "This may take 3-5 minutes..." -ForegroundColor Gray
    Write-Host ""
    
    Push-Location "frontend"
    try {
        npm install
        if ($LASTEXITCODE -eq 0) {
            Write-Host "[OK] Frontend dependencies installed successfully!" -ForegroundColor Green
        } else {
            Write-Host "[ERROR] Failed to install frontend dependencies" -ForegroundColor Red
        }
    } catch {
        Write-Host "[ERROR] Error installing frontend dependencies: $_" -ForegroundColor Red
    }
    Pop-Location
    Write-Host ""
} else {
    Write-Host "[SKIPPED] Frontend dependencies - npm not available" -ForegroundColor Yellow
    Write-Host ""
}

# Summary
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Summary" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

if ($phpFound -and $composerFound -and $npmFound) {
    Write-Host "[SUCCESS] All tools are available!" -ForegroundColor Green
    Write-Host "You can now run RUN_APP.bat to start the application" -ForegroundColor Green
} else {
    Write-Host "[ACTION REQUIRED] Please install missing software:" -ForegroundColor Yellow
    if (-not $phpFound) {
        Write-Host "  - Install XAMPP: https://www.apachefriends.org/download.html" -ForegroundColor White
    }
    if (-not $composerFound) {
        Write-Host "  - Install Composer: https://getcomposer.org/download/" -ForegroundColor White
    }
    if (-not $npmFound) {
        Write-Host "  - Install Node.js: https://nodejs.org/" -ForegroundColor White
    }
    Write-Host ""
    Write-Host "After installing, restart PowerShell and run this script again." -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Press any key to exit..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
