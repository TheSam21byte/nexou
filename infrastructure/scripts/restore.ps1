<#
.SYNOPSIS
    Restaura un respaldo creado por backup.ps1 en un entorno de prueba.
    Requiere -ConfirmRestore para evitar sobrescrituras accidentales.
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string]$BackupDir,
    [switch]$ConfirmRestore
)

$ErrorActionPreference = "Stop"

if (-not $ConfirmRestore) {
    Write-Error "Operación detenida por seguridad. Vuelve a ejecutar indicando -ConfirmRestore solo sobre un entorno de prueba."
}

$sqlPath = Join-Path $BackupDir "database.sql"
$tarPath = Join-Path $BackupDir "phpbb-data.tar.gz"

if (-not (Test-Path $sqlPath) -or -not (Test-Path $tarPath)) {
    Write-Error "No se encontraron database.sql y phpbb-data.tar.gz en $BackupDir."
}

Write-Host "[1/3] Restaurando base de datos MariaDB..." -ForegroundColor Cyan
Get-Content -Raw -Path $sqlPath | docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'

Write-Host "[2/3] Restaurando archivos persistentes de phpBB..." -ForegroundColor Cyan
cmd /c "type `"$tarPath`" | docker compose exec -T phpbb tar -xzf - -C /"

Write-Host "[3/3] Reiniciando phpBB para aplicar permisos y limpiar caché..." -ForegroundColor Cyan
docker compose exec -T phpbb sh -c 'rm -rf /var/www/html/cache/production /var/www/html/cache/installer'
docker compose restart phpbb

Write-Host "Restauración completada." -ForegroundColor Green
