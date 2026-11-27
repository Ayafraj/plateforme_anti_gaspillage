@echo off
REM Recree la base de test E2E avec les fixtures (donnees identiques a chaque execution)
call "%~dp0env.bat"
if errorlevel 1 exit /b 1
pushd "%~dp0.."
php bin/console doctrine:database:create --if-not-exists > "%TEMP%\e2e_db.txt" 2>&1
findstr /c:"anti_gaspillage_test" "%TEMP%\e2e_db.txt" >nul
if errorlevel 1 (
  echo ERREUR : la console n'utilise pas la base anti_gaspillage_test. Arret de securite.
  type "%TEMP%\e2e_db.txt"
  popd
  exit /b 1
)
type "%TEMP%\e2e_db.txt"
php bin/console doctrine:schema:drop --full-database --force
php bin/console doctrine:schema:create
php bin/console doctrine:fixtures:load --no-interaction
popd
exit /b 0
