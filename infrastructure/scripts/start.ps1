<#
.SYNOPSIS
    Inicia la pila local de NexoU con Docker Compose (sin borrar volúmenes).
#>
[CmdletBinding()]
param(
    [switch]$SkipBuild
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path ".env")) {
    Write-Error "No existe .env en la raíz. Copia .env.example a .env y reemplaza los valores CHANGE_ME_* antes de iniciar."
}

$envText = Get-Content ".env" -Raw
if ($envText -match "CHANGE_ME_") {
    Write-Warning "Se detectaron valores de ejemplo CHANGE_ME_ en .env. Genera secretos locales antes de usar en un entorno compartido."
}

Write-Host "[1/3] Validando configuración de Docker Compose..." -ForegroundColor Cyan
docker compose config --quiet

Write-Host "[2/3] Levantando servicios (db, ai, phpbb)..." -ForegroundColor Cyan
if ($SkipBuild) {
    docker compose up -d
} else {
    docker compose up -d --build
}

Write-Host "[3/3] Estado de servicios:" -ForegroundColor Cyan
docker compose ps
