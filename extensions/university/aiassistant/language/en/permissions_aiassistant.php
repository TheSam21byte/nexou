<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'ACL_U_UNIVERSITY_AIASSISTANT_USE' => 'Can use the NexoU AI Assistant (chat, topic summary, reply draft)',
]);
