# Hentikan PostgreSQL 16 lokal secara aman
$ErrorActionPreference = 'Continue'
$pgBin = "$env:USERPROFILE\.local\pgsql16\pgsql\bin"
$pgData = "$env:USERPROFILE\.local\pgsql16\data"

if (Test-Path "$pgBin\pg_ctl.exe") {
    & "$pgBin\pg_ctl.exe" -D $pgData status 2>&1 | Out-Null
    if ($LASTEXITCODE -eq 0) {
        Write-Host "Menghentikan PostgreSQL 16 lokal..." -ForegroundColor Yellow
        & "$pgBin\pg_ctl.exe" -D $pgData stop -m fast
    } else {
        Write-Host "PostgreSQL 16 lokal sudah berhenti." -ForegroundColor Cyan
    }
}
