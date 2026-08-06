@echo off
echo ========================================
echo Clear All Caches
echo ========================================
echo.

echo Clearing configuration cache...
C:\xampp\php\php.exe artisan config:clear
echo Done!
echo.

echo Clearing application cache...
C:\xampp\php\php.exe artisan cache:clear
echo Done!
echo.

echo Clearing route cache...
C:\xampp\php\php.exe artisan route:clear
echo Done!
echo.

echo Clearing compiled views...
C:\xampp\php\php.exe artisan view:clear
echo Done!
echo.

echo Clearing all optimization...
C:\xampp\php\php.exe artisan optimize:clear
echo Done!
echo.

echo ========================================
echo All Caches Cleared!
echo ========================================
echo.
pause
