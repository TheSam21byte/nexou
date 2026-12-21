<?php
namespace university\community\service;

class demo_manager
{
    private registry $registry;
    private profile_manager $profiles;
    public function __construct(registry $registry, profile_manager $profiles)
    {
        $this->registry = $registry;
        $this->profiles = $profiles;
    }
    public function ensure_user(array $u, int $registered, int $community_group, array $definitions): int
    {
        global $db, $config, $phpbb_container;
        $id = $this->registry->find('user', $u['username']);
        if ($id) {
            $res = $db->sql_query('SELECT user_id, username_clean, user_email, user_type FROM ' . USERS_TABLE . ' WHERE user_id = ' . $id);
            $row = $db->sql_fetchrow($res); $db->sql_freeresult($res);
            if (!$row || $row['username_clean'] !== utf8_clean_string($u['username']) ||
                $row['user_email'] !== $u['email'] || (int)$row['user_type'] !== USER_NORMAL) {
                throw new \RuntimeException('Usuario demo gestionado ausente o cambiado: ' . $u['username']);
            }
        } else {
            $res = $db->sql_query('SELECT user_id FROM ' . USERS_TABLE . " WHERE username_clean = '" .
                $db->sql_escape(utf8_clean_string($u['username'])) . "' OR user_email = '" .
                $db->sql_escape($u['email']) . "'");
            $collision = $db->sql_fetchrow($res); $db->sql_freeresult($res);
            if ($collision) { throw new \RuntimeException('Usuario o email en uso; no se adoptará: ' . $u['username']); }
            $password = getenv('NEXOU_DEMO_PASSWORD');
            if ($password === false || $password === '') {
                $password = bin2hex(random_bytes(24)); // cuenta creada sin contraseña conocida
            } elseif (strlen($password) < 12 || strlen($password) > 64) {
                throw new \RuntimeException('NEXOU_DEMO_PASSWORD debe tener 12–64 caracteres.');
            }
            $hash = $phpbb_container->get('passwords.manager')->hash($password);
            unset($password);
            $id = (int)user_add([
                'username' => $u['username'],
                'user_password' => $hash,
                'user_email' => $u['email'],
                'group_id' => $registered,
                'user_type' => USER_NORMAL,
                'user_new' => 0, // solo cuentas de demostración controladas
                'user_lang' => (string)$config['default_lang'],
                'user_ip' => '127.0.0.1',
                'user_regdate' => time(),
            ], $this->profiles->values($definitions, $u['profile']));
            unset($hash);
            if (!$id) { throw new \RuntimeException('Falló user_add para ' . $u['username']); }
            $this->registry->add('user', $u['username'], $id);
        }
        // No convierte grupos comunitarios en grupo predeterminado ni modifica cuentas ajenas.
        $error = group_user_add($community_group, [$id]);
        if ($error !== false && $error !== 'GROUP_USERS_EXIST') {
            throw new \RuntimeException('No se asignó el grupo: ' . $error);
        }
        return $id;
    }

    public function ensure_topic(array $t, int $forum_id, int $author_id): int
    {
        global $db, $user, $auth, $phpbb_root_path, $phpEx;
        if ($forum_id <= 0 || $author_id <= 0) { throw new \RuntimeException('Foro o autor no instalado.'); }
        $id = $this->registry->find('topic', $t['slug']);
        if ($id) {
            $res = $db->sql_query('SELECT topic_id, forum_id, topic_poster FROM ' . TOPICS_TABLE . ' WHERE topic_id = ' . $id);
            $row = $db->sql_fetchrow($res); $db->sql_freeresult($res);
            if (!$row || (int)$row['forum_id'] !== $forum_id || (int)$row['topic_poster'] !== $author_id) {
                throw new \RuntimeException('Tema gestionado ausente o desplazado: ' . $t['slug']);
            }
            return $id;
        }
        $res = $db->sql_query('SELECT topic_id FROM ' . TOPICS_TABLE . ' WHERE forum_id = ' . $forum_id .
            ' AND topic_poster = ' . $author_id . " AND topic_title = '" . $db->sql_escape($t['title']) . "'");
        $collision = $db->sql_fetchrow($res); $db->sql_freeresult($res);
        if ($collision) { throw new \RuntimeException('Tema coincidente sin registro NexoU: ' . $t['slug']); }
        require_once $phpbb_root_path . 'includes/functions_posting.' . $phpEx;
        $result = $db->sql_query('SELECT * FROM ' . USERS_TABLE . ' WHERE user_id = ' . $author_id);
        $actor = $db->sql_fetchrow($result); $db->sql_freeresult($result);
        if (!$actor || (int)$actor['user_type'] !== USER_NORMAL) { throw new \RuntimeException('Autor demo inválido.'); }
        $actor['is_registered'] = true;
        $actor['is_bot'] = false;
        $previous = $user->data;
        try {
            $user->data = $actor;
            $auth->acl($actor);
            if (!$auth->acl_get('f_post', $forum_id)) { throw new \RuntimeException('El autor no tiene permiso de publicación.'); }
            $message = $t['body']; $uid = $bitfield = ''; $options = 0;
            generate_text_for_storage($message, $uid, $bitfield, $options, false, false, false);
            $data = [
                'forum_id' => $forum_id, 'topic_id' => 0, 'post_id' => 0,
                'poster_id' => $author_id, 'topic_title' => $t['title'],
                'icon_id' => 0, 'enable_bbcode' => false, 'enable_smilies' => false,
                'enable_urls' => false, 'enable_sig' => false,
                'message' => $message, 'message_md5' => md5($message),
                'bbcode_bitfield' => $bitfield, 'bbcode_uid' => $uid,
                'post_edit_locked' => 0, 'post_edit_reason' => '',
                'post_time' => 0, 'topic_time_limit' => 0, 'topic_status' => ITEM_UNLOCKED,
                'notify_set' => false, 'notify' => false, 'enable_indexing' => true,
                'force_approved_state' => ITEM_APPROVED, 'post_visibility' => ITEM_APPROVED,
                'attachment_data' => [], 'filename_data' => [], 'forum_name' => '',
            ];
            $poll = [];
            submit_post('post', $t['title'], $actor['username'], POST_NORMAL, $poll, $data);
            $id = (int)($data['topic_id'] ?? 0);
            if (!$id) { throw new \RuntimeException('submit_post no devolvió topic_id.'); }
            $this->registry->add('topic', $t['slug'], $id);
            return $id;
        } finally {
            $user->data = $previous;
            $auth->acl($previous);
        }
    }
}
