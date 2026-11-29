@echo off
rem Runs the app on an Android phone connected by USB cable, against the Laravel
rem server on this computer. Start the server first (php artisan serve), then
rem double-click this file or run: run-phone.cmd
setlocal
cd /d "%~dp0"
for %%i in ("%~dp0..\backend") do set "BACKEND=%%~fi"
rem adb from the Android SDK, used when adb is not on PATH.
set "PATH=%PATH%;%LOCALAPPDATA%\Android\Sdk\platform-tools"

echo.
echo [1/3] Checking the server...
set "STATUS="
for /f %%c in ('curl -s -o nul -w "%%{http_code}" http://localhost:8000/up') do set "STATUS=%%c"
if not "%STATUS%"=="200" goto no_server
echo       OK

echo [2/3] Checking the phone...
where adb >nul 2>&1
if errorlevel 1 goto no_adb
adb start-server >nul 2>&1
set "TRIES=0"

:find_phone
set "SERIAL="
set "UNAUTHORIZED="
for /f "tokens=1,2" %%a in ('adb devices 2^>nul') do (
  if "%%b"=="device" set "SERIAL=%%a"
  if "%%b"=="unauthorized" set "UNAUTHORIZED=%%a"
)
if not "%SERIAL%"=="" goto reverse
if not "%UNAUTHORIZED%"=="" goto unauthorized
rem A phone plugged in a moment ago can take a few seconds to show up.
set /a TRIES+=1
if %TRIES% lss 3 (
  ping -n 3 127.0.0.1 >nul
  goto find_phone
)
goto no_phone

:reverse
rem The phone's localhost:8000 now reaches this computer's server through the cable.
adb -s %SERIAL% reverse tcp:8000 tcp:8000 >nul
if errorlevel 1 goto reverse_failed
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

:no_adb
echo.
echo   [X] adb was not found.
echo       Run:  flutter doctor -v   and send a picture of the "Android toolchain" part.
echo.
pause
exit /b 1

:unauthorized
echo.
echo   [X] The phone is connected but has not allowed this computer yet.
echo       1. Unlock the phone.
echo       2. A message "Allow USB debugging?" appears: tap Allow.
echo          No message? Unplug the cable and plug it in again.
echo.
echo       Then press any key here to try again.
pause >nul
set "TRIES=0"
goto find_phone

:no_phone
echo.
echo   [X] The phone is not connected. adb sees:
echo.
adb devices
echo       1. Plug the phone into the computer with the USB cable.
echo       2. Unlock the phone. If it asks "Allow USB debugging?", tap Allow.
echo       3. Some cables only charge: try another cable or USB port.
echo       4. On the phone: Settings, Developer options, USB debugging must be on.
echo.
echo       Then press any key here to try again.
pause >nul
set "TRIES=0"
goto find_phone

:reverse_failed
echo.
echo   [X] Could not link port 8000 to the phone.
echo       Unplug the cable, plug it in again, then press any key here to try again.
pause >nul
set "TRIES=0"
goto find_phone
