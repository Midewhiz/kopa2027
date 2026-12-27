@echo off
setlocal
cd /d "%~dp0"
if exist ".local\runtime.cmd" call ".local\runtime.cmd"
if not defined KOPA_NODE set "KOPA_NODE=node"
"%KOPA_NODE%" scripts\start-local.cjs
if errorlevel 1 pause
