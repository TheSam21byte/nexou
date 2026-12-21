<?php
/**
 * Applies the NexoU community manifest through phpBB's own ACP routines.
 * Run from the phpBB root: php ext/university/community/console/seed.php
 */
define('IN_PHPBB', true);
$phpbb_root_path = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR;
$phpEx = 'php';
require $phpbb_root_path . 'common.' . $phpEx;

global $db, $user, $cache, $auth, $phpbb_container, $phpbb_dispatcher, $phpbb_log, $request;

$user->add_lang(['acp/forums', 'acp/profile']);
$seed_path = dirname(__DIR__) . '/config/nexou.seed.json';
$seed = json_decode(file_get_contents($seed_path), true, 512, JSON_THROW_ON_ERROR);

if (($seed['schema_version'] ?? '') !== '1.0') {
    fwrite(STDERR, "Unsupported NexoU seed schema.\n");
    exit(1);
}

require_once $phpbb_root_path . 'includes/acp/acp_forums.' . $phpEx;
$forum_admin = new acp_forums();
$forums = [];
$created = 0;
$existing = 0;

$find_forum = static function (string $name, int $parent_id) use ($db): int {
    $sql = 'SELECT forum_id FROM ' . FORUMS_TABLE . ' WHERE forum_name = ' . $db->sql_escape($name) . ' AND parent_id = ' . $parent_id;
    $result = $db->sql_query($sql);
    $id = (int) $db->sql_fetchfield('forum_id');
    $db->sql_freeresult($result);
    return $id;
};

$forum_data = static function (string $name, string $description, int $parent_id, int $type): array {
    return [
        'parent_id' => $parent_id, 'forum_type' => $type, 'forum_status' => ITEM_UNLOCKED,
        'forum_name' => $name, 'forum_link' => '', 'forum_link_track' => false,
        'forum_desc' => $description, 'forum_desc_uid' => '', 'forum_desc_bitfield' => '', 'forum_desc_options' => 7,
        'forum_rules' => '', 'forum_rules_uid' => '', 'forum_rules_bitfield' => '', 'forum_rules_options' => 7,
        'forum_rules_link' => '', 'forum_image' => '', 'forum_style' => 0,
        'display_subforum_list' => true, 'display_subforum_limit' => false, 'display_on_index' => true,
        'forum_topics_per_page' => 0, 'enable_indexing' => true, 'enable_icons' => true,
        'enable_prune' => false, 'prune_days' => 0, 'prune_viewed' => 0, 'prune_freq' => 0,
        'enable_shadow_prune' => false, 'prune_shadow_days' => 0, 'prune_shadow_freq' => 0,
        'prune_old_polls' => false, 'prune_announce' => false, 'prune_sticky' => false,
        'show_active' => false, 'enable_post_review' => true, 'enable_quick_reply' => true,
        'forum_flags' => FORUM_FLAG_POST_REVIEW, 'forum_options' => 0,
        'forum_password' => '', 'forum_password_confirm' => '', 'forum_password_unset' => true,
    ];
};

foreach ($seed['categories'] as $category) {
    $id = $find_forum($category['name'], 0);
    if (!$id) {
        $data = $forum_data($category['name'], $category['description'], 0, FORUM_CAT);
        $errors = $forum_admin->update_forum_data($data);
        if ($errors) { throw new RuntimeException(implode('; ', $errors)); }
        $id = (int) $db->sql_nextid();
        $created++;
    } else { $existing++; }
    $forums[$category['slug']] = $id;
    foreach ($category['forums'] as $forum) {
        $forum_id = $find_forum($forum['name'], $id);
        if (!$forum_id) {
            $data = $forum_data($forum['name'], $forum['description'], $id, FORUM_POST);
            $errors = $forum_admin->update_forum_data($data);
            if ($errors) { throw new RuntimeException(implode('; ', $errors)); }
            $forum_id = (int) $db->sql_nextid();
            $created++;
        } else { $existing++; }
        $forums[$forum['slug']] = $forum_id;
    }
}

$cache->destroy('sql', FORUMS_TABLE);

require_once $phpbb_root_path . 'includes/functions_user.' . $phpEx;
$group_ids = [];
foreach ($seed['groups'] as $group) {
    $sql = 'SELECT group_id FROM ' . GROUPS_TABLE . ' WHERE group_name = ' . $db->sql_escape($group['name']);
    $result = $db->sql_query($sql);
    $group_id = (int) $db->sql_fetchfield('group_id');
    $db->sql_freeresult($result);
    if (!$group_id) {
        $attributes = [
            'group_colour' => '', 'group_rank' => 0, 'group_avatar' => '',
            'group_avatar_type' => '', 'group_avatar_width' => 0, 'group_avatar_height' => 0,
            'group_legend' => 0, 'group_teampage' => 0,
        ];
        $group_id = 0;
        $errors = group_create($group_id, GROUP_CLOSED, $group['name'], '', $attributes);
        if ($errors) { throw new RuntimeException(implode('; ', $errors)); }
    }
    $group_ids[$group['slug']] = $group_id;
}

$roles = [];
$sql = 'SELECT role_id, role_name FROM ' . ACL_ROLES_TABLE;
$result = $db->sql_query($sql);
while ($row = $db->sql_fetchrow($result)) { $roles[$row['role_name']] = (int) $row['role_id']; }
$db->sql_freeresult($result);
$all_forums = array_values($forums);
foreach ($seed['groups'] as $group) {
    $role_name = $group['role_template'];
    if (isset($roles[$role_name])) {
        $auth->acl_set('group', $group_ids[$group['slug']], $all_forums, $roles[$role_name]);
    }
}
$cache->destroy('sql', FORUMS_TABLE);
echo "Community seed: {$created} forums created, {$existing} already present, " . count($group_ids) . " groups ready.\n";
