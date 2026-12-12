#!/usr/bin/env bash
# One click start for macOS / Linux. Windows: use start-pos-system.bat
set -euo pipefail
cd "$(dirname "$0")"

echo "=========================================================="
echo "  Electrical Supplies POS  -  one click start"
echo "=========================================================="

for tool in php composer npm; do
  command -v "$tool" >/dev/null 2>&1 || { echo "[X] $tool not found on PATH"; exit 1; }
done

if [ ! -f backend/vendor/autoload.php ]; then
  echo "[1/6] Installing PHP packages (first run only)..."
  (cd backend && composer install --no-interaction --prefer-dist)
else
  echo "[1/6] PHP packages already installed."
fi

if [ ! -f backend/.env ]; then
  echo "[2/6] Creating backend/.env from .env.example ..."
  cp backend/.env.example backend/.env
else
  echo "[2/6] backend/.env already exists."
fi

if ! grep -q '^APP_KEY=base64:' backend/.env; then
  echo "[3/6] Generating the application key..."
  (cd backend && php artisan key:generate --force)
else
  echo "[3/6] Application key already set."
fi

if [ ! -f backend/database/database.sqlite ]; then
  echo "[4/6] Creating the SQLite database file..."
  : > backend/database/database.sqlite
else
  echo "[4/6] SQLite database file already exists."
fi

echo "[5/6] Creating tables and demo data - safe to run every time..."
(cd backend && php artisan migrate --force --seed)

if [ ! -d frontend/node_modules ]; then
  echo "[6/6] Installing frontend packages (first run only)..."
  [ -f frontend/.env ] || cp frontend/.env.example frontend/.env
  (cd frontend && npm install)
else
  echo "[6/6] Frontend packages already installed."
  [ -f frontend/.env ] || cp frontend/.env.example frontend/.env
fi

echo
echo "Starting the API on http://localhost:8000 and the app on http://localhost:5173 ..."
(cd backend && php artisan serve) &
API_PID=$!
sleep 3
(cd frontend && npm run dev) &
UI_PID=$!
sleep 5
echo
echo "Login: admin / admin123  (full access)  |  cashier / cashier123 (limited)"
echo "Open http://localhost:5173 - press Ctrl+C to stop both servers."
trap 'kill $API_PID $UI_PID 2>/dev/null || true' INT TERM
wait
