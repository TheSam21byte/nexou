<?php
/**
 * Cliente HTTP interno phpBB -> FastAPI.
 * Aísla fallos de red o indisponibilidad de IA para no afectar el foro.
 * Nunca expone tokens internos ni claves de Gemini al frontend.
 */

namespace university\aiassistant\service;

class ai_client
{
    /** @var string */
    private $base_url;

    /** @var string */
    private $internal_token;

    /** @var int */
    private $timeout_seconds;

    public function __construct(?string $base_url = null, ?int $timeout_seconds = null)
    {
        $env_url = getenv('AI_SERVICE_URL');
        $resolved = $base_url ?: ($env_url !== false && $env_url !== '' ? $env_url : 'http://ai:8000');
        $this->base_url = rtrim($resolved, '/');

        $env_token = getenv('AI_INTERNAL_TOKEN');
        $this->internal_token = ($env_token !== false) ? trim($env_token) : '';

        $env_timeout = getenv('AI_REQUEST_TIMEOUT_SECONDS');
        $default_timeout = ($env_timeout !== false && is_numeric($env_timeout)) ? (int) $env_timeout : 15;
        $this->timeout_seconds = max(2, $timeout_seconds ?? $default_timeout);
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
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 3,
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

    /**
     * Invoca POST /api/v1/chat con contexto autorizado.
     */
    public function chat(string $message, array $context = [], string $locale = 'es'): array
    {
        return $this->post_json('/api/v1/chat', [
            'message' => $message,
            'context' => $context,
            'locale' => ($locale === 'en') ? 'en' : 'es',
        ]);
    }

    /**
     * Invoca POST /api/v1/summarize con publicaciones autorizadas del hilo.
     */
    public function summarize(string $topic_title, array $posts, string $locale = 'es'): array
    {
        return $this->post_json('/api/v1/summarize', [
            'topic_title' => $topic_title,
            'posts' => $posts,
            'locale' => ($locale === 'en') ? 'en' : 'es',
        ]);
    }

    /**
     * Invoca POST /api/v1/suggest para generar un borrador editable (auto_publish=false).
     */
    public function suggest(
        string $topic_title,
        array $posts,
        string $user_goal = '',
        string $tone = 'helpful',
        string $locale = 'es'
    ): array {
        $allowed_tones = ['helpful', 'academic', 'concise'];
        $safe_tone = in_array($tone, $allowed_tones, true) ? $tone : 'helpful';

        return $this->post_json('/api/v1/suggest', [
            'topic_title' => $topic_title,
            'posts' => $posts,
            'user_goal' => $user_goal,
            'tone' => $safe_tone,
            'locale' => ($locale === 'en') ? 'en' : 'es',
        ]);
    }

    /**
     * @return array{ok: bool, http_code: int, data: array, error_code: string, error_message: string}
     */
    private function post_json(string $path, array $payload): array
    {
        if (!function_exists('curl_init')) {
            return [
                'ok' => false,
                'http_code' => 0,
                'data' => [],
                'error_code' => 'CURL_UNAVAILABLE',
                'error_message' => 'El cliente HTTP del servidor no está disponible.',
            ];
        }

        if ($this->internal_token === '') {
            return [
                'ok' => false,
                'http_code' => 503,
                'data' => [],
                'error_code' => 'AUTH_NOT_CONFIGURED',
                'error_message' => 'El servicio de IA no está configurado completamente.',
            ];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            return [
                'ok' => false,
                'http_code' => 400,
                'data' => [],
                'error_code' => 'ENCODING_ERROR',
                'error_message' => 'No se pudo codificar la solicitud.',
            ];
        }

        $ch = curl_init($this->base_url . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $this->timeout_seconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'X-Internal-Token: ' . $this->internal_token,
            ],
        ]);

        $raw = curl_exec($ch);
        $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_errno = curl_errno($ch);
        curl_close($ch);

        if ($raw === false || $http_code === 0) {
            $is_timeout = ($curl_errno === CURLE_OPERATION_TIMEDOUT);
            return [
                'ok' => false,
                'http_code' => $is_timeout ? 504 : 503,
                'data' => [],
                'error_code' => $is_timeout ? 'TIMEOUT' : 'SERVICE_UNAVAILABLE',
                'error_message' => $is_timeout
                    ? 'El servicio de IA tardó demasiado en responder. Intenta nuevamente.'
                    : 'El servicio de IA no está disponible en este momento. El foro continúa operando normalmente.',
            ];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [
                'ok' => false,
                'http_code' => $http_code,
                'data' => [],
                'error_code' => 'INVALID_RESPONSE',
                'error_message' => 'Respuesta inesperada del servicio de IA.',
            ];
        }

        if ($http_code >= 200 && $http_code < 300) {
            return [
                'ok' => true,
                'http_code' => $http_code,
                'data' => $decoded,
                'error_code' => '',
                'error_message' => '',
            ];
        }

        $detail = $decoded['detail'] ?? [];
        $error_code = is_array($detail) ? (string) ($detail['code'] ?? 'AI_ERROR') : 'AI_ERROR';
        $error_message = is_array($detail)
            ? (string) ($detail['message'] ?? 'No se pudo completar la solicitud de IA.')
            : 'No se pudo completar la solicitud de IA.';

        return [
            'ok' => false,
            'http_code' => $http_code,
            'data' => [],
            'error_code' => $error_code,
            'error_message' => $error_message,
        ];
    }
}
