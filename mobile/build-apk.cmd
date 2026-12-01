@echo off
rem Builds an Android app file (APK) to install on any Android phone, no cable needed.
rem The app talks to the Laravel server on this computer over the Wi-Fi, so the phone must be on the
rem same Wi-Fi. Start the server open to the network first:  php artisan serve --host=0.0.0.0 --port=8000
rem The computer's network address is built into the app: if it changes, build the file again.
setlocal
cd /d "%~dp0"
for %%i in ("%~dp0..\backend") do set "BACKEND=%%~fi"
set "OUT=%~dp0alarabia-insurance.apk"

echo.
echo [1/3] Finding this computer's address on the network...
set "IP="
for /f "usebackq delims=" %%a in (`powershell -NoProfile -Command "(Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -and $_.NetAdapter.Status -eq 'Up' } | Select-Object -First 1).IPv4Address | Select-Object -First 1 -ExpandProperty IPAddress"`) do set "IP=%%a"
if "%IP%"=="" goto no_network
echo       %IP%

echo [2/3] Checking the server can be reached from the network...
set "STATUS="
for /f %%c in ('curl -s -o nul -w "%%{http_code}" http://%IP%:8000/up') do set "STATUS=%%c"
if not "%STATUS%"=="200" goto no_server
echo       OK

echo [3/3] Building the app file (a few minutes)...
rem Debug build: the only kind allowed to use plain http:// to a server on the local network.
call flutter build apk --debug --dart-define=API_BASE_URL=http://%IP%:8000/api/v1
if errorlevel 1 goto build_failed
copy /y "build\app\outputs\flutter-apk\app-debug.apk" "%OUT%" >nul
if errorlevel 1 goto build_failed

echo.
echo   ==========================================================
echo     Done. The app file is ready:
echo.
echo         %OUT%
echo.
echo     Send it to the phone (WhatsApp, cable or Google Drive)
echo     and open it there to install.
echo     The phone must be on the same Wi-Fi as this computer.
echo   ==========================================================
echo.
rem Full path: some PATH settings leave out the Windows folder.
"%SystemRoot%\explorer.exe" /select,"%OUT%"
pause
goto :eof

:no_network
echo.
echo   [X] This computer is not connected to a network.
echo       Connect it to the Wi-Fi, then run this file again.
echo.
pause
exit /b 1

:no_server
echo.
echo   [X] The server is not open to the network.
echo       In the server window press Ctrl+C, then run:
echo.
echo         cd "%BACKEND%"
echo         php artisan serve --host=0.0.0.0 --port=8000
echo.
echo       If Windows asks to allow PHP, tick "Private networks" and click Allow.
echo       Then run this file again.
echo.
pause
exit /b 1

:build_failed
echo.
echo   [X] The app file could not be built. Take a picture of the red lines above and send it.
echo.
pause
exit /b 1
