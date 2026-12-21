<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'ACL_U_UNIVERSITY_WIKI_VIEW' => 'Can view NexoU Wiki articles and revision history',
    'ACL_U_UNIVERSITY_WIKI_CREATE' => 'Can create new NexoU Wiki articles',
    'ACL_U_UNIVERSITY_WIKI_EDIT' => 'Can edit NexoU Wiki articles',
    'ACL_M_UNIVERSITY_WIKI_MANAGE' => 'Can moderate and manage NexoU Wiki content',
]);
