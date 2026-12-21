<#
.SYNOPSIS
    Inicializa automáticamente el MVP completo de NexoU en Docker local con datos sintéticos:
    - Instalación oficial de phpBB 3.3.20 (si aún no está instalado) y cierre de /install
    - Activación de university_theme (Arias)
    - Activación de university/community + seed 7 categorías / 16 foros / 3 grupos / 5 perfiles + 3 usuarios demo (Ian)
    - Activación de university/wiki + seed 6 categorías / 6 artículos / historial de revisiones (Wiki MVP)
    - Activación de university/aiassistant (Sam)
#>
[CmdletBinding()]
param(
    [string]$EnvFile = ".env",
    [string]$AdminUser = "admin",
    [string]$AdminPassword = "AdminNexoU2026!",
    [string]$AdminEmail = "admin@nexou.local",
    [string]$DemoPassword = "DemoNexoU2026!"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $EnvFile)) {
    Write-Error "No existe $EnvFile. Copia .env.example a .env antes de ejecutar este script."
}

function Get-EnvVal([string]$Key, [string]$Default = "") {
    $line = Get-Content $EnvFile | Where-Object { $_ -match "^$Key=" } | Select-Object -First 1
    if (-not $line) { return $Default }
    return ($line -split "=", 2)[1].Trim()
}

$httpPort = Get-EnvVal "HTTP_PORT" "8080"
$dbName   = Get-EnvVal "DB_NAME" "nexou_phpbb"
$dbUser   = Get-EnvVal "DB_USER" "nexou_user"
$dbPass   = Get-EnvVal "DB_PASSWORD" ""
$appName  = Get-EnvVal "APP_NAME" "NexoU"

Write-Host "[1/6] Levantando y esperando salud de los contenedores (db, ai, phpbb)..." -ForegroundColor Cyan
docker compose --env-file $EnvFile up -d --build --wait

Write-Host "[2/6] Verificando estado de instalación de phpBB..." -ForegroundColor Cyan
$health = Invoke-RestMethod -Uri "http://127.0.0.1:$httpPort/_healthz" -TimeoutSec 10
if (-not $health.installed) {
    Write-Host "      Ejecutando instalador oficial CLI de phpBB 3.3.20..." -ForegroundColor Yellow
    $tmpCfg = [System.IO.Path]::GetTempFileName()
    @"
installer:
    admin:
        name: $AdminUser
        password: $AdminPassword
        email: $AdminEmail
    board:
        lang: en
        name: $appName
        description: Diferentes universidades. Una sola comunidad
    database:
        dbms: mysqli
        dbhost: db
        dbport: ''
        dbuser: $dbUser
        dbpasswd: $dbPass
        dbname: $dbName
        table_prefix: phpbb_
    email:
        enabled: false
        smtp_delivery: false
    server:
        cookie_secure: false
        server_protocol: 'http://'
        force_server_vars: false
        server_name: localhost
        server_port: $httpPort
        script_path: /
    extensions: []
"@ | Set-Content -Path $tmpCfg -Encoding utf8

    $phpbbCid = (docker compose --env-file $EnvFile ps -q phpbb).Trim()
    docker cp $tmpCfg "${phpbbCid}:/tmp/install-config.yml"
    Remove-Item $tmpCfg -Force
    docker compose --env-file $EnvFile exec -T -u www-data phpbb php /var/www/html/install/phpbbcli.php install /tmp/install-config.yml
    docker compose --env-file $EnvFile exec -T phpbb rm -f /tmp/install-config.yml
    docker compose --env-file $EnvFile restart phpbb
    Start-Sleep -Seconds 4
} else {
    Write-Host "      phpBB ya instalado; conservando config.php y base existente." -ForegroundColor Green
}

Write-Host "[3/6] Instalando y activando tema visual university_theme (Arias)..." -ForegroundColor Cyan
$styleSql = @"
INSERT INTO phpbb_styles (style_name, style_copyright, style_active, style_path, bbcode_bitfield, style_parent_id, style_parent_tree)
SELECT 'university_theme', 'NexoU Academic Team (E2)', 1, 'university_theme', 'kNg=', 1, 'prosilver'
WHERE NOT EXISTS (SELECT 1 FROM phpbb_styles WHERE style_path = 'university_theme');
UPDATE phpbb_config SET config_value = (SELECT style_id FROM phpbb_styles WHERE style_path = 'university_theme' LIMIT 1) WHERE config_name = 'default_style';
UPDATE phpbb_config SET config_value = 1 WHERE config_name = 'override_user_style';
"@
$styleSql | docker compose --env-file $EnvFile exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'

Write-Host "[4/6] Habilitando extensiones (community, wiki, aiassistant) y aplicando migraciones pendientes..." -ForegroundColor Cyan
foreach ($ext in @("university/community", "university/wiki", "university/aiassistant")) {
    docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php extension:disable $ext 2>&1 | Out-Null
    docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php extension:enable $ext
}
docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php cache:purge

Write-Host "[5/6] Sembrando datos sintéticos idempotentes (foros, 3 usuarios demo, temas y wiki)..." -ForegroundColor Cyan
docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php nexou:community validate
docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php nexou:community apply
docker compose --env-file $EnvFile exec -T -u www-data -e "NEXOU_DEMO_PASSWORD=$DemoPassword" phpbb php bin/phpbbcli.php nexou:community demo
docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php nexou:wiki:seed

Write-Host "[6/6] Purgando caché y confirmando estado..." -ForegroundColor Cyan
docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php cache:purge
docker compose --env-file $EnvFile exec -T -u www-data phpbb php bin/phpbbcli.php nexou:community status

Write-Host ""
Write-Host "MVP NexoU listo en http://localhost:$httpPort/" -ForegroundColor Green
Write-Host "  Wiki:          http://localhost:$httpPort/app.php/wiki" -ForegroundColor Green
Write-Host "  Asistente IA:  http://localhost:$httpPort/app.php/aiassistant/chat" -ForegroundColor Green
Write-Host "  Usuarios demo (máx. 3): ana_demo | marco_demo | mod_comunidad_demo" -ForegroundColor Cyan
