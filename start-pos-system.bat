@echo off
setlocal EnableExtensions
title Electrical Supplies POS
cd /d "%~dp0"

echo ==========================================================
echo   Electrical Supplies POS  -  one click start
echo ==========================================================
echo.

REM ---------- 1) are the tools installed? ----------
where php >nul 2>nul
if errorlevel 1 (
  echo [X] PHP was not found. Install PHP 8.2+ and make sure it is on PATH.
  echo     https://windows.php.net/download
  pause
  exit /b 1
)
where composer >nul 2>nul
if errorlevel 1 (
  echo [X] Composer was not found. Install it from https://getcomposer.org
  pause
  exit /b 1
)
where npm >nul 2>nul
if errorlevel 1 (
  echo [X] Node.js / npm was not found. Install Node 18+ from https://nodejs.org
  pause
  exit /b 1
)

REM ---------- 2) backend PHP packages ----------
if not exist "backend\vendor\autoload.php" (
  echo [1/6] Installing PHP packages - first run only, takes a few minutes...
  pushd backend
  call composer install --no-interaction --prefer-dist
  if errorlevel 1 (
    echo [X] composer install failed. Check your internet connection.
    popd
    pause
    exit /b 1
  )
  popd
) else (
  echo [1/6] PHP packages already installed.
)

REM ---------- 3) .env file ----------
if not exist "backend\.env" (
  echo [2/6] Creating backend\.env from .env.example ...
  copy /y "backend\.env.example" "backend\.env" >nul
) else (
  echo [2/6] backend\.env already exists.
)

REM ---------- 4) app key + sqlite database file ----------
pushd backend
findstr /b /c:"APP_KEY=base64:" .env >nul 2>nul
if errorlevel 1 (
  echo [3/6] Generating the application key...
  php artisan key:generate --force
) else (
  echo [3/6] Application key already set.
)

if not exist "database\database.sqlite" (
  echo [4/6] Creating the SQLite database file...
  type nul > "database\database.sqlite"
) else (
  echo [4/6] SQLite database file already exists.
)

REM ---------- 5) tables + demo data ----------
echo [5/6] Creating tables and demo data - safe to run every time...
php artisan migrate --force --seed
if errorlevel 1 (
  echo [X] Database setup failed. See the error above.
  popd
  pause
  exit /b 1
)
popd

REM ---------- 6) frontend packages ----------
if not exist "frontend\node_modules" (
  echo [6/6] Installing frontend packages - first run only...
  pushd frontend
  if not exist ".env" copy /y ".env.example" ".env" >nul
  call npm install
  if errorlevel 1 (
    echo [X] npm install failed. Check your internet connection.
    popd
    pause
    exit /b 1
  )
  popd
) else (
  echo [6/6] Frontend packages already installed.
  if not exist "frontend\.env" copy /y "frontend\.env.example" "frontend\.env" >nul
)

REM ---------- 7) start both servers ----------
echo.
echo Starting the API on http://localhost:8000 and the app on http://localhost:5173 ...
pushd "%~dp0backend"
start "POS - Backend (API :8000)" cmd /k php artisan serve
popd
timeout /t 4 /nobreak >nul
pushd "%~dp0frontend"
start "POS - Frontend (UI :5173)" cmd /k npm run dev
popd
timeout /t 8 /nobreak >nul
start "" http://localhost:5173

echo.
echo ==========================================================
echo   Ready. The browser should open by itself.
echo   Login: admin / admin123     (full access)
echo          cashier / cashier123 (limited access)
echo   Close the two black windows to stop the system.
echo ==========================================================
echo.
pause
