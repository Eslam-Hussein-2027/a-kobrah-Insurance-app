@echo off
rem Runs the app in Chrome on this computer, against the Laravel server on this
rem computer. Start the server first (php artisan serve), then double-click this
rem file or run: run-chrome.cmd
setlocal
cd /d "%~dp0"
for %%i in ("%~dp0..\backend") do set "BACKEND=%%~fi"

echo.
echo [1/2] Checking the server...
set "STATUS="
for /f %%c in ('curl -s -o nul -w "%%{http_code}" http://localhost:8000/up') do set "STATUS=%%c"
if not "%STATUS%"=="200" goto no_server
echo       OK

echo [2/2] Starting the app in Chrome...
call flutter run -d chrome --dart-define=API_BASE_URL=http://localhost:8000/api/v1
goto :eof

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
