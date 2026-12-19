# Jalankan PostgreSQL 16 lokal + Server Laravel (http://127.0.0.1:8000)
$ErrorActionPreference = 'Continue'

$env:Path = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')
$pgBin = "$env:USERPROFILE\.local\pgsql16\pgsql\bin"
$pgData = "$env:USERPROFILE\.local\pgsql16\data"
$pgLog = "$env:USERPROFILE\.local\pgsql16\postgresql.log"

if (-not (Test-Path "$pgBin\pg_ctl.exe")) {
    Write-Host "[GALAT] PostgreSQL 16 belum ditemukan di $pgBin. Lihat panduan di README.md." -ForegroundColor Red
    exit 1
}

& "$pgBin\pg_ctl.exe" -D $pgData status 2>&1 | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Host "[1/2] Menyalakan PostgreSQL 16 lokal (127.0.0.1:5432)..." -ForegroundColor Green
    & "$pgBin\pg_ctl.exe" -D $pgData -l $pgLog -o "-p 5432 -h 127.0.0.1" start
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[GALAT] Gagal menyalakan PostgreSQL 16. Cek log di $pgLog" -ForegroundColor Red
        exit 1
    }
} else {
    Write-Host "[1/2] PostgreSQL 16 lokal sudah berjalan." -ForegroundColor Cyan
}

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "[GALAT] PHP tidak ditemukan di PATH Windows." -ForegroundColor Red
    exit 1
}

$rootDir = Split-Path -Parent $PSScriptRoot
$waCreds = Join-Path $rootDir 'wa-gateway\auth_info\creds.json'
$waServer = Join-Path $rootDir 'wa-gateway\server.js'
if ((Test-Path $waCreds) -and (Test-Path $waServer) -and (Get-Command node -ErrorAction SilentlyContinue)) {
    $waRunning = Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 3001 -State Listen -ErrorAction SilentlyContinue
    if (-not $waRunning) {
        Write-Host "[WA] Menyalakan Gateway WhatsApp otomatis di latar belakang (127.0.0.1:3001)..." -ForegroundColor Green
        Start-Process -FilePath 'node' -ArgumentList 'server.js' -WorkingDirectory (Join-Path $rootDir 'wa-gateway') -WindowStyle Hidden
    } else {
        Write-Host "[WA] Gateway WhatsApp otomatis sudah aktif di 127.0.0.1:3001." -ForegroundColor Cyan
    }
}

Write-Host "[2/2] Menyalakan Dashboard PA x BPL di http://127.0.0.1:8000 (Tekan Ctrl+C untuk berhenti)..." -ForegroundColor Green
Write-Host "      Buka browser dan kunjungi: http://127.0.0.1:8000" -ForegroundColor Yellow
Write-Host ""
Set-Location $rootDir
php artisan serve --host=127.0.0.1 --port=8000
