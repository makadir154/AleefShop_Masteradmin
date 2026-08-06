@echo off
echo ========================================
echo Asset Diagnostics
echo ========================================
echo.

echo Checking PHP version...
C:\xampp\php\php.exe -v
echo.

echo Checking Laravel version...
C:\xampp\php\php.exe artisan --version
echo.

echo Checking if public/assets folder exists...
if exist "public\assets" (
    echo [OK] public\assets folder exists
    dir public\assets /b
) else (
    echo [ERROR] public\assets folder NOT found!
)
echo.

echo Checking if storage link exists...
if exist "public\storage" (
    echo [OK] public\storage link exists
) else (
    echo [WARNING] public\storage link NOT found - run: php artisan storage:link
)
echo.

echo Checking .env configuration...
findstr "APP_URL" .env
findstr "APP_ENV" .env
echo.

echo Checking if .htaccess exists...
if exist "public\.htaccess" (
    echo [OK] public\.htaccess exists
) else (
    echo [ERROR] public\.htaccess NOT found!
)
echo.

echo Checking permissions...
icacls public | findstr "Everyone"
echo.

echo ========================================
echo Diagnostics Complete
echo ========================================
echo.
echo If you see any [ERROR] or [WARNING] messages above,
echo run fix-assets-404.bat to resolve them.
echo.
pause
