@echo off
setlocal EnableExtensions
title Menjalankan Dashboard C-AJI
cd /d "%~dp0"

if exist "C:\Users\ASUSTeK\.gemini\antigravity\scratch\tools\php\php.exe" set "PATH=C:\Users\ASUSTeK\.gemini\antigravity\scratch\tools\php;%PATH%"
if exist "C:\Users\ASUSTeK\.gemini\antigravity\scratch\tools\composer\composer.bat" set "PATH=C:\Users\ASUSTeK\.gemini\antigravity\scratch\tools\composer;%PATH%"
if exist "C:\Users\ASUSTeK\.gemini\antigravity\scratch\tools\node\node.exe" set "PATH=C:\Users\ASUSTeK\.gemini\antigravity\scratch\tools\node;%PATH%"

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan. Pastikan PHP 8.3+ sudah terpasang.
    pause
    exit /b 1
)

where node >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Node.js tidak ditemukan. Pastikan Node.js sudah terpasang.
    pause
    exit /b 1
)

echo ==================================================
echo   Dashboard C-AJI - Bimbingan Konseling
echo ==================================================

if not exist ".env" (
    echo [Setup] Membuat file .env dari .env.example...
    copy /y ".env.example" ".env" >nul
)

set "FRESH_DB=0"
if not exist "database\database.sqlite" (
    echo [Setup] Membuat database SQLite baru...
    if not exist "database" mkdir "database"
    type nul > "database\database.sqlite"
    set "FRESH_DB=1"
)

if not exist "vendor\autoload.php" (
    where composer >nul 2>&1
    if errorlevel 1 (
        echo [ERROR] Folder vendor belum ada dan Composer tidak ditemukan.
        pause
        exit /b 1
    )
    echo [Setup] Menjalankan composer install...
    call composer install --no-interaction
    if errorlevel 1 (
        echo [ERROR] composer install gagal.
        pause
        exit /b 1
    )
)

php -r "exit(preg_match('/^APP_KEY=\s*$/m', (string) @file_get_contents('.env')) ? 0 : 1);"
if %errorlevel%==0 (
    echo [Setup] Membuat APP_KEY...
    php artisan key:generate --force
)

if "%FRESH_DB%"=="1" (
    echo [Setup] Menjalankan migrasi dan data awal...
    php artisan migrate --force --seed
) else (
    php artisan migrate --force >nul 2>&1
)

if not exist "public\storage" (
    php artisan storage:link >nul 2>&1
)

if not exist "public\build\manifest.json" (
    if not exist "node_modules" (
        echo [Setup] Menjalankan npm install...
        call npm install
    )
    echo [Setup] Menjalankan npm run build...
    call npm run build
)

if not exist "whatsapp-gateway\node_modules" (
    echo [Setup] Menginstal dependensi WhatsApp Gateway...
    call npm --prefix whatsapp-gateway install
)

netstat -ano | findstr /R ":3001 .*LISTENING" >nul 2>&1
if errorlevel 1 (
    echo [Start] Menyalakan WhatsApp Gateway pada port 3001...
    start "C-AJI WhatsApp Gateway 3001" /min cmd /k "cd /d ""%~dp0whatsapp-gateway"" && node server.js"
) else (
    echo [OK] WhatsApp Gateway sudah berjalan di port 3001.
)

netstat -ano | findstr /R ":8000 .*LISTENING" >nul 2>&1
if errorlevel 1 (
    echo [Start] Menyalakan Web Server Dashboard pada port 8000...
    start "C-AJI Web Server 8000" /min cmd /k "cd /d ""%~dp0"" && php artisan serve --host=127.0.0.1 --port=8000"
    echo [Start] Menyalakan Scheduler Otomatis 08.00 WIB...
    start "C-AJI Scheduler 08:00 WIB" /min cmd /k "cd /d ""%~dp0"" && php artisan schedule:work"
) else (
    echo [OK] Web Server Dashboard sudah berjalan di port 8000.
)

ping -n 3 127.0.0.1 >nul
echo [Buka] Membuka http://127.0.0.1:8000 di browser...
start "" "http://127.0.0.1:8000"
echo.
echo Selesai! Jendela ini akan tertutup dalam 3 detik.
ping -n 4 127.0.0.1 >nul
exit /b 0
