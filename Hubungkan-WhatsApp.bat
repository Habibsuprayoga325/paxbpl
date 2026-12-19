@echo off
title Hubungkan WhatsApp Otomatis - Dashboard PA x BPL
cd /d "%~dp0wa-gateway"
echo.
echo Menyalakan Gateway WhatsApp Lokal (127.0.0.1:3001)...
echo Jika ini pertama kali, scan kode QR yang muncul memakai WhatsApp HP Anda (Perangkat Tertaut).
echo Setelah terhubung, biarkan jendela ini tetap terbuka atau jalankan Mulai-Dashboard.bat di lain waktu.
echo.
if not exist "node_modules" (
    echo Menginstal dependensi gateway WhatsApp...
    call npm install
)
node server.js
pause
