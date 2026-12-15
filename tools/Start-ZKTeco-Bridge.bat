@echo off
title CAATO GYM - ZKTeco Bridge (192.168.100.252:4370 - BRE2222560016)
echo ============================================================
echo   CAATO FITNESS GYM - ZKTeco Bridge Ready
echo   Device IP : 192.168.100.252  Port: 4370
echo   Serial SN : BRE2222560016
echo   Cloud     : https://caato-gym.vercel.app
echo ============================================================
echo.
php "%~dp0zkteco-bridge.php" --pull 192.168.100.252 BRE2222560016 4370
pause
