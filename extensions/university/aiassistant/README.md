# Extensión `university/aiassistant`

**Responsable:** E1 — Sam21  
**Rutas autorizadas:** `extensions/university/aiassistant/`  
**Dependencia pública:** Contrato HTTP de FastAPI en [docs/contracts/ai-api.md](../../../docs/contracts/ai-api.md)

## Propósito (Fase 0)
Demostrar la arquitectura estándar de extensión phpBB 3.3 (controlador, servicio, listener de evento, idiomas `en`/`es` y vista Twig exclusiva) con consulta aislada a `GET http://ai:8000/health`.

- Ruta publicada en Fase 0: `/app.php/aiassistant/status` (o `/aiassistant/status` con `mod_rewrite`).
- Si el servicio `ai` está detenido, la vista responde controladamente sin afectar el resto del foro.
- No inserta botones ni widgets de chat completos en el tema compartido en esta fase.

## Desarrollo
1. Edita únicamente archivos dentro de `extensions/university/aiassistant/`.
2. Reconstruye la imagen `phpbb` (`docker compose up -d --build phpbb`).
3. Activa o desactiva la extensión desde ACP (`Personalizar > Administrar extensiones`) o vía CLI:
   ```bash
   docker compose exec phpbb php bin/phpbbcli.php extension:enable university/aiassistant
   docker compose exec phpbb php bin/phpbbcli.php extension:disable university/aiassistant
   ```

## Criterios de aceptación
- Se activa y desactiva sin errores en phpBB 3.3.20.
- `GET /app.php/aiassistant/status` devuelve HTTP 200 tanto con `ai` activo como detenido.
- Respeta prefijos únicos (`university.aiassistant.*`, `UNIVERSITY_AIASSISTANT_*`).
