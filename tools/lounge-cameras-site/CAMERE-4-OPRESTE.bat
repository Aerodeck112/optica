@echo off
chcp 65001 >nul
schtasks /delete /tn "AW Camere Lounge (site)" /f
schtasks /delete /tn "AW Camere Lounge (site, pornire)" /f
powershell -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name='php.exe'\" | Where-Object { $_.CommandLine -like '*aw-camere.php*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }" >nul 2>&1
echo Programul camerelor a fost oprit si nu mai porneste automat. Pentru repornire: CAMERE-2-PORNIRE-AUTOMATA.bat
pause
