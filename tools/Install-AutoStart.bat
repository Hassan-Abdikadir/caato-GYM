@echo off
title CAATO GYM - Install ZKTeco Auto-Start (192.168.100.252:4370)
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
echo   CAATO GYM - Installing Silent Auto-Start
echo   Device : 192.168.100.252:4370 (SN: BRE2222560016)
echo   Cloud  : https://caato-gym.vercel.app
echo ============================================================
echo.

echo Checking ZKTeco LAN & Cloud Connectivity...
ping -n 1 -w 1500 192.168.100.252 >nul 2>&1 && (echo [OK] ZKTeco 192.168.100.252 reachable on LAN.) || (echo [WARN] 192.168.100.252 did not reply to ping yet - bridge will keep retrying.)
"%PHP_BIN%" "%~dp0zkteco-bridge.php" BRE2222560016 >nul 2>&1 && (echo [OK] Cloud https://caato-gym.vercel.app reachable.) || (echo [WARN] Check internet connection!)
echo.

set "BRIDGE=%~dp0zkteco-bridge.php"
set "VBS=%~dp0Run-ZKTeco-Hidden.vbs"
set "CMD=""%PHP_BIN%"" ""%BRIDGE%"" --pull 192.168.100.252 BRE2222560016 4370"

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
