@echo off
rem Starts the SONVEST website (WordPress + WooCommerce) at SITE_URL from .env (default http://localhost:8080/).
rem Needs PHP 8 and MariaDB/MySQL (starts XAMPP's MariaDB if it is not running). Run setup.bat once first.
rem Options: --no-browser      Stop: Ctrl+C or close this window (a database window it opened keeps running).
call "%~dp0scripts\hub.cmd" run %*
set "RC=%ERRORLEVEL%"
if not "%RC%"=="0" echo %cmdcmdline% | find /i "%~0" >nul && pause
exit /b %RC%
