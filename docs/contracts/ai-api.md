# Contrato de API de IA (`v1`)

**Propietario:** E1 — Sam21  
**Consumidor principal:** `extensions/university/aiassistant` (phpBB)  
**Exposición de red:** únicamente en red privada Docker (`http://ai:8000`). Nunca se expone al navegador ni al host en producción.

## 1. Principios de seguridad y aislamiento
1. **Autorización en phpBB:** phpBB valida sesión y ACL antes de llamar a FastAPI y envía únicamente texto autorizado en el cuerpo JSON. FastAPI **nunca** consulta la base de datos de phpBB ni acepta IDs para recuperar contenido sin verificar permisos.
2. **Autenticación interna:** todos los endpoints bajo `/api/v1/*` exigen el header `X-Internal-Token`. Si `AI_INTERNAL_TOKEN` no está configurado en el servidor, el servicio falla cerrado con HTTP `503`.
3. **Contenido no confiable:** los textos del foro/wiki se tratan como datos no confiables frente a inyección de instrucciones.
4. **Sin publicación automática:** todas las respuestas incluyen `"auto_publish": false`. El usuario revisa y publica manualmente desde phpBB.
5. **Proveedores soportados:**
   - `AI_PROVIDER=mock`: activo por defecto para desarrollo local y CI sin claves ni internet.
   - `AI_PROVIDER=gemini`: implementado mediante el SDK oficial `google-genai` (requiere `GEMINI_API_KEY` válida en `.env` del servidor; nunca se expone al frontend).
   - `AI_PROVIDER=ollama`: reservado como adaptador opcional (`501` si se selecciona).

## 2. Endpoints de salud (sin token y sin invocar modelos)

### `GET /health`
Confirma que el proceso FastAPI está vivo.
```json
{
  "status": "ok",
  "service": "nexou-ai",
  "app_name": "NexoU",
  "provider": "mock"
}
```

### `GET /health/ready`
Valida que `AI_INTERNAL_TOKEN` esté configurado y que el proveedor seleccionado esté implementado y listo, sin consumir cuota.
- `200 OK` cuando `status = "ready"`
- `503 Service Unavailable` cuando `status = "not_ready"`

```json
{
  "status": "ready",
  "provider": "mock",
  "provider_implemented": true,
  "internal_auth_configured": true,
  "details": "Proveedor mock determinista activo (sin llamadas externas)."
}
```

## 3. Endpoints versionados (`/api/v1`)

Header obligatorio: `X-Internal-Token: <AI_INTERNAL_TOKEN>`

### `POST /api/v1/chat`
**Solicitud:**
```json
{
  "message": "¿Qué debo considerar al iniciar una tesis?",
  "context": [
    {
      "source_type": "wiki_article",
      "title": "Guía de tesis",
      "content": "Define el problema y los objetivos específicos.",
      "reference_url": "/wiki/guia-tesis"
    }
  ],
  "locale": "es"
}
```
**Respuesta (`200 OK`):**
```json
{
  "answer": "[mock] Respuesta orientativa sobre: ...",
  "provider": "mock",
  "sources": [
    {
      "title": "Guía de tesis",
      "reference_url": "/wiki/guia-tesis",
      "source_type": "wiki_article"
    }
  ],
  "request_id": "uuid-v4",
  "auto_publish": false
}
```

### `POST /api/v1/summarize`
**Solicitud:**
```json
{
  "topic_title": "Becas de intercambio 2027",
  "posts": [
    { "author_role": "student", "content": "La convocatoria abre en marzo." }
  ],
  "locale": "es"
}
```
**Respuesta (`200 OK`):**
```json
{
  "summary": "[mock] Resumen del hilo 'Becas de intercambio 2027'...",
  "key_points": ["..."],
  "provider": "mock",
  "request_id": "uuid-v4",
  "auto_publish": false
}
```

### `POST /api/v1/suggest`
**Solicitud:**
```json
{
  "topic_title": "Recomendaciones para el primer ciclo",
  "posts": [
    { "author_role": "student", "content": "¿Cómo organizar el horario?" }
  ],
  "user_goal": "Dar consejos prácticos de organización",
  "tone": "helpful",
  "locale": "es"
}
```
**Respuesta (`200 OK`):**
```json
{
  "draft": "[mock] Borrador sugerido...",
  "disclaimer": "Borrador generado por IA. No se publica automáticamente; el usuario debe revisarlo y enviarlo manualmente.",
  "provider": "mock",
  "request_id": "uuid-v4",
  "auto_publish": false
}
```

## 4. Códigos de error estándar

| HTTP | `detail.code` | Causa |
| --- | --- | --- |
| `401` | `UNAUTHORIZED` | Header `X-Internal-Token` faltante o inválido |
| `422` | `INPUT_TOO_LARGE` / validación Pydantic | Entrada inválida o supera `AI_MAX_INPUT_CHARS` |
| `429` | `PROVIDER_RATE_LIMIT` | Límite de cuota o frecuencia alcanzado en Gemini |
| `501` | `PROVIDER_NOT_IMPLEMENTED` | Proveedor reservado (`ollama`) seleccionado antes de su implementación |
| `502` | `PROVIDER_ERROR` | Error de ejecución o respuesta inválida del proveedor IA |
| `503` | `AUTH_NOT_CONFIGURED` / `PROVIDER_NOT_CONFIGURED` | `AI_INTERNAL_TOKEN` o `GEMINI_API_KEY` ausentes en servidor |
| `504` | `PROVIDER_TIMEOUT` | Tiempo límite `AI_REQUEST_TIMEOUT_SECONDS` excedido |

## 5. Especificación OpenAPI
FastAPI expone el esquema OpenAPI dinámicamente en `http://ai:8000/openapi.json` dentro de la red interna Docker.
