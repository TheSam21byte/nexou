# Extensión `university/wiki`

**Responsable del módulo:** Carpio (implementación MVP completada para integración)  
**Rutas autorizadas:** `extensions/university/wiki/`  
**Dependencia pública:** APIs, autenticación, migraciones y permisos nativos de phpBB 3.3.

## Funcionalidades implementadas
- **Tablas propias mediante migración reversible (`migrations/v100_install.php`):**
  - `phpbb_university_wiki_categories`
  - `phpbb_university_wiki_articles`
  - `phpbb_university_wiki_revisions`
- **Permisos independientes de foros:**
  - `u_university_wiki_view` (invitados y usuarios registrados)
  - `u_university_wiki_create` (usuarios registrados)
  - `u_university_wiki_edit` (usuarios registrados)
  - `m_university_wiki_manage` (moderadores/administradores)
- **Rutas públicas y de gestión:**
  - `GET /app.php/wiki`: listado, filtro por categoría y búsqueda básica (`?q=...&category=...`).
  - `GET/POST /app.php/wiki/new`: creación de artículos con validación y protección CSRF.
  - `GET /app.php/wiki/article/{slug}`: lectura de artículo con metadatos y versión actual.
  - `GET/POST /app.php/wiki/article/{slug}/edit`: edición con nota de cambio y generación automática de nueva revisión.
  - `GET /app.php/wiki/article/{slug}/history`: historial de revisiones.
  - `GET /app.php/wiki/article/{slug}/revision/{revision_number}`: consulta de revisión histórica.
- **Seed sintético idempotente por CLI:**
  ```bash
  docker compose exec -u www-data phpbb php bin/phpbbcli.php nexou:wiki:seed
  ```
  Crea 6 categorías universitarias y 6 artículos demostrativos (incluyendo un historial de 2 revisiones en el artículo de plan de tesis) sin duplicar en ejecuciones repetidas.
