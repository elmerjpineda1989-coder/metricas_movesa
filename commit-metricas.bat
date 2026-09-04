@echo off
:: ============================================================
:: commit-metricas.bat
:: Git add + commit con timestamp + push origin main
:: y despliegue de los archivos con cambios a PRODUCCION.
:: Proyecto: C:\xampp\htdocs\metricas
:: ============================================================

:: ---- Configuracion de produccion (editar aqui si cambia) ----
set "PROD=\\192.168.1.70\c$\xampp\htdocs\metricas"
set "PRODURL=https://www.web.grupomovesa.com/metricas"

cd /d C:\xampp\htdocs\metricas

:: Verificar que hay cambios
git status --short > nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] No se pudo acceder al repositorio git.
    pause
    exit /b 1
)

:: Verificar si hay algo que commitear
git status --short | findstr /r "." > nul 2>&1
if %errorlevel% neq 0 (
    echo [INFO] No hay cambios pendientes para commitear.
    pause
    exit /b 0
)

:: Generar timestamp
for /f "tokens=1-5 delims=/ " %%a in ('date /t') do set FECHA=%%c-%%b-%%a
for /f "tokens=1-2 delims=: " %%a in ('time /t') do set HORA=%%a:%%b

:: Stage todo
git add .
if %errorlevel% neq 0 (
    echo [ERROR] Fallo en git add .
    pause
    exit /b 1
)

:: Contar archivos modificados
for /f %%c in ('git diff --name-only --cached ^| find /c /v ""') do set NFILES=%%c

:: Commit con mensaje automatico
set MSG=update: %FECHA% %HORA% - %NFILES% archivo(s) modificado(s)
echo.
echo Commiteando: %MSG%
echo.
git commit -m "%MSG%"
if %errorlevel% neq 0 (
    echo [ERROR] Fallo en git commit.
    pause
    exit /b 1
)

:: Push (si falla, avisa pero continua con el despliegue a produccion)
echo.
echo Haciendo push a origin main...
git push origin main
if %errorlevel% neq 0 (
    echo [ADVERTENCIA] Fallo en git push. Se continua con el despliegue a produccion.
) else (
    echo [OK] Push a origin main completado.
)

:: ============================================================
:: Despliegue a PRODUCCION: copiar solo los archivos con cambios
:: del ultimo commit, manteniendo la estructura de carpetas.
:: ============================================================
echo.
echo Copiando archivos con cambios a produccion:
echo   %PROD%
echo.
if not exist "%PROD%\" (
    echo [ADVERTENCIA] No se alcanza la ruta de produccion. Verifica la red/permisos.
    goto :abrir
)

for /f "tokens=1,* delims=	 " %%a in ('git diff-tree --no-commit-id --name-status -r HEAD') do call :copyfile "%%a" "%%b"

:abrir
:: Abrir la URL de produccion para verificar lo subido
echo.
echo Abriendo produccion para verificar: %PRODURL%
start "" "%PRODURL%"

echo.
echo [OK] Proceso completado.
echo.
git log --oneline -3
echo.
pause
exit /b 0

:: ------------------------------------------------------------
:: Subrutina: copia/borra un archivo en produccion
::   %1 = estado git (A/M/D...)   %2 = ruta relativa
:: ------------------------------------------------------------
:copyfile
setlocal enabledelayedexpansion
set "ST=%~1"
set "REL=%~2"
set "REL=!REL:/=\!"
set "DEST=%PROD%\!REL!"
if /I "!ST:~0,1!"=="D" (
    if exist "!DEST!" del /f /q "!DEST!"
    echo   [DEL] !REL!
    endlocal & goto :eof
)
:: Crear carpeta destino si no existe
for %%D in ("!DEST!") do set "DDIR=%%~dpD"
if not exist "!DDIR!" mkdir "!DDIR!" 2>nul
copy /Y "!REL!" "!DEST!" >nul
if errorlevel 1 (echo   [ERR] !REL!) else (echo   [OK ] !REL!)
endlocal & goto :eof
