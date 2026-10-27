@echo off
rem Same as run-website.bat (kept for existing habits): starts the website at SITE_URL from .env.
rem Options: --no-browser
call "%~dp0run-website.bat" %*
