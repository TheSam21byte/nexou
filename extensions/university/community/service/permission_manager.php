<?php
namespace university\community\service;

class permission_manager
{
    /** Asigna roles nativos exclusivamente a IDs locales de foros NexoU. */
    public function assign(int $forum, int $group, string $role): void
    {
        global $db, $phpbb_root_path, $phpEx;
        if ($forum <= 0 || $group <= 0) {
            throw new \RuntimeException('Prohibido aplicar ACL globales o IDs inválidos.');
        }
        $res = $db->sql_query('SELECT role_id, role_type FROM ' . ACL_ROLES_TABLE .
            " WHERE role_name = '" . $db->sql_escape($role) . "'");
        $row = $db->sql_fetchrow($res); $db->sql_freeresult($res);
        if (!$row || !in_array($row['role_type'], ['f_', 'm_'], true)) {
            throw new \RuntimeException('Rol local no encontrado: ' . $role);
        }
        $roleid = (int)$row['role_id'];
        // En acl_set, las opciones determinan el tipo de ACL que se reemplaza.
        // Recuperamos todas las opciones de ese tipo y sus valores en el rol nativo.
        $sql = 'SELECT o.auth_option, d.auth_setting FROM ' . ACL_OPTIONS_TABLE . ' o
            LEFT JOIN ' . ACL_ROLES_DATA_TABLE . ' d
              ON d.auth_option_id = o.auth_option_id AND d.role_id = ' . $roleid .
            " WHERE o.auth_option LIKE '" . $db->sql_escape($row['role_type']) . "%' AND o.is_local = 1";
        $res = $db->sql_query($sql);
        $values = [];
        while ($option = $db->sql_fetchrow($res)) {
            $values[$option['auth_option']] = $option['auth_setting'] === null ? ACL_NO : (int)$option['auth_setting'];
        }
        $db->sql_freeresult($res);
        if (!$values) { throw new \RuntimeException('Rol sin opciones locales: ' . $role); }
        require_once $phpbb_root_path . 'includes/acp/auth.' . $phpEx;
        $admin = new \auth_admin();
        $admin->acl_set('group', $forum, $group, $values, $roleid);
    }
    /** Comprueba los permisos efectivos de invitados y cuentas demo cuando existen. */
    public function verify_actor(int $user_id, array $forum_ids, bool $can_post, bool $can_moderate): void
    {
        global $db, $auth, $user;
        $res = $db->sql_query('SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . $user_id);
        $actor = $db->sql_fetchrow($res);
        $db->sql_freeresult($res);
        if (!$actor) { throw new \RuntimeException('Cuenta para verificación inexistente.'); }
        $previous = $user->data;
        try {
            $user->data = $actor;
            $auth->acl($actor);
            if ($auth->acl_get('a_')) {
                throw new \RuntimeException('Una cuenta no administradora tiene acceso administrativo: ' . $actor['username']);
            }
            foreach ($forum_ids as $forum) {
                if (!$auth->acl_get('f_list', $forum) || !$auth->acl_get('f_read', $forum) ||
                    (bool)$auth->acl_get('f_post', $forum) !== $can_post ||
                    (bool)$auth->acl_get('f_reply', $forum) !== $can_post ||
                    (bool)$auth->acl_get('m_', $forum) !== $can_moderate) {
                    throw new \RuntimeException('ACL efectiva inesperada para ' . $actor['username'] . ' en foro #' . $forum);
                }
                if ($can_moderate && (!$auth->acl_get('m_lock', $forum) || !$auth->acl_get('m_move', $forum) ||
                    !$auth->acl_get('m_report', $forum) || !$auth->acl_get('m_approve', $forum))) {
                    throw new \RuntimeException('Faltan permisos de moderación esperados en foro #' . $forum);
                }
            }
        } finally {
            $user->data = $previous;
            $auth->acl($previous);
        }
    }
}
