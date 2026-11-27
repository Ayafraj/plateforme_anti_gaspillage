@echo off
REM ============================================================
REM  A MODIFIER UNE SEULE FOIS :
REM  1. Ouvrir le fichier .env (ou .env.local) du projet
REM  2. Copier la valeur de DATABASE_URL
REM  3. La coller ci-dessous a la place de l'exemple
REM  4. Remplacer le nom de la base par  anti_gaspillage_test
REM  (la base de developpement anti_gaspillage ne doit JAMAIS apparaitre ici)
REM ============================================================
set "DATABASE_URL=mysql://root:@127.0.0.1:3306/anti_gaspillage_test?serverVersion=10.4.22-MariaDB&charset=utf8mb4"
set "E2E_BASE_URL=http://127.0.0.1:8002"

echo "%DATABASE_URL%" | findstr /c:"anti_gaspillage_test" >nul
if errorlevel 1 (
  echo ERREUR : DATABASE_URL doit pointer vers la base anti_gaspillage_test. Modifier e2e\env.bat
  exit /b 1
)
exit /b 0
