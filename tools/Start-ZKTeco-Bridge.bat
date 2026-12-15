@echo off
title CAATO GYM - ZKTeco ADMS Local Bridge (Port 8080)
echo ============================================================
echo   CAATO FITNESS GYM - ZKTeco Local ADMS Bridge (Port 8080)
echo ============================================================
echo.
echo Your Reception PC Local IP Addresses:
ipconfig | findstr /i "IPv4"
echo.
echo Put one of those IPv4 addresses into your ZKTeco Device:
echo   Menu ^> Comm ^> Cloud Server Setting
echo   Server Address : ^<PC IPv4 above^>
echo   Server Port    : 8080
echo   HTTPS          : OFF
echo ============================================================
echo.
php -S 0.0.0.0:8080 "%~dp0zkteco-bridge.php"
pause
