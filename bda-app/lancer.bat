@echo off
echo ============================================
echo Lancement Application BDA avec WAMP
echo ============================================
echo.

REM Utiliser le PHP de WAMP (ajustez si besoin)
SET PHPPATH=C:\wamp64\bin\php\php8.3.6\php.exe

echo Verification de PHP...
"%PHPPATH%" -v | findstr "PHP"

echo.
echo Activation des extensions...
"%PHPPATH%" -m | findstr pdo

echo.
echo Cache en cours de vidage...
"%PHPPATH%" bin/console cache:clear

echo.
echo Demarrage du serveur sur http://localhost:8000
echo Appuyez sur Ctrl+C pour arreter
echo.

REM Lancer le serveur
"%PHPPATH%" -S localhost:8000 -t public

pause
