# Servicio de IA (`ai/`)

**Responsable:** E1 — Sam21  
**Ruta autorizada:** `ai/`  
**Contrato público:** [docs/contracts/ai-api.md](../docs/contracts/ai-api.md)

## Propósito
Microservicio FastAPI desacoplado de phpBB encargado de procesar consultas de chat, resúmenes de hilos y sugerencias de borrador **sin publicar automáticamente** ni consultar la base de datos de phpBB.

## Capas
- `app/api/`: routers HTTP (`/health`, `/health/ready`, `/api/v1/*`) y dependencias.
- `app/core/`: configuración tipada, seguridad por token interno (`X-Internal-Token`) y excepciones controladas.
- `app/domain/`: modelos Pydantic de solicitud, respuesta y errores.
- `app/services/`: orquestación, límites de tamaño, timeouts y sanitización básica de contenido no confiable.
- `app/providers/`: protocolo `AIProvider`, factoría, proveedor `mock` determinista y adaptadores reservados para `gemini` y `ollama` (pendientes de implementación en fases posteriores).

## Desarrollo y pruebas locales
```bash
# Ejecutar tests dentro de un contenedor efímero (sin instalar nada en el host)
docker run --rm -v "${PWD}/ai:/app" -w /app python:3.12.10-slim-bookworm \
  sh -c "pip install -q -r requirements-dev.txt && ruff check app tests && pytest -v"
```

## Criterios de aceptación (Fase 0)
- `/health` y `/health/ready` responden sin invocar modelos ni consumir cuota.
- `/api/v1/chat`, `/api/v1/summarize` y `/api/v1/suggest` funcionan con `AI_PROVIDER=mock`.
- Peticiones sin `X-Internal-Token` válido son rechazadas (`401`) y sin token configurado en servidor fallan cerrado (`503`).
- Suite `pytest` y lint `ruff` pasan sin llamadas externas.
