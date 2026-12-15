@echo off
title CAATO GYM - ZKTeco Bridge (192.168.100.252:4370 - BRE2222560016)
set "PHP_BIN=php"
where php >nul 2>&1 || (
    if exist "C:\xampp\php\php.exe" (set "PHP_BIN=C:\xampp\php\php.exe") ^
    else if exist "D:\xampp\php\php.exe" (set "PHP_BIN=D:\xampp\php\php.exe") ^
    else if exist "C:\php\php.exe" (set "PHP_BIN=C:\php\php.exe") ^
    else (
        echo ERROR: PHP not found! Please install XAMPP or PHP and try again.
        pause
        exit /b 1
    )
)
echo ============================================================
echo   CAATO FITNESS GYM - ZKTeco Bridge Ready
echo   Device IP : 192.168.100.252  Port: 4370
echo   Serial SN : BRE2222560016
echo   Cloud     : https://caato-gym.vercel.app
echo ============================================================
echo.
"%PHP_BIN%" "%~dp0zkteco-bridge.php" --pull 192.168.100.252 BRE2222560016 4370
pause
