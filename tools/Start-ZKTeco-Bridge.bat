@echo off
title CAATO GYM - ZKTeco Local Bridge
echo ============================================================
echo   CAATO FITNESS GYM - ZKTeco Local Bridge
echo ============================================================
echo.
echo Select Connection Mode:
echo   [1] HTTP ADMS Relay (Port 8080 - Recommended for ADMS devices)
echo   [2] Offline LAN Pull (Port 4370 - For offline ZKTeco IP)
echo.
set /p mode="Choose 1 or 2: "
if "%mode%"=="2" (
    set /p devip="Enter ZKTeco Device IP (e.g. 192.168.1.201): "
    set /p devsn="Enter ZKTeco Serial Number (e.g. BRE2222560016): "
    php "%~dp0zkteco-bridge.php" --pull "%devip%" "%devsn%"
    pause
    exit /b
)
echo.
echo Your Reception PC Local IPv4 Addresses:
ipconfig | findstr /i "IPv4"
echo.
echo In ZKTeco Device Menu ^> Comm ^> Cloud Server Setting:
echo   Server Address : ^<PC IPv4 above^>
echo   Server Port    : 8080
echo   HTTPS          : OFF
echo ============================================================
echo.
php -S 0.0.0.0:8080 "%~dp0zkteco-bridge.php"
pause
