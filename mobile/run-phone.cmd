@echo off
rem Runs the app on an Android phone connected by USB cable, against the Laravel
rem server on this computer. Start the server first (php artisan serve), then
rem double-click this file or run: run-phone.cmd
setlocal
cd /d "%~dp0"
for %%i in ("%~dp0..\backend") do set "BACKEND=%%~fi"

echo.
echo [1/3] Checking the server...
set "STATUS="
for /f %%c in ('curl -s -o nul -w "%%{http_code}" http://localhost:8000/up') do set "STATUS=%%c"
if not "%STATUS%"=="200" goto no_server
echo       OK

echo [2/3] Checking the phone...
set "SERIAL="
for /f %%s in ('adb get-serialno 2^>nul') do set "SERIAL=%%s"
if "%SERIAL%"=="" goto no_phone
if "%SERIAL%"=="unknown" goto no_phone
rem The phone's localhost:8000 now reaches this computer's server through the cable.
adb -s %SERIAL% reverse tcp:8000 tcp:8000 >nul 2>&1
if errorlevel 1 goto no_phone
echo       OK - %SERIAL%

echo [3/3] Starting the app...
call flutter run -d %SERIAL% --dart-define=API_BASE_URL=http://localhost:8000/api/v1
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

:no_phone
echo.
echo   [X] The phone is not connected.
echo       1. Plug the phone into the computer with the USB cable.
echo       2. Unlock the phone. If it asks "Allow USB debugging?", tap Allow.
echo       3. Run this file again.
echo.
echo       Still not working? Run:  adb kill-server   then try again.
echo.
pause
exit /b 1
