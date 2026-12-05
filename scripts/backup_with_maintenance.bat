@echo off
cd /d "%~dp0.."

echo [%date% %time%] Iniciando modo mantenimiento... >> storage\logs\backups.log
"C:\xampp\php\php.exe" artisan down --message="Respaldo programado, sistema en mantenimiento temporal." --retry=60 >> storage\logs\backups.log 2>&1

if %ERRORLEVEL% neq 0 (
    echo [%date% %time%] Error al activar modo mantenimiento. >> storage\logs\backups.log
    exit /b %ERRORLEVEL%
)

echo [%date% %time%] Ejecutando respaldo de base de datos... >> storage\logs\backups.log
"C:\xampp\php\php.exe" artisan backup:run >> storage\logs\backups.log 2>&1

if %ERRORLEVEL% neq 0 (
    echo [%date% %time%] Error durante el respaldo. Restaurando servicio... >> storage\logs\backups.log
    "C:\xampp\php\php.exe" artisan up >> storage\logs\backups.log 2>&1
    exit /b %ERRORLEVEL%
)

echo [%date% %time%] Restaurando servicio... >> storage\logs\backups.log
"C:\xampp\php\php.exe" artisan up >> storage\logs\backups.log 2>&1

echo [%date% %time%] Proceso finalizado correctamente. >> storage\logs\backups.log
