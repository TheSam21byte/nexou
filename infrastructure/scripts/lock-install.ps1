<#
.SYNOPSIS
    Cierra el instalador de phpBB tras completar la instalación web oficial.
    Reinicia el contenedor phpbb para que el entrypoint retire /install al detectar PHPBB_INSTALLED.
#>
[CmdletBinding()]
param()

$ErrorActionPreference = "Stop"

$httpPort = "8080"
if (Test-Path ".env") {
    $line = Get-Content ".env" | Where-Object { $_ -match "^HTTP_PORT=" } | Select-Object -First 1
    if ($line) { $httpPort = ($line -split "=", 2)[1].Trim() }
}

$health = Invoke-RestMethod -Uri "http://localhost:$httpPort/_healthz" -TimeoutSec 10
if (-not $health.installed) {
    Write-Error "phpBB aún no aparece instalado (PHPBB_INSTALLED no está en config.php). Completa primero http://localhost:$httpPort/install."
}

Write-Host "Reiniciando phpbb para retirar /install..." -ForegroundColor Cyan
docker compose restart phpbb
Start-Sleep -Seconds 3

try {
    $resp = Invoke-WebRequest -Uri "http://localhost:$httpPort/install/" -UseBasicParsing -TimeoutSec 10
    Write-Error "ATENCIÓN: /install/ sigue respondiendo con código $($resp.StatusCode)."
} catch {
    $statusCode = $_.Exception.Response.StatusCode.value__
    if ($statusCode -eq 404 -or $statusCode -eq 403) {
        Write-Host "OK: /install/ quedó bloqueado (HTTP $statusCode)." -ForegroundColor Green
    } else {
        throw
    }
}
