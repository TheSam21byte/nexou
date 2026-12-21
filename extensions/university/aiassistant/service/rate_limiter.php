<?php
/**
 * Control de consumo por usuario usando el caché nativo de phpBB.
 * Protege la cuota de Gemini evitando ráfagas abusivas por cuenta.
 */

namespace university\aiassistant\service;

class rate_limiter
{
    /** @var \phpbb\cache\driver\driver_interface */
    private $cache;

    /** @var \phpbb\config\config */
    private $config;

    public function __construct(
        \phpbb\cache\driver\driver_interface $cache,
        \phpbb\config\config $config
    ) {
        $this->cache = $cache;
        $this->config = $config;
    }

    /**
     * Registra un intento y devuelve si el usuario está dentro del límite por hora.
     *
     * @return array{allowed: bool, remaining: int, limit: int}
     */
    public function consume(int $user_id): array
    {
        $limit = max(1, (int) ($this->config['university_aiassistant_rate_limit_per_hour'] ?? 20));
        $bucket = gmdate('YmdH');
        $key = '_university_aiassistant_rl_' . $user_id . '_' . $bucket;

        $count = (int) $this->cache->get($key);
        if ($count >= $limit) {
            return [
                'allowed' => false,
                'remaining' => 0,
                'limit' => $limit,
            ];
        }

        $count++;
        $this->cache->put($key, $count, 3600);

        return [
            'allowed' => true,
            'remaining' => max(0, $limit - $count),
            'limit' => $limit,
        ];
    }
}
