@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo === Proba programului camerelor ===
if not exist "%~dp0php\php.exe" (
  echo Fisierele trebuie puse in folderul agentului casei de marcat (C:\AW-Agent-Casa), langa folderul php.
  pause
  exit /b 1
)
if not exist "%~dp0camere.ini" (
  echo Lipseste camere.ini. Descarcati-l din panou: Ecrane afisare - Ecrane - Lounge - Mai mult - Program camere (receptie).
  pause
  exit /b 1
)
"%~dp0php\php.exe" -c "%~dp0php\php.ini" -d extension_dir="%~dp0php\ext" -d curl.cainfo="%~dp0php\cacert.pem" -d openssl.cafile="%~dp0php\cacert.pem" "%~dp0aw-camere.php" --once
echo.
echo Daca scrie "Trimise 4/4 camere", totul e in regula. In panou, la ecranul Lounge, apare starea programului.
pause
