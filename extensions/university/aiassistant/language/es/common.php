<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'UNIVERSITY_AIASSISTANT_PAGE_TITLE' => 'Estado del Asistente IA',
    'UNIVERSITY_AIASSISTANT_HEADING' => 'Estado de integración del servicio IA (Fase 0)',
    'UNIVERSITY_AIASSISTANT_DESCRIPTION' => 'Esta vista de diagnóstico comprueba la conectividad interna entre phpBB y el microservicio FastAPI sin invocar modelos externos.',
    'UNIVERSITY_AIASSISTANT_STATUS_LABEL' => 'Estado del servicio',
    'UNIVERSITY_AIASSISTANT_PROVIDER_LABEL' => 'Proveedor configurado',
    'UNIVERSITY_AIASSISTANT_ONLINE' => 'Disponible',
    'UNIVERSITY_AIASSISTANT_OFFLINE' => 'No disponible (el foro continúa funcionando normalmente)',
]);
