# Arquitectura del sistema — NexoU (Fase 0)

## 1. Visión general
NexoU adopta una arquitectura de **monolito modular extensible (phpBB 3.3.20)** acoplado mediante contratos HTTP internos a un **microservicio externo de IA (FastAPI)**.

```mermaid
flowchart TD
    U[Usuario / Navegador] -->|HTTPS en prod / HTTP localhost en dev| N[Nginx del host en prod]
    N -->|Proxy 127.0.0.1:HTTP_PORT| P[Contenedor phpbb: PHP 8.3 + Apache]
    subgraph CMS["phpBB 3.3.20 (núcleo intacto)"]
        P --> T["styles/university_theme (E2)"]
        P --> C["ext/university/community (E3)"]
        P --> W["ext/university/wiki (E4)"]
        P --> A["ext/university/aiassistant (E1)"]
    end
    P -->|mysqli - red privada| D[(Contenedor db: MariaDB 11.4.5)]
    A -->|HTTP interno + X-Internal-Token| F[Contenedor ai: FastAPI + Python 3.12]
    F --> M[MockAIProvider - activo en Fase 0]
    F -. Futuro .-> G[GeminiAIProvider - reservado]
    F -. Opcional local .-> O[OllamaAIProvider - reservado]
```

## 2. Versiones fijadas (verificadas al 19/12/2026)
- **phpBB:** `3.3.20` (paquete completo oficial `.tar.bz2`, SHA-256 `1121db76343d67749aa12091fdcf75089f5b0b99ab85c5968e70bc5d59d2e297`).
- **PHP / Apache:** `php:8.3.19-apache-bookworm` con extensiones `mysqli`, `gd`, `mbstring`, `xml`, `zip`, `intl`, `opcache` (+ `json`, `zlib`, `curl` integradas).
- **MariaDB:** `mariadb:11.4.5-noble` (rama 11.4 LTS).
- **Python / FastAPI:** `python:3.12.10-slim-bookworm`, FastAPI `0.115.12`, Uvicorn `0.34.0`, Pydantic `2.10.6`.

## 3. Persistencia vs. imagen inmutable

| Ruta en contenedor `phpbb` | Estrategia | Justificación |
| --- | --- | --- |
| `/var/www/html` (código núcleo, `ext/university/*`, `styles/university_theme`) | **Inmutable en imagen** | Garantiza actualizaciones reproducibles sin ocultar código con volúmenes. |
| `/var/www/phpbb-config/config.php` (enlazado a `/var/www/html/config.php`) | **Volumen `phpbb_config`** | Preserva configuración instalada y sales criptográficas al reconstruir imágenes. |
| `/var/www/html/files` | **Volumen `phpbb_files`** | Persiste archivos adjuntos subidos por usuarios. |
| `/var/www/html/images` | **Volumen `phpbb_images`** | Persiste avatares (`images/avatars/upload`) y rangos; inicializado desde semilla solo si está vacío. |
| `/var/www/html/store` | **Volumen `phpbb_store`** | Persiste respaldos ACP y almacenamiento interno de phpBB. |
| `/var/www/html/cache` | **Efímero (regenerable)** | phpBB reconstruye plantillas compiladas y caché automáticamente. |
| `/var/lib/mysql` (contenedor `db`) | **Volumen `db_data`** | Persiste la base de datos MariaDB. |

## 4. Decisiones arquitectónicas breves (ADRs)

### ADR-01: Monolito modular phpBB + microservicio externo FastAPI
- **Decisión:** Mantener foros, perfiles, ACL y wiki como extensiones phpBB y aislar únicamente la IA en FastAPI.
- **Alternativa descartada:** Dividir foros, perfiles y wiki en microservicios independientes (complejidad innecesaria para un equipo de 4 personas).
- **Consecuencia:** Fallo aislado de IA (si `ai` cae, el foro sigue funcionando) y uso directo del sistema de sesiones/ACL de phpBB.

### ADR-02: Núcleo phpBB descargado con SHA-256 en build, no versionado en Git
- **Decisión:** El `Dockerfile` descarga `phpBB-3.3.20.tar.bz2`, verifica su SHA-256 y copia encima únicamente `extensions/university/*` y `styles/university_theme/`.
- **Alternativa descartada:** Subir todo phpBB a Git o montar `/var/www/html` completo como volumen.
- **Consecuencia:** Repositorio limpio, actualizaciones controladas y garantía de núcleo intacto.

### ADR-03: Proveedor `mock` por defecto y adaptadores `gemini`/`ollama` diferidos
- **Decisión:** Usar el protocolo `AIProvider` + factoría con `MockAIProvider` activo por defecto (`AI_PROVIDER=mock`), dejando `GeminiAIProvider` y `OllamaAIProvider` marcados explícitamente como no implementados (`501`) en Fase 0.
- **Alternativa descartada:** Exigir claves Gemini o descargar pesos Ollama desde el primer día.
- **Consecuencia:** Cualquier integrante y el pipeline CI ejecutan pruebas deterministas sin internet ni costos.

### ADR-04: Monorepo con gobernanza por carpetas (y límite real de `CODEOWNERS`)
- **Decisión:** Iniciar en un monorepo con carpetas separadas por integrante, `AGENTS.md`, `CODEOWNERS` y CI de verificación.
- **Alternativa descartada:** Cuatro repositorios separados desde Fase 0 (mayor fricción de integración inicial).
- **Consecuencia:** `CODEOWNERS` sirve para solicitar revisión, **no** restringe escritura por carpeta; el aislamiento real depende de reglas de protección de ramas en GitHub y revisión de PRs.
