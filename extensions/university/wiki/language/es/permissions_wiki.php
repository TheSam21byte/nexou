<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'ACL_U_UNIVERSITY_WIKI_VIEW' => 'Puede consultar artículos e historial de la Wiki NexoU',
    'ACL_U_UNIVERSITY_WIKI_CREATE' => 'Puede crear nuevos artículos en la Wiki NexoU',
    'ACL_U_UNIVERSITY_WIKI_EDIT' => 'Puede editar artículos en la Wiki NexoU',
    'ACL_M_UNIVERSITY_WIKI_MANAGE' => 'Puede moderar y gestionar contenido de la Wiki NexoU',
]);
