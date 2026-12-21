<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'ACL_U_UNIVERSITY_AIASSISTANT_USE' => 'Puede usar el Asistente IA de NexoU (chat, resumen de hilos y borrador de respuesta)',
]);
