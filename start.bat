@echo off
echo ====================================================
echo   Gym SaaS - Starting Developer Docker Environment
echo ====================================================
echo.

echo [+] Booting Docker containers (PHP, MySQL, Redis)...
call vendor\bin\sail up -d
IF %ERRORLEVEL% NEQ 0 (
    echo.
    echo [!] ERROR: Failed to start Docker containers. 
    echo [!] Make sure Docker Desktop is installed and running!
    pause
    exit /b %ERRORLEVEL%
)

echo.
echo [+] Installing PHP dependencies...
call vendor\bin\sail composer install

echo.
echo [+] Running database migrations...
call vendor\bin\sail artisan migrate --force

echo.
echo [+] Compiling frontend assets...
call vendor\bin\sail npm install
call vendor\bin\sail npm run build

echo.
echo ====================================================
echo   SUCCESS! The application is fully built.
echo   You can now view your app at: http://localhost
echo ====================================================
pause
