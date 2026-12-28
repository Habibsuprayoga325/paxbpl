@echo off
chcp 65001 >nul
title Scan QR WhatsApp - Dashboard PA x BPL
cd /d "%~dp0.."
where node >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Node.js tidak ditemukan di komputer ini.
    pause
    exit /b 1
)
node "%~dp0scan-qr-wa.mjs" %*
if errorlevel 1 (
    echo.
    pause
)
