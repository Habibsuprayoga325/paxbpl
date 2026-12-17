@echo off
title Dashboard PA x BPL - Server Lokal
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start-lokal.ps1"
if errorlevel 1 (
    echo.
    echo Terjadi kendala saat menjalankan server. Tekan tombol apa saja untuk menutup jendela ini...
    pause >nul
)
