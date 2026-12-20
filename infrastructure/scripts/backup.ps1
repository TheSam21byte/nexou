<#
.SYNOPSIS
    Respalda la base de datos MariaDB y los datos persistentes de phpBB en ./backups/<timestamp>.
    No modifica ni borra volúmenes existentes.
#>
[CmdletBinding()]
param(
    [string]$OutputDir = ""
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path ".env")) {
    Write-Error "No se encontró .env en el directorio actual."
}

$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
if (-not $OutputDir) {
    $OutputDir = Join-Path "backups" "backup-$timestamp"
}
New-Item -ItemType Directory -Force -Path $OutputDir | Out-Null

Write-Host "[1/2] Exportando base de datos MariaDB..." -ForegroundColor Cyan
$sqlPath = Join-Path $OutputDir "database.sql"
docker compose exec -T db sh -c 'mariadb-dump --single-transaction --quick -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' | Set-Content -Path $sqlPath -Encoding utf8

Write-Host "[2/2] Archivando config.php, files/, images/ y store/ desde phpbb..." -ForegroundColor Cyan
$tarPath = Join-Path $OutputDir "phpbb-data.tar.gz"
docker compose exec -T phpbb tar -czf - -C / var/www/phpbb-config var/www/html/files var/www/html/images var/www/html/store > $tarPath

Write-Host "Respaldo completado en: $OutputDir" -ForegroundColor Green
