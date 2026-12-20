# Extensión `university/community`

**Responsable:** E3  
**Rutas autorizadas:** `extensions/university/community/`, `community/seed/`, `community/policies/`  
**Dependencia pública:** APIs y eventos nativos de phpBB 3.3 (no importar clases internas de `university/aiassistant` ni `university/wiki`).

## Estado en Fase 0
Este directorio contiene únicamente un **esqueleto mínimo activable y desactivable** (`composer.json` + `ext.php`) para validar el ciclo de vida de extensiones en phpBB. **No incluye lógica de dominio ni tablas funcionales.**

## Convenciones obligatorias para E3
- Usar el namespace `university\community\...`.
- Prefijar servicios (`university.community.*`), rutas (`university_community_*`), permisos (`u_university_community_*` / `m_university_community_*`) y claves de idioma (`UNIVERSITY_COMMUNITY_*`).
- Utilizar campos de perfil personalizados nativos de phpBB o migraciones propias de la extensión; **nunca** alterar tablas del núcleo directamente.
- Mantener los datos iniciales reproducibles en `community/seed/` y las reglas de convivencia/ACL en `community/policies/`.

## Flujo de desarrollo
1. Crear rama `feature/community-<tarea>` desde `develop`.
2. Desarrollar controladores, servicios, eventos y migraciones dentro de `extensions/university/community/`.
3. Reconstruir tu entorno local aislado (`docker compose up -d --build phpbb`) y validar activación/desactivación y purga de datos.

## Criterios de aceptación (Fase funcional de E3)
- Categorías y subforos reproducibles mediante procedimiento idempotente.
- Perfiles universitarios opcionales y permisos (ACL) validados con usuarios de prueba.
- Extensión activable, desactivable y con migraciones reversibles sin tocar el núcleo.
