<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'UNIVERSITY_AIASSISTANT_PAGE_TITLE' => 'AI Assistant Status',
    'UNIVERSITY_AIASSISTANT_HEADING' => 'AI Service Integration Status (Phase 0)',
    'UNIVERSITY_AIASSISTANT_DESCRIPTION' => 'This diagnostic page verifies internal connectivity between phpBB and the decoupled FastAPI AI service without invoking external models.',
    'UNIVERSITY_AIASSISTANT_STATUS_LABEL' => 'Service status',
    'UNIVERSITY_AIASSISTANT_PROVIDER_LABEL' => 'Configured provider',
    'UNIVERSITY_AIASSISTANT_ONLINE' => 'Available',
    'UNIVERSITY_AIASSISTANT_OFFLINE' => 'Unavailable (forum continues operating normally)',
]);
