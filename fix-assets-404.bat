@echo off
echo ========================================
echo Fixing Asset 404 Issues
echo ========================================
echo.

echo [1/5] Clearing all caches...
C:\xampp\php\php.exe artisan config:clear
C:\xampp\php\php.exe artisan cache:clear
C:\xampp\php\php.exe artisan route:clear
C:\xampp\php\php.exe artisan view:clear
echo Done!
echo.

echo [2/5] Creating storage symlink...
C:\xampp\php\php.exe artisan storage:link
echo Done!
echo.

echo [3/5] Setting proper permissions...
icacls public /grant Everyone:F /T >nul 2>&1
icacls storage /grant Everyone:F /T >nul 2>&1
icacls bootstrap\cache /grant Everyone:F /T >nul 2>&1
echo Done!
echo.

echo [4/5] Fixing asset paths in views...
powershell -ExecutionPolicy Bypass -File fix-assets.ps1
echo Done!
echo.

echo [5/5] Optimizing application...
C:\xampp\php\php.exe artisan optimize
echo Done!
echo.

echo ========================================
echo Asset Fix Complete!
echo ========================================
echo.
echo Please restart your server using run-server.bat
echo.
pause
