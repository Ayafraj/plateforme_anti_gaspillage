@echo off
setlocal enabledelayedexpansion
set "E2E_DIR=%~dp0"
pushd "%E2E_DIR%.."
if not exist e2e\results mkdir e2e\results

echo ===== 1/4 PHPUnit : tests unitaires et d'integration =====
php vendor\bin\phpunit --testdox > e2e\results\phpunit.txt 2>&1
set "RC_PHPUNIT=!errorlevel!"
findstr /r /c:"^OK" /c:"^Tests:" /c:"FAILURES" /c:"ERRORS" e2e\results\phpunit.txt

call "%E2E_DIR%env.bat"
if errorlevel 1 ( popd & exit /b 1 )

echo ===== 2/4 Reinitialisation de la base de test E2E =====
call "%E2E_DIR%reset-db.bat"
if errorlevel 1 ( popd & exit /b 1 )

echo ===== 3/4 Serveur de test + Playwright =====
start "e2e-php-server" /B php -S 127.0.0.1:8002 -t public > e2e\results\serveur.log 2>&1
timeout /t 5 /nobreak >nul
pushd "%E2E_DIR%"
call npx playwright test
set "RC_PW=!errorlevel!"
popd

echo ===== 4/4 Newman : collection API (si installe) =====
set "RC_NEWMAN=0"
where newman >nul 2>&1
if "!errorlevel!"=="0" (
  call newman run "%E2E_DIR%AntiGaspillage_API_Semaine8.postman_collection.json" --env-var "baseUrl=%E2E_BASE_URL%" > e2e\results\newman.txt 2>&1
  set "RC_NEWMAN=!errorlevel!"
  findstr /c:"assertions" /c:"failed" e2e\results\newman.txt
) else (
  echo Newman non installe : etape ignoree
)

for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":8002" ^| findstr "LISTENING"') do taskkill /PID %%p /F >nul 2>&1

echo.
echo ===== BILAN DE LA REGRESSION =====
echo PHPUnit    : code !RC_PHPUNIT!   (0 = OK)
echo Playwright : code !RC_PW!   (0 = OK)
echo Newman     : code !RC_NEWMAN!   (0 = OK ou ignore)
echo Rapport HTML Playwright : e2e\playwright-report\index.html
popd
set /a TOTAL=!RC_PHPUNIT!+!RC_PW!+!RC_NEWMAN!
if not "!TOTAL!"=="0" exit /b 1
exit /b 0
