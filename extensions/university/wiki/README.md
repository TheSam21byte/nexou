# Extensión `university/wiki`

**Responsable:** E4  
**Rutas autorizadas:** `extensions/university/wiki/`  
**Dependencia pública:** APIs, sistema de permisos y migraciones nativas de phpBB 3.3 (no importar clases internas de `university/community` ni `university/aiassistant`).

## Estado en Fase 0
Este directorio contiene únicamente un **esqueleto mínimo activable y desactivable** (`composer.json` + `ext.php`). **No incluye tablas funcionales ni lógica de dominio.**

## Convenciones obligatorias para E4
- Usar el namespace `university\wiki\...`.
- Prefijar tablas propias con `$this->table_prefix . 'university_wiki_*'` (ej. `phpbb_university_wiki_pages`, `phpbb_university_wiki_revisions`) mediante migraciones oficiales en `migrations/` con `update_schema()` y `revert_schema()`.
- Prefijar servicios (`university.wiki.*`), rutas (`university_wiki_*`), permisos (`u_university_wiki_*`, `m_university_wiki_*`) y claves de idioma (`UNIVERSITY_WIKI_*`).
- Nunca modificar tablas del núcleo de phpBB ni las tablas del módulo comunitario.

## Flujo de desarrollo
1. Crear rama `feature/wiki-<tarea>` desde `develop`.
2. Implementar migraciones, repositorios/servicios, controladores, plantillas y pruebas dentro de `extensions/university/wiki/`.
3. Validar activación, desactivación y reversión de migraciones en tu entorno Docker aislado.

## Criterios de aceptación (Fase funcional de E4)
- Creación y edición de artículos wiki con historial de revisiones consultable.
- Permisos ACL por rol y validación/sanitización de entrada.
- Migraciones reversibles y vistas propias sin alterar el tema compartido.
