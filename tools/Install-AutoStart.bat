@echo off
title CAATO GYM - Install ZKTeco Bridge Auto-Start
echo ============================================================
echo   CAATO GYM - Auto-Start Installer (No Manual Click Needed)
echo ============================================================
echo.
echo Select Connection Mode for Auto-Start:
echo   [1] HTTP ADMS Relay (Port 8080)
echo   [2] Offline LAN Pull (Port 4370)
echo.
set /p mode="Choose 1 or 2: "

set "BRIDGE=%~dp0zkteco-bridge.php"
set "VBS=%~dp0Run-ZKTeco-Hidden.vbs"

if "%mode%"=="2" (
    set /p devip="Enter ZKTeco Device IP (e.g. 192.168.1.201): "
    set /p devsn="Enter ZKTeco Serial Number (e.g. BRE2222560016): "
    set "CMD=php ""%BRIDGE%"" --pull %devip% %devsn%"
) else (
    set "CMD=php -S 0.0.0.0:8080 ""%BRIDGE%"""
)

> "%VBS%" echo Set WshShell = CreateObject("WScript.Shell")
>> "%VBS%" echo WshShell.Run "%CMD%", 0, False

schtasks /create /tn "CAATO-ZKTeco-Bridge" /tr "wscript.exe \"%VBS%\"" /sc onlogon /rl highest /f >nul 2>&1
if errorlevel 1 (
    copy "%VBS%" "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\CAATO-ZKTeco-Bridge.vbs" >nul
)

wscript.exe "%VBS%"
echo.
echo DONE! ZKTeco Bridge is now running SILENTLY in the background
echo and will auto-start every time this Windows PC turns on.
echo ============================================================
pause
