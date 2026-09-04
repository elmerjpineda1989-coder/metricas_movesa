@echo off
:: ============================================================
:: commit-metricas.bat
:: Git add + commit con timestamp + push origin main
:: y SINCRONIZACION de archivos a PRODUCCION (robocopy).
:: Proyecto: C:\xampp\htdocs\metricas
:: ============================================================

:: ---- Configuracion (editar aqui si cambia) ----
set "LOCAL=C:\xampp\htdocs\metricas"
set "PROD=\\192.168.1.70\c$\xampp\htdocs\metricas"
set "PRODURL=https://www.web.grupomovesa.com/metricas"

cd /d %LOCAL%

:: Verificar acceso al repositorio
git status --short > nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] No se pudo acceder al repositorio git.
    pause
    exit /b 1
)

:: Verificar si hay algo que commitear
git status --short | findstr /r "." > nul 2>&1
if %errorlevel% neq 0 (
    echo [INFO] No hay cambios en git. Se sincroniza produccion de todos modos.
    goto :deploy
)

:: Timestamp
for /f "tokens=1-5 delims=/ " %%a in ('date /t') do set FECHA=%%c-%%b-%%a
for /f "tokens=1-2 delims=: " %%a in ('time /t') do set HORA=%%a:%%b

:: Stage
git add .
if %errorlevel% neq 0 (
    echo [ERROR] Fallo en git add .
    pause
    exit /b 1
)

:: Contar archivos
for /f %%c in ('git diff --name-only --cached ^| find /c /v ""') do set NFILES=%%c

:: Commit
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

:: Push (si falla, avisa pero continua con el despliegue)
echo.
echo Haciendo push a origin main...
git push origin main
if %errorlevel% neq 0 (
    echo [ADVERTENCIA] Fallo en git push. Se continua con el despliegue a produccion.
) else (
    echo [OK] Push a origin main completado.
)

:deploy
:: ============================================================
:: Sincronizar a PRODUCCION con robocopy.
::  - Copia solo lo que cambio (robocopy omite lo identico)
::  - /E incluye subcarpetas (app, public, sql)
::  - Excluye .git / memoria / documentos e imagenes pesados
:: ============================================================
echo.
echo Sincronizando a produccion:
echo   %PROD%
echo.
echo (Si Windows pide credenciales para la ruta de red, autorizalas.)
echo.
robocopy "%LOCAL%" "%PROD%" /E ^
  /XD ".git" ".memory" ".claude" ^
  /XF "*.pptx" "*.potx" "*.docx" "*.dotx" "*.xlsx" "*.xlsm" "*.xltx" "*.xls" "*.pdf" "*.jpg" "*.jpeg" "*.png" "*.gif" "~$*" "*.log" "commit-metricas.bat" ^
  /R:2 /W:3 /NFL /NDL /NP
set RC=%errorlevel%
echo.
if %RC% geq 8 (
    echo [ERROR] robocopy no pudo copiar todo a produccion ^(codigo %RC%^).
    echo         Verifica el acceso a: %PROD%
    echo         El recurso c$ requiere permisos de administrador sobre 192.168.1.70.
) else (
    echo [OK] Produccion sincronizada ^(codigo robocopy %RC%^).
)

:abrir
:: Abrir produccion para verificar
echo.
echo Abriendo produccion: %PRODURL%
start "" "%PRODURL%"

echo.
echo [OK] Proceso completado.
echo.
git log --oneline -3
echo.
pause
exit /b 0
