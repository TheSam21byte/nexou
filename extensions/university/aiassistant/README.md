# Extensión `university/aiassistant`

**Responsable:** E1 — Sam21  
**Rutas autorizadas:** `extensions/university/aiassistant/`  
**Dependencia pública:** Contrato HTTP de FastAPI en [docs/contracts/ai-api.md](../../../docs/contracts/ai-api.md)

## Funcionalidades implementadas (Fase 1)
1. **Asistente universitario IA (`/app.php/aiassistant/chat`):** vista dedicada para usuarios autenticados con permiso `u_university_aiassistant_use`, protección CSRF, límite de consumo por hora y aviso de procesamiento externo.
2. **Resumen de hilos (`POST /app.php/aiassistant/summarize/{topic_id}`):** botón inyectado mediante evento Twig nativo (`viewtopic_topic_tools_after`) que verifica `f_read`, lee únicamente publicaciones aprobadas, aplica caché por `(topic_id, topic_last_post_id)` y muestra resumen + puntos clave.
3. **Sugerencia de borrador de respuesta (`POST /app.php/aiassistant/suggest/{topic_id}`):** panel en el editor de respuesta (`posting_editor_message_after`) con selector de tono y objetivo opcional; genera un borrador editable que el usuario inserta manualmente (**nunca se publica automáticamente**).
4. **Diagnóstico (`/app.php/aiassistant/status`):** consulta `/health` sin consumir cuota.

## Seguridad y aislamiento
- Solo usuarios registrados con permiso `u_university_aiassistant_use` pueden consumir IA (los invitados no consumen cuota).
- Rate limiting por usuario configurable (`university_aiassistant_rate_limit_per_hour`, por defecto `20/hora`).
- Si el servicio `ai` o Gemini no están disponibles, la extensión muestra un mensaje controlado y el foro continúa operando normalmente.
- Todos los estilos y scripts viven exclusivamente en `extensions/university/aiassistant/styles/all/` sin modificar `prosilver` ni `university_theme`.

## Desarrollo y activación
```bash
docker compose up -d --build phpbb
docker compose exec -u www-data phpbb php bin/phpbbcli.php extension:enable university/aiassistant
docker compose exec -u www-data phpbb php bin/phpbbcli.php cache:purge
```
