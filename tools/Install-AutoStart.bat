@echo off
title CAATO GYM - Install ZKTeco Auto-Start (192.168.100.252:4370)
echo ============================================================
echo   CAATO GYM - Installing Silent Auto-Start
echo   Device : 192.168.100.252:4370 (SN: BRE2222560016)
echo   Cloud  : https://caato-gym.vercel.app
echo ============================================================
echo.

set "BRIDGE=%~dp0zkteco-bridge.php"
set "VBS=%~dp0Run-ZKTeco-Hidden.vbs"
set "CMD=php ""%BRIDGE%"" --pull 192.168.100.252 BRE2222560016 4370"

> "%VBS%" echo Set WshShell = CreateObject("WScript.Shell")
>> "%VBS%" echo WshShell.Run "%CMD%", 0, False

schtasks /create /tn "CAATO-ZKTeco-Bridge" /tr "wscript.exe \"%VBS%\"" /sc onlogon /rl highest /f >nul 2>&1
if errorlevel 1 (
    copy "%VBS%" "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\CAATO-ZKTeco-Bridge.vbs" >nul
)

wscript.exe "%VBS%"
echo.
echo DONE! CAATO ZKTeco Bridge (192.168.100.252:4370) is now running
echo SILENTLY in the background and will auto-start on every boot!
echo ============================================================
pause
