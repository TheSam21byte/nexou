# Onboarding del equipo — NexoU

Antes de empezar a desarrollar tu módulo, sigue la [Guía de instalación local](instalacion-local.md) para levantar tu instancia propia y aislada.

## 1. Flujo de trabajo Git
1. Actualiza `develop`: `git checkout develop && git pull origin develop`
2. Crea una rama corta con el prefijo de tu área:
   - E1: `feature/ai-...` o `feature/infra-...`
   - E2: `feature/theme-...`
   - E3: `feature/community-...`
   - E4: `feature/wiki-...`
3. Trabaja **únicamente dentro de tus carpetas autorizadas** (ver [AGENTS.md](../AGENTS.md)).
4. Prueba localmente y abre un Pull Request hacia `develop` completando la plantilla de PR.

## 2. Reglas de aislamiento de datos
- Cada integrante tiene su propia base de datos MariaDB y volúmenes Docker locales.
- **Nunca** compartas dumps personales ni uses la BD de otro integrante.
- Si agregas estructura de datos:
  - E3 documenta y valida cambios en `community/seed/` (formato idempotente).
  - E4 crea migraciones oficiales reversibles en `extensions/university/wiki/migrations/`.

## 3. Guía rápida por integrante
- **E1 (Sam21):** revisa [ai/README.md](../ai/README.md), [extensions/university/aiassistant/README.md](../extensions/university/aiassistant/README.md) y [infrastructure/README.md](../infrastructure/README.md).
- **E2 (UI/UX):** revisa [styles/university_theme/README.md](../styles/university_theme/README.md).
- **E3 (Comunidad y ACL):** revisa [extensions/university/community/README.md](../extensions/university/community/README.md), [community/seed/README.md](../community/seed/README.md) y [community/policies/README.md](../community/policies/README.md).
- **E4 (Wiki):** revisa [extensions/university/wiki/README.md](../extensions/university/wiki/README.md).

## 4. Gobernanza en GitHub (para E1 al configurar el repositorio remoto)
1. Completar los usuarios reales de GitHub en `.github/CODEOWNERS` y descomentar las líneas correspondientes.
2. Proteger las ramas `main` y `develop` en GitHub (*Branch protection rules* / *Rulesets*):
   - Prohibir push directo, force push y eliminación de rama.
   - Exigir Pull Request con al menos 1 revisión aprobada y los checks del workflow CI (`ci.yml`) en verde.
   - Exigir revisión de `CODEOWNERS` si el plan de GitHub del repositorio lo soporta.
   - Recordar que `CODEOWNERS` **no impide** que un colaborador con permiso de escritura modifique otros archivos en su rama; la protección efectiva requiere revisión de PR y checks obligatorios de CI.
