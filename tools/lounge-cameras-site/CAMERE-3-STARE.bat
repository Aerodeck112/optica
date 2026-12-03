@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo === Ultimele mesaje ale programului camerelor (camere.log) ===
if exist camere.log (
  powershell -NoProfile -Command "Get-Content -Tail 25 -Encoding UTF8 '%~dp0camere.log'"
) else (
  echo Programul nu a scris inca nimic. Porniti CAMERE-2-PORNIRE-AUTOMATA.bat.
)
echo.
powershell -NoProfile -Command "if (Get-CimInstance Win32_Process -Filter \"Name='php.exe'\" | Where-Object { $_.CommandLine -like '*aw-camere.php*' }) { exit 0 } else { exit 1 }" && echo Stare: programul camerelor RULEAZA. || echo Stare: programul camerelor NU ruleaza - porniti CAMERE-2-PORNIRE-AUTOMATA.bat
pause
