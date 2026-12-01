@echo off
rem Opens the admin dashboard on this computer, against the Laravel server on this computer.
rem Start the server first (php artisan serve), then double-click this file or run: run-admin.cmd
setlocal
cd /d "%~dp0"
for %%i in ("%~dp0..\backend") do set "BACKEND=%%~fi"

echo.
echo [1/3] Checking Node.js...
where node >nul 2>&1
if errorlevel 1 goto no_node
set "NODE_MAJOR=0"
for /f "tokens=1 delims=v." %%m in ('node -v') do set "NODE_MAJOR=%%m"
if %NODE_MAJOR% lss 20 goto old_node
for /f %%v in ('node -v') do echo       OK - %%v

echo [2/3] Checking the server...
set "STATUS="
for /f %%c in ('curl -s -o nul -w "%%{http_code}" http://localhost:8000/up') do set "STATUS=%%c"
if not "%STATUS%"=="200" goto no_server
echo       OK

if exist node_modules goto start
echo       Installing the dashboard's packages, first time only - a few minutes...
call npm install
if errorlevel 1 goto install_failed

:start
echo [3/3] Opening the dashboard in the browser...
echo       Keep this window open while you use the dashboard.
echo.
call npm run dev -- --open /login
goto :eof

:no_node
echo.
echo   [X] Node.js is not installed.
echo       1. Open https://nodejs.org and download the "LTS" version.
echo       2. Install it with the default options.
echo       3. Close this window, open a new PowerShell, and run this file again.
echo.
pause
exit /b 1

:old_node
echo.
echo   [X] Node.js is too old. Install the "LTS" version from https://nodejs.org
echo       then open a new PowerShell and run this file again.
echo.
pause
exit /b 1

:no_server
echo.
echo   [X] The server is not running.
echo       Open another PowerShell window and run these two commands:
echo.
echo         cd "%BACKEND%"
echo         php artisan serve
echo.
echo       Keep that window open, then run this file again.
echo.
pause
exit /b 1

:install_failed
echo.
echo   [X] The packages could not be installed. Take a picture of the red lines above and send it.
echo.
pause
exit /b 1
