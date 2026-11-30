@echo off
rem Serves the app on the local network (same Wi-Fi), so a phone (Android or iPhone) or another
rem computer can open it in its browser, against the Laravel server on this computer.
rem Start the server open to the network first:  php artisan serve --host=0.0.0.0 --port=8000
setlocal
cd /d "%~dp0"
for %%i in ("%~dp0..\backend") do set "BACKEND=%%~fi"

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

echo [3/3] Starting the app for the network...
echo.
echo   ==========================================================
echo     On the other device (same Wi-Fi), open in the browser:
echo.
echo         http://%IP%:8080
echo.
echo     Keep this window and the server window open.
echo   ==========================================================
echo.
call flutter run -d web-server --web-hostname 0.0.0.0 --web-port 8080 --dart-define=API_BASE_URL=http://%IP%:8000/api/v1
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
