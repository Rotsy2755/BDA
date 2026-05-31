@echo off
REM ========================================
REM  REDEMARRAGE COMPLET - DECONNEXION FIX
REM ========================================

echo.
echo ======================================
echo  ARRET DES PROCESSUS PHP EN COURS...
echo ======================================
echo.

REM Tuer tous les processus PHP
taskkill /F /IM php.exe 2>nul
if %errorlevel% equ 0 (
    echo [OK] Processus PHP tues avec succes
) else (
    echo [INFO] Aucun processus PHP a tuer ou deja arretes
)

echo.
echo ======================================
echo  VIDAGE DU CACHE SYMFONY...
echo ======================================
echo.

cd /d "%~dp0"
C:\wamp64\bin\php\php8.3.6\php.exe bin/console cache:clear

echo.
echo ======================================
echo  DEMARRAGE DU SERVEUR...
echo ======================================
echo.
echo Serveur demarre sur: http://localhost:8000
echo Appuyez sur Ctrl+C pour arreter le serveur
echo.
echo TESTEZ LA DECONNEXION MAINTENANT!
echo ======================================
echo.

REM Démarrer le serveur
C:\wamp64\bin\php\php8.3.6\php.exe -S localhost:8000 -t public
