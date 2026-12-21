<?php
/**
 * Migración inicial de university/aiassistant:
 * - Crea permiso nativo u_university_aiassistant_use para usuarios autenticados.
 * - Registra parámetros de rate limit y caché de resúmenes.
 */

namespace university\aiassistant\migrations;

class v100_install extends \phpbb\db\migration\migration
{
    public function effectively_installed()
    {
        return isset($this->config['university_aiassistant_rate_limit_per_hour']);
    }

    public static function depends_on()
    {
        return ['\phpbb\db\migration\data\v330\v330'];
    }

    public function update_data()
    {
        return [
            ['config.add', ['university_aiassistant_rate_limit_per_hour', 20]],
            ['config.add', ['university_aiassistant_cache_ttl', 900]],

            ['permission.add', ['u_university_aiassistant_use', true]],
            ['permission.permission_set', ['ROLE_USER_STANDARD', 'u_university_aiassistant_use', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_FULL', 'u_university_aiassistant_use', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_NEW_MEMBER', 'u_university_aiassistant_use', 'role', true]],
        ];
    }

    public function revert_data()
    {
        return [
            ['permission.remove', ['u_university_aiassistant_use', true]],
            ['config.remove', ['university_aiassistant_rate_limit_per_hour']],
            ['config.remove', ['university_aiassistant_cache_ttl']],
        ];
    }
}
