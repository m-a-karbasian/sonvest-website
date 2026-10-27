@echo off
rem One-time setup: downloads WordPress + WooCommerce into .site\, creates the database and loads the site data.
rem Options: --fresh  build demo data instead of loading data\snapshot
call "%~dp0scripts\hub.cmd" setup %*
set "RC=%ERRORLEVEL%"
echo %cmdcmdline% | find /i "%~0" >nul && pause
exit /b %RC%
