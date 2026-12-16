# Jalankan PostgreSQL 16 lokal + Server Laravel (http://127.0.0.1:8000)
$ErrorActionPreference = 'Stop'

$env:Path = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')
$pgBin = "$env:USERPROFILE\.local\pgsql16\pgsql\bin"
$pgData = "$env:USERPROFILE\.local\pgsql16\data"
$pgLog = "$env:USERPROFILE\.local\pgsql16\postgresql.log"

if (-not (Test-Path "$pgBin\pg_ctl.exe")) {
    Write-Error "PostgreSQL 16 belum ditemukan di $pgBin. Lihat panduan di README.md."
}

& "$pgBin\pg_ctl.exe" -D $pgData status *> $null
if ($LASTEXITCODE -ne 0) {
    Write-Host "[1/2] Menyalakan PostgreSQL 16 lokal (127.0.0.1:5432)..." -ForegroundColor Green
    & "$pgBin\pg_ctl.exe" -D $pgData -l $pgLog -o "-p 5432 -h 127.0.0.1" start
} else {
    Write-Host "[1/2] PostgreSQL 16 lokal sudah berjalan." -ForegroundColor Cyan
}

Write-Host "[2/2] Menyalakan Dashboard PA x BPL di http://127.0.0.1:8000 (Tekan Ctrl+C untuk berhenti)..." -ForegroundColor Green
Set-Location (Split-Path -Parent $PSScriptRoot)
php artisan serve --host=127.0.0.1 --port=8000
