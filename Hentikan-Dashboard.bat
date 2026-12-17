@echo off
title Hentikan PostgreSQL - Dashboard PA x BPL
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\stop-lokal.ps1"
echo.
pause
