<?php
namespace university\community\service;

class forum_manager
{
    private registry $registry;
    public function __construct(registry $registry) { $this->registry = $registry; }

    /** No adopta foros ajenos ni elimina contenido. Conserva cambios editoriales existentes. */
    public function ensure(array $f, int $parent, int $type, string $rules): int
    {
        global $db, $phpbb_root_path, $phpEx;
        $id = $this->registry->find('forum', $f['slug']);
        if ($id) {
            $res = $db->sql_query('SELECT forum_id, parent_id, forum_type FROM ' . FORUMS_TABLE . ' WHERE forum_id = ' . $id);
            $row = $db->sql_fetchrow($res);
            $db->sql_freeresult($res);
            if (!$row || (int)$row['parent_id'] !== $parent || (int)$row['forum_type'] !== $type) {
                throw new \RuntimeException('Foro gestionado ausente o desplazado: ' . $f['slug']);
            }
            return $id;
        }
        $res = $db->sql_query('SELECT forum_id FROM ' . FORUMS_TABLE . ' WHERE parent_id = ' . $parent .
            " AND forum_name = '" . $db->sql_escape($f['name']) . "'");
        $collision = $db->sql_fetchrow($res);
        $db->sql_freeresult($res);
        if ($collision) {
            throw new \RuntimeException('Colisión con foro no registrado: ' . $f['name']);
        }
        require_once $phpbb_root_path . 'includes/functions_acp.' . $phpEx;
        require_once $phpbb_root_path . 'includes/acp/acp_forums.' . $phpEx;
        $desc = $f['description']; $duid = $dbit = ''; $dopts = 0;
        $ruid = $rbit = ''; $ropts = 0;
        generate_text_for_storage($desc, $duid, $dbit, $dopts, false, false, false);
        generate_text_for_storage($rules, $ruid, $rbit, $ropts, false, false, false);
        $data = [
            'parent_id' => $parent, 'forum_type' => $type, 'forum_parents' => '',
            'forum_status' => ITEM_UNLOCKED, 'forum_name' => $f['name'],
            'forum_desc' => $desc, 'forum_desc_uid' => $duid,
            'forum_desc_bitfield' => $dbit, 'forum_desc_options' => $dopts,
            'forum_rules' => $rules, 'forum_rules_uid' => $ruid,
            'forum_rules_bitfield' => $rbit, 'forum_rules_options' => $ropts,
            'forum_rules_link' => '', 'forum_link' => '', 'forum_image' => '',
            'forum_link_track' => false,
            'forum_style' => 0, 'forum_topics_per_page' => 0,
            'forum_password' => '', 'forum_password_confirm' => '',
            'forum_password_unset' => false,
            'display_on_index' => 1, 'display_subforum_list' => 1,
            'enable_indexing' => 1,
            'enable_icons' => 1, 'enable_prune' => 0, 'enable_shadow_prune' => 0,
            'prune_days' => 7, 'prune_viewed' => 7, 'prune_freq' => 1,
            'prune_shadow_days' => 7, 'prune_shadow_freq' => 1,
            'prune_old_polls' => false, 'prune_announce' => false,
            'prune_sticky' => false, 'show_active' => false,
            'enable_post_review' => true, 'enable_quick_reply' => true,
            'forum_flags' => 0, 'forum_options' => 0,
        ];
        $acp = new \acp_forums();
        $errors = $acp->update_forum_data($data);
        if (!empty($errors) || empty($data['forum_id'])) {
            throw new \RuntimeException('No se pudo crear ' . $f['name'] . ': ' . implode('; ', (array)$errors));
        }
        $id = (int)$data['forum_id'];
        $this->registry->add('forum', $f['slug'], $id);
        return $id;
    }
}
