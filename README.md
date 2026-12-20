# NexoU — Comunidad universitaria del Perú

> Diferentes universidades. Una sola comunidad.

**Proyecto académico:** Gerencia de Tecnologías de la Información  
**Tema:** Wikis, foros y comunidades con inteligencia artificial  
**Estado:** Fase 0 implementada y verificada localmente (base colaborativa reproducible con proveedor `mock`).  
**Nombre:** provisional; se puede cambiar sin renombrar los módulos técnicos.

## 1. Descripción

NexoU es una propuesta de plataforma colaborativa basada en phpBB para estudiantes de universidades nacionales y privadas del Perú. Centraliza experiencias universitarias, recursos académicos, recomendaciones, oportunidades y conocimiento generado por la comunidad.

No es una plataforma oficial de las universidades ni presupone que estas respalden sus contenidos.

### Objetivo general

Implementar una comunidad digital que facilite el intercambio y la gestión colaborativa del conocimiento universitario, integrando foros, una wiki e inteligencia artificial mediante componentes independientes y desplegables en la nube.

### Alcance funcional (MVP)

- Registro e inicio de sesión mediante phpBB.
- Foros, temas, respuestas, búsquedas y moderación.
- Organización por universidades, regiones y temas académicos (sin duplicar estructuras innecesariamente).
- Perfiles con universidad y otros datos académicos opcionales.
- Wiki colaborativa con artículos, historial de revisiones y permisos.
- Asistente de IA, resúmenes de discusiones y sugerencias de respuestas no publicadas automáticamente.
- Interfaz en español, adaptable a dispositivos móviles.
- Despliegue mediante Docker Compose y HTTPS.

Fuera del MVP: fine-tuning, aplicaciones móviles nativas, bot de WhatsApp, recomendación avanzada, moderación automática y verificación institucional de identidades.

## 2. Organización de la comunidad

| Categoría | Contenido |
| --- | --- |
| Universidades del Perú | Experiencias en universidades públicas y privadas; subforos según demanda |
| Vida universitaria | Admisión, cursos, ciclos, servicios y adaptación |
| Recursos académicos | Guías, herramientas, referencias y materiales con permiso de difusión |
| Becas y oportunidades | Convocatorias, prácticas, empleos y eventos |
| Tecnología e investigación | Proyectos, tesis, herramientas y colaboración |
| Comunidad | Presentaciones, sugerencias, convivencia y soporte |
| Wiki | Artículos colaborativos, guías y recursos mantenidos por la comunidad |

Los usuarios pueden indicar su universidad sin que ello implique que su identidad o afiliación haya sido verificada. No publicar material de terceros sin autorización ni datos personales sensibles.

## 3. Stack tecnológico

| Capa | Tecnología |
| --- | --- |
| CMS | phpBB `3.3.20` (paquete oficial `.tar.bz2`, SHA-256 verificado al 19/12/2026) |
| Web | PHP `8.3.19`, Apache (`php:8.3.19-apache-bookworm`), Twig, HTML, CSS y JavaScript |
| Base de datos | MariaDB `11.4.5` LTS (`mariadb:11.4.5-noble`) |
| IA | FastAPI `0.115.12`, Python `3.12.10` (`python:3.12.10-slim-bookworm`) |
| Proveedor base (Fase 0) | `mock` determinista por defecto (`AI_PROVIDER=mock`, sin claves ni internet) |
| Proveedores futuros | Gemini (adaptador reservado) y Ollama + Qwen3 1.7B (optativo local, reservado) |
| Red y despliegue | Docker Compose, Nginx, Ubuntu 24.04 LTS, HTTPS |
| Colaboración | Git, GitHub, Pull Requests, CI |

No se usará la etiqueta de imagen `latest` para producción. La versión del paquete phpBB debe quedar fijada y validada mediante la suma SHA-256 oficial del archivo exacto. Dependencias y versiones de imágenes deben quedar documentadas.

## 4. Arquitectura

Se propone un **monolito modular extensible (phpBB) con un microservicio externo de IA**. No es necesario dividir cada funcionalidad del CMS en un microservicio.

```mermaid
flowchart TD
    U[Usuario] -->|HTTPS| N[Nginx]
    N --> P[phpBB]
    subgraph CMS[phpBB: núcleo intacto]
      P --> T[Estilo NexoU]
      P --> C[Extensión community]
      P --> W[Extensión wiki]
      P --> A[Extensión aiassistant]
    end
    P --> D[(MariaDB)]
    A -->|HTTP interno autenticado| F[FastAPI]
    F --> G[Gemini API]
    F -. Desarrollo opcional .-> O[Ollama]
```

### Principios

- **Extensibilidad:** usar las APIs, hooks, eventos, migraciones, rutas y servicios soportados por phpBB. Nunca modificar su núcleo.
- **Separación de responsabilidades:** módulos comunitario, wiki, estilo y adaptador IA independientes.
- **MVC y servicios:** controladores delgados, lógica de negocio en servicios y plantillas separadas.
- **Puertos y adaptadores en IA:** interfaz de proveedores desacoplada de Gemini, Ollama y un proveedor simulado.
- **Inyección de dependencias:** servicios de phpBB mediante su contenedor; dependencias FastAPI explícitas.
- **Contratos:** API versionada, OpenAPI, configuraciones y puntos de extensión documentados.
- **Despliegues reproducibles:** imágenes fijadas, variables de entorno, datos persistentes y migraciones.
- **Fallo aislado:** si el servicio IA no responde, el resto de la comunidad sigue operando.

Las extensiones pueden usar servicios y eventos del núcleo; no deben importar clases internas de otras extensiones. Si necesitan interoperar, acuerdan previamente un contrato público y usan adaptadores.

## 5. Estructura objetivo del repositorio

```text
nexou-platform/
├── ai/                          # E1: Sam21
│   ├── app/
│   │   ├── api/
│   │   ├── core/
│   │   ├── domain/
│   │   ├── services/
│   │   └── providers/
│   ├── tests/
│   ├── Dockerfile
│   └── requirements.txt
├── extensions/
│   └── university/
│       ├── aiassistant/         # E1
│       ├── community/           # E3
│       └── wiki/                # E4
├── styles/
│   └── university_theme/        # E2
├── community/
│   ├── seed/                    # E3: datos iniciales reproducibles
│   └── policies/                # E3
├── infrastructure/             # E1
│   ├── phpbb/
│   ├── nginx/
│   └── scripts/
├── docs/
│   ├── architecture.md
│   ├── contracts/
│   └── onboarding.md
├── .github/
├── compose.yaml                 # E1
├── compose.prod.yaml            # E1
├── .env.example
├── .gitignore
├── AGENTS.md
└── README.md
```

Los identificadores técnicos `university` y `university_theme` son neutrales para permitir elegir otra marca. Los archivos de cada extensión se copian o montan en `ext/university/<nombre>` de phpBB; los estilos en `styles/<nombre>`. El núcleo se obtiene desde el paquete oficial, no se versiona como código propio. Cada módulo contiene documentación y pruebas propias.

## 6. Responsabilidades y límites

| Integrante | Entregable | Área de escritura |
| --- | --- | --- |
| E1 – Sam21 | Base, integración IA, infraestructura, CI y despliegue | ai/, extensions/university/aiassistant/, infrastructure/, Compose, integraciones |
| E2 | Estilo propio basado en prosilver; identidad, responsive y accesibilidad | styles/university_theme/ |
| E3 | Foros, perfiles universitarios, grupos, ACL, configuración y datos iniciales | extensions/university/community/, community/ |
| E4 | Wiki, páginas, revisiones, categorías y ACL de edición | extensions/university/wiki/ |

E2 define tokens visuales y conserva los puntos de evento Twig del núcleo. Las vistas y assets específicos de una extensión pertenecen a esa extensión; no editan el tema general. E3 usa la administración nativa del CMS y una extensión/configuración reproducible; no modifica tablas directamente ni invade el módulo wiki. E4 usa tablas y migraciones propias de su extensión; no modifica el núcleo o las tablas de comunidad. E1 coordina interfaces y construye la imagen conjunta sin alterar implementaciones ajenas.

### Condiciones de entrega

- E1: CMS instalable, API saludable, proveedor simulado funcional, IA conectable y errores controlados.
- E2: tema activable sin errores ni eliminación de eventos de extensión; funciona en móvil.
- E3: categorías reproducibles, perfiles y permisos comprobados con usuarios de prueba.
- E4: creación/edición de artículos, revisiones consultables, permisos y validación de entrada.
- Todos: README de módulo, pruebas, cambios revisados y demostración en entorno aislado.

## 7. Contrato de IA

phpBB autentica al usuario, verifica sus permisos y envía a FastAPI únicamente texto autorizado y necesario. FastAPI no consulta directamente la base de datos del foro. El navegador nunca recibe la clave del proveedor ni llama directamente a FastAPI.

| Método | Ruta | Finalidad |
| --- | --- | --- |
| GET | /health | Estado del proceso, sin llamar al proveedor |
| GET | /health/ready | Estado de configuración/dependencias, sin generar contenido |
| POST | /api/v1/chat | Preguntas del usuario |
| POST | /api/v1/summarize | Resumen de hilo autorizado |
| POST | /api/v1/suggest | Borrador de respuesta |

Ejemplo de solicitud de chat (contrato inicial):

```json
{
  "message": "¿Qué debo considerar al iniciar una tesis?",
  "context": []
}
```

Ejemplo de respuesta:

```json
{
  "answer": "Ejemplo de respuesta generada.",
  "provider": "mock",
  "sources": [],
  "request_id": "example-request"
}
```

Para summarize/suggest se definirá un esquema explícito con texto autorizado, no IDs que permitan a FastAPI omitir las ACL. Si se incluyen fuentes, usar únicamente referencias verificadas entregadas por phpBB. Usar autenticación interna, límites de tamaño y frecuencia, timeouts, manejo de cuota agotada y errores sin exponer secretos. Tratar publicaciones como datos no confiables frente a inyección de instrucciones. No enviar mensajes privados ni datos sensibles al proveedor; informar al usuario sobre el procesamiento externo.

La configuración inicial debe usar `AI_PROVIDER=mock` para habilitar trabajo sin credenciales o internet. Gemini se activa con una clave válida. Ollama es opcional y no forma parte del despliegue base.

## 8. Estrategia Git y aislamiento

- `main`: versión desplegable; `develop`: integración.
- Ramas cortas: `feature/ai-...`, `feature/theme-...`, `feature/community-...`, `feature/wiki-...`, `feature/infra-...`.
- Crear ramas desde `develop` actualizado; no acumular ramas permanentes divergentes.
- PR por tarea, con pruebas y área de cambios declarada.
- Cambios fuera del módulo requieren acuerdo y PR del propietario.
- Prohibir cambios directos a main/develop, force push y eliminación de ramas protegidas.
- Configurar CODEOWNERS con los usuarios reales y exigir revisión apropiada cuando el plan GitHub lo permita. No permitir que colaboradores se salten las reglas de integración. Limitar credenciales de producción a E1.

CODEOWNERS no otorga permisos por carpeta; un colaborador con escritura puede modificar el contenido de su rama. En un monorepo, añadir CI de ámbito por PR con una correspondencia explícita de identidades, revisión de cambios compartidos y protección de su propia configuración. Si el plan no permite exigir esos controles, usar revisión de PR manual con acceso de solo lectura y forks cuando proceda.

Si se exige aislamiento real de escritura, separar AI/infraestructura, tema, comunidad y wiki en cuatro repositorios; E1 integra releases o commits inmutables. El monorepo anterior es la opción inicial por simplicidad, no una garantía de aislamiento de permisos.

Cada integrante usa una instalación y volúmenes Docker propios, nunca la BD de otro integrante ni la de producción.

## 9. Inicio local (procedimiento verificado)

> Para la guía completa paso a paso orientada a cada integrante (E1, E2, E3 y E4), consulta [docs/instalacion-local.md](docs/instalacion-local.md) y [docs/onboarding.md](docs/onboarding.md).

Requisitos: Git, Docker Engine/Desktop (activo) y Docker Compose v2.

```bash
# 1. Crear archivo local de entorno (PowerShell: Copy-Item .env.example .env)
cp .env.example .env
# Editar .env y reemplazar los valores CHANGE_ME_* por secretos locales

# 2. Validar y levantar servicios en entorno aislado (AI_PROVIDER=mock por defecto)
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

Scripts incluidos en `infrastructure/scripts/`:
- **Iniciar:** `.\infrastructure\scripts\start.ps1` (o `bash infrastructure/scripts/start.sh`)
- **Cerrar `/install` tras instalar:** `.\infrastructure\scripts\lock-install.ps1` (o `bash infrastructure/scripts/lock-install.sh`)
- **Verificar salud, aislamiento de red y API mock:** `.\infrastructure\scripts\verify.ps1` (o `bash infrastructure/scripts/verify.sh`)
- **Respaldo / restauración de pruebas:** `backup.ps1` / `restore.ps1` (y equivalentes `.sh`)

Flujo inicial verificado:
- Abrir `http://localhost:8080/install/` y completar el instalador oficial de phpBB usando el hostname interno **`db`** (no `localhost`) para MariaDB.
- Ejecutar `lock-install.ps1` / `lock-install.sh` (o reiniciar `phpbb`): al detectar `PHPBB_INSTALLED` en `config.php`, el entrypoint retira `/install` automáticamente y devuelve `404`.
- Confirmar que el foro responde en `http://localhost:8080/` y persiste su estado tras `docker compose down` + `docker compose up -d`.
- Activar extensiones desde ACP (`Personalizar > Administrar extensiones`) o vía `docker compose exec -u www-data phpbb php bin/phpbbcli.php extension:enable university/aiassistant` (seguido de `cache:purge` si se activa por CLI).
- Con `university/aiassistant` activa, `http://localhost:8080/app.php/aiassistant/status` muestra conectividad con FastAPI (`mock`) y degrada sin romper el foro si el contenedor `ai` se detiene.

### Solución de problemas frecuentes
- **Docker Desktop detenido (`open //./pipe/dockerDesktopLinuxEngine`):** iniciar Docker Desktop antes de ejecutar Compose.
- **Puerto `8080` ocupado:** cambiar `HTTP_PORT` en `.env` y ejecutar `docker compose up -d`.
- **Error de BD en el instalador:** usar `db` como servidor de base de datos, nunca `localhost`.
- **Ruta de extensión nueva devuelve `404` tras activar por CLI:** limpiar caché con `docker compose exec -u www-data phpbb php bin/phpbbcli.php cache:purge`.

Variables de referencia: `COMPOSE_PROJECT_NAME`, `APP_NAME`, `APP_URL`, `HTTP_PORT`, `PHPBB_VERSION`, `PHPBB_SHA256`, `PHPBB_ALLOW_INSTALL`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `AI_PROVIDER`, `AI_INTERNAL_TOKEN`, `AI_SERVICE_URL`, `AI_REQUEST_TIMEOUT_SECONDS`, `AI_MAX_INPUT_CHARS`, `GEMINI_API_KEY`, `GEMINI_MODEL`, `OLLAMA_BASE_URL`, `OLLAMA_MODEL`. No subir `.env`, `config.php` con secretos, certificados ni backups a Git.

## 10. Producción y protección de datos

E1 desplegará primero en un entorno de prueba. VPS Ubuntu; Nginx con HTTPS; puerto del CMS enlazado a loopback si se usa Nginx del host; DB y API IA solo en red privada Docker. Mantener nombres de proyecto, redes y volúmenes separados de BioSpot y otros servicios.

```bash
docker compose -f compose.yaml -f compose.prod.yaml config
docker compose -f compose.yaml -f compose.prod.yaml up -d --build
docker compose -f compose.yaml -f compose.prod.yaml ps
```

Comandos objetivos, no ejecutar sobre una VPS real hasta validar la configuración, backups, capacidad, dominio y rutas persistentes. Conservar config.php, archivos subidos, avatares, datos de almacenamiento y base de datos con permisos correctos; evitar volúmenes que oculten el código de la imagen. Hacer backup de DB y datos persistentes; probar restauración antes de actualizar. No usar `docker compose down -v` sobre entornos con datos.

## 11. Evaluación académica

| Indicador | Evidencia |
| --- | --- |
| Gestión del conocimiento | Artículos wiki, revisiones y recursos |
| Comunicación | Foros, temas, respuestas y participación |
| Asistencia IA | Casos de chat, resumen, error de proveedor |
| Gobernanza | Roles, ACL, políticas y auditoría de cambios |
| Usabilidad | Pruebas en móvil y escritorio |
| Infraestructura | HTTPS, healthchecks, logs y restauración |

## 12. Referencias técnicas

- phpBB: https://www.phpbb.com/downloads/
- Requisitos e instalación: https://www.phpbb.com/community/docs/INSTALL.html
- Extensiones: https://area51.phpbb.com/docs/dev/3.3.x/extensions/tutorial_key_concepts.html
- Eventos: https://area51.phpbb.com/docs/dev/3.3.x/extensions/tutorial_events.html
- Docker Compose en producción: https://docs.docker.com/compose/how-tos/production/
- Gemini: https://ai.google.dev/gemini-api/docs
- Ollama: https://ollama.com/library/qwen3
- GitHub CODEOWNERS: https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/about-code-owners

La licencia de phpBB es GPLv2. Conservar sus avisos y evaluar las obligaciones de licencia de extensiones, estilos y dependencias antes de distribuir el proyecto. La licencia de código propio queda pendiente de decisión del equipo.
