# Datos iniciales reproducibles (`community/seed/`)

**Responsable:** E3  
**Propósito:** Definir de forma declarativa, validada e idempotente las categorías, subforos, grupos y campos de perfil iniciales de la comunidad.

## Reglas en Fase 0
- En Fase 0 **no se puebla contenido real**; únicamente se entrega el esquema de validación (`seed.schema.json`) y una plantilla de ejemplo (`example.seed.json`).
- Toda operación de carga que implemente E3 debe ser **idempotente** (identificar elementos por `slug`/`key` y omitir o actualizar sin duplicar).
- Nunca compartir dumps de bases de datos personales entre integrantes: cada integrante ejecuta el seed sobre su propia instancia local aislada.
