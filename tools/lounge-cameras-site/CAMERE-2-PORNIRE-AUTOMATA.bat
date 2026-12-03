@echo off
chcp 65001 >nul
cd /d "%~dp0"
schtasks /create /tn "AW Camere Lounge (site)" /tr "wscript.exe \"%~dp0camere-ascuns.vbs\"" /sc minute /mo 5 /f
schtasks /create /tn "AW Camere Lounge (site, pornire)" /tr "wscript.exe \"%~dp0camere-ascuns.vbs\"" /sc onlogon /f
if errorlevel 1 (
  echo Nu s-a putut crea pornirea automata. Rulati fisierul cu clic dreapta - "Run as administrator".
) else (
  echo Gata: programul camerelor porneste odata cu Windows si, daca se opreste, este repornit in cel mult 5 minute.
  echo Trimite poze doar cat timp televizorul din lounge afiseaza camerele.
  wscript "%~dp0camere-ascuns.vbs"
)
pause
