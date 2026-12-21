# Servicio de IA (`ai/`)

**Responsable:** E1 — Sam21  
**Ruta autorizada:** `ai/`  
**Contrato público:** [docs/contracts/ai-api.md](../docs/contracts/ai-api.md)

## Propósito
Microservicio FastAPI desacoplado de phpBB encargado de procesar consultas de chat universitario, resúmenes estructurados de hilos y sugerencias de borrador **sin publicar automáticamente** ni consultar la base de datos de phpBB.

## Capas
- `app/api/`: routers HTTP (`/health`, `/health/ready`, `/api/v1/*`) y dependencias.
- `app/core/`: configuración tipada, seguridad por token interno (`X-Internal-Token`), prompts universitarios anti-inyección (`prompts.py`) y excepciones controladas (`errors.py`).
- `app/domain/`: modelos Pydantic de solicitud, respuesta y errores.
- `app/services/`: orquestación, límites de tamaño, timeouts y aislamiento de errores del proveedor.
- `app/providers/`: protocolo `AIProvider`, factoría, `MockAIProvider` (por defecto), `GeminiAIProvider` (implementado con SDK oficial `google-genai`) y `OllamaAIProvider` (reservado).

## Activar Google Gemini en entorno local
En tu `.env` local (nunca versionado en Git):
```env
AI_PROVIDER=gemini
GEMINI_API_KEY=<TU_API_KEY_DE_GOOGLE_AI_STUDIO>
GEMINI_MODEL=gemini-3.5-flash-lite
```
Luego reinicia el contenedor `ai`:
```bash
docker compose up -d --build ai
```
Para volver al modo sin internet ni cuota, cambia `AI_PROVIDER=mock`.

## Desarrollo y pruebas locales
```bash
# Ejecutar lint y tests unitarios (sin llamadas externas)
docker run --rm -v "${PWD}/ai:/app" -w /app python:3.12.10-slim-bookworm \
  sh -c "pip install -q -r requirements-dev.txt && ruff check app tests && pytest -v"
```
