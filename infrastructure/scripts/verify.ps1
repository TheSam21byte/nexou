<#
.SYNOPSIS
    Verifica salud, aislamiento de red y conectividad interna phpBB -> FastAPI.
#>
[CmdletBinding()]
param()

$ErrorActionPreference = "Stop"

$httpPort = "8080"
if (Test-Path ".env") {
    $line = Get-Content ".env" | Where-Object { $_ -match "^HTTP_PORT=" } | Select-Object -First 1
    if ($line) { $httpPort = ($line -split "=", 2)[1].Trim() }
}

Write-Host "[1/5] Estado de contenedores:" -ForegroundColor Cyan
docker compose ps

Write-Host "[2/5] Comprobando que db y ai NO publican puertos en el host..." -ForegroundColor Cyan
$dbPorts = (docker compose port db 3306 2>$null | Out-String).Trim()
$aiPorts = (docker compose port ai 8000 2>$null | Out-String).Trim()
if (($dbPorts -and $dbPorts -ne ":0") -or ($aiPorts -and $aiPorts -ne ":0")) {
    Write-Error "FALLO DE SEGURIDAD: db ($dbPorts) o ai ($aiPorts) tienen puertos publicados en el host."
}
Write-Host "OK: db y ai están aislados en la red privada Docker." -ForegroundColor Green

Write-Host "[3/5] Comprobando healthcheck de phpBB (http://localhost:$httpPort/_healthz)..." -ForegroundColor Cyan
$health = Invoke-RestMethod -Uri "http://localhost:$httpPort/_healthz" -TimeoutSec 10
Write-Host ($health | ConvertTo-Json -Compress)

Write-Host "[4/5] Comprobando comunicación interna phpbb -> ai (/health y /health/ready)..." -ForegroundColor Cyan
docker compose exec -T phpbb curl -fsS http://ai:8000/health
Write-Host ""
docker compose exec -T phpbb curl -fsS http://ai:8000/health/ready
Write-Host ""

Write-Host "[5/5] Comprobando endpoint mock autenticado desde phpbb -> ai..." -ForegroundColor Cyan
'{"message":"Prueba de conectividad interna","context":[]}' | docker compose exec -T phpbb sh -c 'curl -fsS -X POST http://ai:8000/api/v1/chat -H Content-Type:application/json -H X-Internal-Token:$AI_INTERNAL_TOKEN --data-binary @-'
Write-Host ""
Write-Host "Verificación completada correctamente." -ForegroundColor Green
