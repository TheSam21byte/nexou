<?php
if (!defined('IN_PHPBB')) {
    exit;
}

if (empty($lang) || !is_array($lang)) {
    $lang = [];
}

$lang = array_merge($lang, [
    'UNIVERSITY_WIKI_NAV_LINK' => 'Wiki',
    'UNIVERSITY_WIKI_TITLE' => 'Wiki Colaborativa NexoU',
    'UNIVERSITY_WIKI_INTRO' => 'Guías, procedimientos académicos, recomendaciones de tesis y recursos educativos abiertos elaborados por la comunidad universitaria.',
    'UNIVERSITY_WIKI_ALL_CATEGORIES' => 'Todas las categorías',
    'UNIVERSITY_WIKI_SEARCH_PLACEHOLDER' => 'Buscar artículos en la wiki...',
    'UNIVERSITY_WIKI_SEARCH_BTN' => 'Buscar',
    'UNIVERSITY_WIKI_NEW_ARTICLE' => 'Nuevo artículo',
    'UNIVERSITY_WIKI_EMPTY' => 'No se encontraron artículos que coincidan con tu búsqueda.',
    'UNIVERSITY_WIKI_CREATE_TITLE' => 'Crear artículo en la Wiki',
    'UNIVERSITY_WIKI_EDIT_TITLE' => 'Editar artículo de la Wiki',
    'UNIVERSITY_WIKI_HISTORY_TITLE' => 'Historial de revisiones',
    'UNIVERSITY_WIKI_BACK_INDEX' => 'Volver a la Wiki',
    'UNIVERSITY_WIKI_BACK_ARTICLE' => 'Volver al artículo',
    'UNIVERSITY_WIKI_EDIT_BTN' => 'Editar artículo',
    'UNIVERSITY_WIKI_HISTORY_BTN' => 'Historial de revisiones',
    'UNIVERSITY_WIKI_FIELD_CATEGORY' => 'Categoría',
    'UNIVERSITY_WIKI_FIELD_TITLE' => 'Título del artículo',
    'UNIVERSITY_WIKI_FIELD_SUMMARY' => 'Resumen breve (opcional)',
    'UNIVERSITY_WIKI_FIELD_CONTENT' => 'Contenido',
    'UNIVERSITY_WIKI_FIELD_NOTE' => 'Nota de cambio (motivo de la edición)',
    'UNIVERSITY_WIKI_SAVE_BTN' => 'Guardar artículo',
    'UNIVERSITY_WIKI_CANCEL_BTN' => 'Cancelar',
    'UNIVERSITY_WIKI_META_REVISION' => 'Revisión',
    'UNIVERSITY_WIKI_META_AUTHOR' => 'Autor',
    'UNIVERSITY_WIKI_META_EDITOR' => 'Última edición por',
    'UNIVERSITY_WIKI_META_UPDATED' => 'Actualizado',
    'UNIVERSITY_WIKI_META_NOTE' => 'Nota de cambio',
    'UNIVERSITY_WIKI_CURRENT_BADGE' => 'Actual',
    'UNIVERSITY_WIKI_VIEW_REV' => 'Ver revisión',
    'UNIVERSITY_WIKI_NOT_FOUND' => 'No se encontró el artículo o la revisión solicitada en la Wiki.',
    'UNIVERSITY_WIKI_NO_VIEW_PERMISSION' => 'No tienes permisos para consultar la Wiki.',
    'UNIVERSITY_WIKI_NO_CREATE_PERMISSION' => 'Inicia sesión con una cuenta autorizada para crear artículos en la Wiki.',
    'UNIVERSITY_WIKI_NO_EDIT_PERMISSION' => 'Inicia sesión con una cuenta autorizada para editar artículos en la Wiki.',
    'UNIVERSITY_WIKI_ERR_TITLE' => 'El título debe tener entre 4 y 200 caracteres.',
    'UNIVERSITY_WIKI_ERR_CONTENT' => 'El contenido del artículo debe tener al menos 20 caracteres.',
    'UNIVERSITY_WIKI_ERR_CATEGORY' => 'Selecciona una categoría válida.',
]);
