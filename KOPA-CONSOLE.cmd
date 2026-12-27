@echo off
setlocal
cd /d "%~dp0"
if exist ".local\runtime.cmd" call ".local\runtime.cmd"
if not defined KOPA_PHP set "KOPA_PHP=php"
"%KOPA_PHP%" artisan %*
