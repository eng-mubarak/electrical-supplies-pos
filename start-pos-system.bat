@echo off
setlocal EnableExtensions
title Electrical Supplies POS
cd /d "%~dp0"

echo ==========================================================
echo   Electrical Supplies POS  -  one click start
echo ==========================================================
echo.

REM ---------- find PHP ----------
set "PHP_EXE="
where php >nul 2>nul
if not errorlevel 1 set "PHP_EXE=php"
if not defined PHP_EXE if exist "C:\xampp\php\php.exe" set "PHP_EXE=C:\xampp\php\php.exe"
if not defined PHP_EXE for /d %%D in ("C:\laragon\bin\php\php-*") do if exist "%%D\php.exe" set "PHP_EXE=%%D\php.exe"
if not defined PHP_EXE (
  echo [X] PHP 8.2 or newer was not found.
  echo     Install it from https://windows.php.net/download and tick "Add to PATH",
  echo     or install XAMPP from https://www.apachefriends.org and run this file again.
  pause
  exit /b 1
)
echo Using PHP: %PHP_EXE%

REM ---------- find npm ----------
where npm >nul 2>nul
if errorlevel 1 (
  echo [X] Node.js / npm was not found.
  echo     Install Node 18 or newer from https://nodejs.org and run this file again.
  pause
  exit /b 1
)

REM ---------- find or download Composer ----------
set "COMPOSER_PHAR="
where composer >nul 2>nul
if errorlevel 1 (
  if exist "%~dp0backend\composer.phar" (
    set "COMPOSER_PHAR=%~dp0backend\composer.phar"
  ) else (
    echo [1/6] Composer was not found - downloading it once...
    "%PHP_EXE%" -r "copy('https://getcomposer.org/installer', '%~dp0backend\composer-setup.php');"
    "%PHP_EXE%" "%~dp0backend\composer-setup.php" --install-dir="%~dp0backend" --filename=composer.phar --quiet
    del "%~dp0backend\composer-setup.php" >nul 2>nul
    if exist "%~dp0backend\composer.phar" (
      set "COMPOSER_PHAR=%~dp0backend\composer.phar"
    ) else (
      echo [X] Could not download Composer. Check your internet connection,
      echo     or install it from https://getcomposer.org and run this file again.
      pause
      exit /b 1
    )
  )
)

REM ---------- 1) backend PHP packages ----------
if exist "backend\vendor\autoload.php" (
  echo [1/6] PHP packages already installed.
) else (
  echo [1/6] Installing PHP packages - first run only, takes a few minutes...
  pushd backend
  if defined COMPOSER_PHAR (
    "%PHP_EXE%" "%COMPOSER_PHAR%" install --no-interaction --prefer-dist
  ) else (
    call composer install --no-interaction --prefer-dist
  )
  if errorlevel 1 (
    echo [X] Installing PHP packages failed. Check your internet connection.
    popd
    pause
    exit /b 1
  )
  popd
)

REM ---------- 2) .env ----------
if exist "backend\.env" (
  echo [2/6] backend\.env already exists.
) else (
  echo [2/6] Creating backend\.env from .env.example ...
  copy /y "backend\.env.example" "backend\.env" >nul
)

REM ---------- 3) app key and the SQLite file ----------
pushd backend
findstr /b /c:"APP_KEY=base64:" .env >nul 2>nul
if errorlevel 1 (
  echo [3/6] Generating the application key...
  "%PHP_EXE%" artisan key:generate --force
) else (
  echo [3/6] Application key already set.
)

if exist "database\database.sqlite" (
  echo [4/6] SQLite database file already exists.
) else (
  echo [4/6] Creating the SQLite database file...
  type nul > "database\database.sqlite"
)

echo [5/6] Creating tables and demo data - safe to run every time...
"%PHP_EXE%" artisan migrate --force --seed
if errorlevel 1 (
  echo [X] Database setup failed. The error is printed above.
  popd
  pause
  exit /b 1
)
popd

REM ---------- 6) frontend packages ----------
if exist "frontend\node_modules" (
  echo [6/6] Frontend packages already installed.
) else (
  echo [6/6] Installing frontend packages - first run only...
  pushd frontend
  call npm install
  if errorlevel 1 (
    echo [X] Installing frontend packages failed. Check your internet connection.
    popd
    pause
    exit /b 1
  )
  popd
)
if not exist "frontend\.env" copy /y "frontend\.env.example" "frontend\.env" >nul

REM ---------- 7) start both servers ----------
echo.
echo Starting the API on http://localhost:8000 and the app on http://localhost:5173 ...
pushd "%~dp0backend"
start "POS - Backend (API :8000)" cmd /k "%PHP_EXE%" artisan serve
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
