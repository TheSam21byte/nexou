<?php
/**
 * Esqueleto mínimo activable/desactivable para el módulo de E3 (university/community).
 * No contiene lógica de dominio ni tablas funcionales en Fase 0.
 */

namespace university\community;

class ext extends \phpbb\extension\base
{
    public function is_enableable()
    {
        $config = $this->container->get('config');
        return phpbb_version_compare($config['version'], '3.3.0', '>=');
    }
}
