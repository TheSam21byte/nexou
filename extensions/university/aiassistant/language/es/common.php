<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'UNIVERSITY_AIASSISTANT_PAGE_TITLE' => 'Estado del Asistente IA',
    'UNIVERSITY_AIASSISTANT_HEADING' => 'Estado de integración del servicio IA',
    'UNIVERSITY_AIASSISTANT_DESCRIPTION' => 'Esta vista de diagnóstico comprueba la conectividad interna entre phpBB y el microservicio FastAPI sin invocar modelos externos.',
    'UNIVERSITY_AIASSISTANT_STATUS_LABEL' => 'Estado del servicio',
    'UNIVERSITY_AIASSISTANT_PROVIDER_LABEL' => 'Proveedor configurado',
    'UNIVERSITY_AIASSISTANT_ONLINE' => 'Disponible',
    'UNIVERSITY_AIASSISTANT_OFFLINE' => 'No disponible (el foro continúa funcionando normalmente)',

    'UNIVERSITY_AIASSISTANT_NAV_LINK' => 'Asistente IA',
    'UNIVERSITY_AIASSISTANT_CHAT_TITLE' => 'Asistente Universitario IA',
    'UNIVERSITY_AIASSISTANT_CHAT_INTRO' => 'Realiza consultas sobre vida universitaria, métodos de estudio, planificación de tesis o recursos académicos.',
    'UNIVERSITY_AIASSISTANT_PRIVACY_NOTICE' => 'Aviso: tus consultas se procesan mediante el servicio de IA configurado (Gemini o proveedor mock). No compartas contraseñas, DNI ni mensajes privados. Las respuestas son orientativas y nunca se publican automáticamente.',
    'UNIVERSITY_AIASSISTANT_PROMPT_LABEL' => 'Tu consulta',
    'UNIVERSITY_AIASSISTANT_PROMPT_PLACEHOLDER' => 'Ejemplo: ¿Qué pasos debo seguir para estructurar mi plan de tesis?',
    'UNIVERSITY_AIASSISTANT_SUBMIT' => 'Consultar al asistente',
    'UNIVERSITY_AIASSISTANT_ANSWER_HEADING' => 'Respuesta del asistente',
    'UNIVERSITY_AIASSISTANT_LOGIN_REQUIRED' => 'Debes iniciar sesión con una cuenta autorizada para usar el Asistente IA.',
    'UNIVERSITY_AIASSISTANT_EMPTY_MESSAGE' => 'Escribe una consulta antes de enviar.',
    'UNIVERSITY_AIASSISTANT_RATE_LIMIT' => 'Alcanzaste el límite por hora (%d solicitudes/hora). Intenta nuevamente más tarde.',
    'UNIVERSITY_AIASSISTANT_NO_POSTS' => 'No hay publicaciones visibles para procesar en este hilo.',

    'UNIVERSITY_AIASSISTANT_SUMMARIZE_BTN' => 'Resumir hilo (IA)',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_LOADING' => 'Generando resumen...',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_HEADING' => 'Resumen del hilo (IA)',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_KEY_POINTS' => 'Puntos clave',
    'UNIVERSITY_AIASSISTANT_SUMMARIZE_CACHED' => 'Resumen en caché',

    'UNIVERSITY_AIASSISTANT_SUGGEST_HEADING' => 'Asistente de borrador de respuesta (IA)',
    'UNIVERSITY_AIASSISTANT_SUGGEST_NOTICE' => 'Genera un borrador editable a partir de este hilo. Nunca se publica automáticamente.',
    'UNIVERSITY_AIASSISTANT_SUGGEST_GOAL_LABEL' => 'Objetivo de tu respuesta (opcional)',
    'UNIVERSITY_AIASSISTANT_SUGGEST_GOAL_PLACEHOLDER' => 'Ejemplo: Recomendar una herramienta de organización y recordar revisar fuentes oficiales',
    'UNIVERSITY_AIASSISTANT_SUGGEST_TONE_LABEL' => 'Tono',
    'UNIVERSITY_AIASSISTANT_TONE_HELPFUL' => 'Cercano y colaborativo',
    'UNIVERSITY_AIASSISTANT_TONE_ACADEMIC' => 'Académico y formal',
    'UNIVERSITY_AIASSISTANT_TONE_CONCISE' => 'Breve y directo',
    'UNIVERSITY_AIASSISTANT_SUGGEST_BTN' => 'Sugerir borrador',
    'UNIVERSITY_AIASSISTANT_SUGGEST_LOADING' => 'Generando borrador...',
    'UNIVERSITY_AIASSISTANT_INSERT_BTN' => 'Insertar en el editor',
]);
