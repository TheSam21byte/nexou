<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$configPath = '/var/www/phpbb-config/config.php';
$installed = is_file($configPath)
    && filesize($configPath) > 0
    && str_contains((string) file_get_contents($configPath), 'PHPBB_INSTALLED');

http_response_code(200);
echo json_encode([
    'status' => 'ok',
    'service' => 'phpbb',
    'php_version' => PHP_VERSION,
    'installed' => $installed,
], JSON_UNESCAPED_SLASHES);
