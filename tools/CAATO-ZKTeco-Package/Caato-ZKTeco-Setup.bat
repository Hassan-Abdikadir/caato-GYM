@echo off
title CAATO GYM - Standalone ZKTeco Auto-Service (No PHP Needed)
echo ============================================================
echo   CAATO FITNESS GYM - Branch 1 Auto-Installer
echo   ZKTeco: 192.168.100.252:4370  |  SN: BRE2222560016
echo   Cloud : https://caato-gym.vercel.app
echo ============================================================
echo.

set "APPDIR=%ProgramData%\CaatoZKTeco"
if not exist "%APPDIR%" mkdir "%APPDIR%" 2>nul
if not exist "%APPDIR%" set "APPDIR=%LOCALAPPDATA%\CaatoZKTeco"
if not exist "%APPDIR%" mkdir "%APPDIR%"

set "PS1=%APPDIR%\caato-zkteco-service.ps1"
set "VBS=%APPDIR%\run-hidden.vbs"
set "LOG=%APPDIR%\bridge.log"

powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "$m = '###PS1_' + 'START###'; $raw = Get-Content -LiteralPath '%~f0' -Raw; $ps = ($raw -split $m, 2)[1].Trim(); $ps = $ps.Replace('__LOG_PATH__', '%LOG%'); Set-Content -LiteralPath '%PS1%' -Value $ps -Encoding UTF8"

> "%VBS%" echo Set WshShell = CreateObject("WScript.Shell")
>> "%VBS%" echo WshShell.Run "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""%PS1%""", 0, False

schtasks /create /tn "CAATO-ZKTeco-Service" /tr "wscript.exe \"%VBS%\"" /sc onlogon /rl highest /f >nul 2>&1
if errorlevel 1 (
    copy "%VBS%" "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\CAATO-ZKTeco-Service.vbs" >nul
)
wscript.exe "%VBS%"

echo.
echo [OK] Installed to %APPDIR% and running silently!
echo Log file: %LOG%
echo Even after PC restart, it starts automatically with zero clicks.
echo ============================================================
pause
exit /b 0

###PS1_START###
$ErrorActionPreference = 'SilentlyContinue'
$ip = '192.168.100.252'
$port = 4370
$sn = 'BRE2222560016'
$cloud = 'https://caato-gym.vercel.app'
$log = '__LOG_PATH__'

$created = $false
$mtx = New-Object System.Threading.Mutex($true, 'Local\CaatoZKTecoBridgeMutex', [ref]$created)
if (-not $created) { exit 0 }

[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

function Write-Log([string]$m) {
    try { Add-Content -Path $log -Value ("$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss') " + $m) } catch {}
}

function Zk-Checksum([byte[]]$p) {
    $s = 0
    for ($i = 0; $i -lt $p.Length; $i += 2) {
        $v = [int]$p[$i] + $(if ($i + 1 -lt $p.Length) { [int]$p[$i + 1] -shl 8 } else { 0 })
        $s += $v
        if ($s -gt 0xFFFF) { $s = ($s -band 0xFFFF) + ($s -shr 16) }
    }
    return ((-bnot $s) -band 0xFFFF)
}

function Zk-Pkt([int]$cmd, [int]$sid, [int]$rid, [byte[]]$data = @()) {
    $b = New-Object byte[] (8 + $data.Length)
    [BitConverter]::GetBytes([uint16]$cmd).CopyTo($b, 0)
    [BitConverter]::GetBytes([uint16]$sid).CopyTo($b, 4)
    [BitConverter]::GetBytes([uint16]$rid).CopyTo($b, 6)
    if ($data.Length -gt 0) { $data.CopyTo($b, 8) }
    [BitConverter]::GetBytes([uint16](Zk-Checksum $b)).CopyTo($b, 2)
    return $b
}

Write-Log "Service started for ${ip}:${port} SN=${sn}"

while ($true) {
    try {
        $udp = New-Object System.Net.Sockets.UdpClient
        $udp.Client.ReceiveTimeout = 5000
        $ep = New-Object System.Net.IPEndPoint([Net.IPAddress]::Parse($ip), $port)
        $pkt = Zk-Pkt 1000 0 0
        [void]$udp.Send($pkt, $pkt.Length, $ep)
        $rep = New-Object System.Net.IPEndPoint([Net.IPAddress]::Any, 0)
        $buf = $udp.Receive([ref]$rep)
        if ($buf.Length -lt 8) { $udp.Close(); Start-Sleep 5; continue }

        $sid = [BitConverter]::ToUInt16($buf, 4)
        $rid = [BitConverter]::ToUInt16($buf, 6) + 1
        $reg = Zk-Pkt 500 $sid $rid ([BitConverter]::GetBytes([uint32]9))
        [void]$udp.Send($reg, $reg.Length, $ep)
        try { [void]$udp.Receive([ref]$rep) } catch {}

        try {
            Invoke-RestMethod "$cloud/iclock/cdata?SN=$sn" -TimeoutSec 10 | Out-Null
            Write-Log "Connected ${ip}:${port} & Cloud OK"
        } catch {
            Write-Log "Cloud handshake failed"
        }

        $udp.Client.ReceiveTimeout = 2000
        $lastPoll = [DateTime]::UtcNow
        $lastPing = [DateTime]::UtcNow

        while ($true) {
            try {
                $ev = $udp.Receive([ref]$rep)
                if ($ev.Length -ge 10) {
                    $lastPing = [DateTime]::UtcNow
                    $ecmd = [BitConverter]::ToUInt16($ev, 0)
                    $etype = [BitConverter]::ToUInt16($ev, 4)
                    if ($ecmd -eq 500 -and ($etype -in 1, 8, 32)) {
                        $raw = [Text.Encoding]::ASCII.GetString($ev, 8, [Math]::Min(24, $ev.Length - 8)).Trim([char]0)
                        $pin = if ($raw -match '^([A-Za-z0-9_-]{1,24})') { $Matches[1] } elseif ($ev.Length -ge 10) { [string][BitConverter]::ToUInt16($ev, 8) } else { '' }
                        if ($pin -and $pin -ne '0') {
                            $ts = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')
                            $body = "$pin`t$ts`t0`t1`t0`t0`n"
                            try {
                                $r = Invoke-RestMethod -Method Post -Uri "$cloud/iclock/cdata?SN=$sn&table=ATTLOG" -Body $body -ContentType 'text/plain' -TimeoutSec 10
                                Write-Log "Touch PIN=$pin => $r"
                            } catch {
                                Write-Log "Touch PIN=$pin post error"
                            }
                        }
                    }
                    $ack = Zk-Pkt 2000 $sid 0
                    [void]$udp.Send($ack, $ack.Length, $ep)
                }
            } catch {}

            if (([DateTime]::UtcNow - $lastPoll).TotalSeconds -ge 6) {
                $lastPoll = [DateTime]::UtcNow
                try {
                    $cmds = Invoke-RestMethod "$cloud/iclock/getrequest?SN=$sn" -TimeoutSec 10
                    if ($cmds -match 'C:(\d+):.*AC_UNLOCK') {
                        $rid++
                        $ul = Zk-Pkt 31 $sid $rid ([BitConverter]::GetBytes([uint32]5))
                        [void]$udp.Send($ul, $ul.Length, $ep)
                        $ackBody = "ID=$($Matches[1])&Return=0&CMD=DATA`n"
                        try {
                            Invoke-RestMethod -Method Post -Uri "$cloud/iclock/devicecmd?SN=$sn" -Body $ackBody -ContentType 'text/plain' -TimeoutSec 10 | Out-Null
                            Write-Log "Door UNLOCKED (CMD #$($Matches[1]))"
                        } catch {}
                    }
                } catch {}
            }

            if (([DateTime]::UtcNow - $lastPing).TotalSeconds -ge 25) {
                $lastPing = [DateTime]::UtcNow
                $rid++
                $pg = Zk-Pkt 1100 $sid $rid
                [void]$udp.Send($pg, $pg.Length, $ep)
            }
        }
    } catch {
        Write-Log "Retry 5s ($($_.Exception.Message))"
        Start-Sleep 5
    }
}
