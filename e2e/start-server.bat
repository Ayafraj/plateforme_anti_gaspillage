@echo off
REM Lance l'application sur http://127.0.0.1:8002 branchee sur la base de test (laisser cette fenetre ouverte)
call "%~dp0env.bat"
if errorlevel 1 exit /b 1
pushd "%~dp0.."
php -S 127.0.0.1:8002 -t public
popd
