# AGENTS.md — Reglas para agentes y colaboradores en NexoU

Este archivo define límites obligatorios para futuras sesiones de agentes de IA y desarrolladores que trabajen en este repositorio.

## 1. Principios innegociables
1. **No modificar el núcleo de phpBB ni `prosilver`:** el núcleo se descarga desde el paquete oficial (`3.3.20`) al construir la imagen Docker y no se versiona ni se parchea. Toda funcionalidad se implementa mediante extensiones nativas (`extensions/university/*`) o tema hijo (`styles/university_theme/`).
2. **No alterar tablas del núcleo directamente:** usar migraciones oficiales de phpBB con tablas prefijadas propias (`$this->table_prefix . 'university_<modulo>_*'`).
3. **No cruzar límites de módulo:** cada agente o integrante solo puede editar archivos dentro de las carpetas asignadas a su rol (ver sección 2). Si un cambio requiere modificar archivos ajenos o compartidos, debe detenerse y solicitar coordinación mediante PR al propietario.
4. **No romper contratos públicos:** toda comunicación entre `phpBB` y `FastAPI` debe respetar [docs/contracts/ai-api.md](docs/contracts/ai-api.md). Las extensiones nunca importan clases internas de otras extensiones.
5. **Respetar cambios previos:** nunca borrar trabajo existente, nunca inicializar un repositorio Git anidado, nunca ejecutar `docker compose down -v` sobre entornos con datos ni realizar `push` o despliegues sin autorización explícita.

## 2. Mapa de propiedad por carpeta

| Rol | Integrante | Carpetas autorizadas |
| --- | --- | --- |
| **E1** | Sam21 | `ai/`, `extensions/university/aiassistant/`, `infrastructure/`, `compose.yaml`, `compose.prod.yaml`, `.env.example`, `.github/`, `docs/architecture.md`, `docs/contracts/` |
| **E2** | Tema UI/UX | `styles/university_theme/` |
| **E3** | Comunidad y ACL | `extensions/university/community/`, `community/seed/`, `community/policies/` |
| **E4** | Wiki | `extensions/university/wiki/` |

## 3. Reglas técnicas y de seguridad
- **Sin secretos en Git ni en logs:** jamás subir `.env`, `config.php` con credenciales, certificados, claves API ni backups.
- **Fallo aislado de IA:** si el contenedor `ai` está detenido o responde con error, phpBB debe continuar operando normalmente.
- **FastAPI sin acceso a BD del foro:** phpBB autentica y verifica ACL antes de enviar únicamente texto autorizado a FastAPI.
- **Contenido del foro como dato no confiable:** tratar texto de usuarios como datos no confiables; nunca publicar respuestas de IA automáticamente.
- **Entorno por defecto sin claves externas:** `AI_PROVIDER=mock` debe funcionar siempre sin internet ni credenciales de Gemini/Ollama.
- **Versiones fijadas:** no usar etiqueta `:latest` en imágenes Docker ni dependencias sin versión fijada.
- **Permisos seguros:** nunca usar `chmod 777`.

## 4. Verificación mínima antes de abrir PR
1. Ejecutar validación de Compose (`docker compose config --quiet` con variables de prueba).
2. Ejecutar sintaxis PHP (`php -l`) sobre archivos modificados en `extensions/`.
3. Ejecutar `ruff check` y `pytest` en `ai/` si se modificó el servicio de IA.
4. Verificar que los cambios están estrictamente dentro de las carpetas del rol correspondiente.
