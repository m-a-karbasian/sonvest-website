@echo off
rem Runs scripts\hub.php (website tool) with PHP found by php.cmd: PHP_BIN (environment or .env), php on PATH, or XAMPP.
setlocal
set "SH_PHP_CONFIG=.env"
call "%~dp0php.cmd" "%~dp0hub.php" %*
