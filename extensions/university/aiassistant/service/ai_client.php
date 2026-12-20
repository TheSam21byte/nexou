<?php
/**
 * Cliente HTTP interno hacia el servicio FastAPI (/health).
 * Aísla fallos de red o caída del servicio IA para no afectar al foro.
 */

namespace university\aiassistant\service;

class ai_client
{
    /** @var string */
    private $base_url;

    /** @var int */
    private $timeout_seconds;

    public function __construct(?string $base_url = null, int $timeout_seconds = 3)
    {
        $env_url = getenv('AI_SERVICE_URL');
        $resolved = $base_url ?: ($env_url !== false && $env_url !== '' ? $env_url : 'http://ai:8000');
        $this->base_url = rtrim($resolved, '/');
        $this->timeout_seconds = max(1, $timeout_seconds);
    }

    /**
     * Consulta GET /health sin invocar modelos ni consumir cuota.
     *
     * @return array{reachable: bool, http_code: int, status: string, provider: string}
     */
    public function check_health(): array
    {
        if (!function_exists('curl_init')) {
            return [
                'reachable' => false,
                'http_code' => 0,
                'status' => 'curl_unavailable',
                'provider' => 'unknown',
            ];
        }

        $ch = curl_init($this->base_url . '/health');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $this->timeout_seconds,
            CURLOPT_TIMEOUT => $this->timeout_seconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);

        $raw = curl_exec($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $http_code !== 200) {
            return [
                'reachable' => false,
                'http_code' => $http_code,
                'status' => 'unavailable',
                'provider' => 'unknown',
            ];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [
                'reachable' => false,
                'http_code' => $http_code,
                'status' => 'invalid_response',
                'provider' => 'unknown',
            ];
        }

        return [
            'reachable' => ($decoded['status'] ?? '') === 'ok',
            'http_code' => $http_code,
            'status' => (string) ($decoded['status'] ?? 'unknown'),
            'provider' => (string) ($decoded['provider'] ?? 'unknown'),
        ];
    }
}
