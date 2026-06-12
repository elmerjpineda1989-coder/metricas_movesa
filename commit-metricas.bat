@echo off
:: ============================================================
:: commit-metricas.bat
:: Git add + commit con timestamp + push origin main
:: Proyecto: C:\xampp\htdocs\metricas
:: ============================================================

cd /d C:\xampp\htdocs\metricas

:: Verificar que hay cambios
git status --short > nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] No se pudo acceder al repositorio git.
    pause
    exit /b 1
)

:: Obtener lista de archivos modificados
for /f "delims=" %%i in ('git status --short') do (
    set "CHANGED=%%i"
    goto :got_changes
)
:got_changes

:: Verificar si hay algo que commitear
git diff --quiet --cached 2>nul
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

:: Commit con mensaje automático
set MSG=update: %FECHA% %HORA% · %NFILES% archivo(s) modificado(s)
echo.
echo Commiteando: %MSG%
echo.

git commit -m "%MSG%"
if %errorlevel% neq 0 (
    echo [ERROR] Fallo en git commit.
    pause
    exit /b 1
)

:: Push
echo.
echo Haciendo push a origin main...
git push origin main
if %errorlevel% neq 0 (
    echo [ERROR] Fallo en git push. Verifica tu conexion y credenciales.
    pause
    exit /b 1
)

echo.
echo [OK] Commit y push completados exitosamente.
echo.
git log --oneline -3
echo.
pause
