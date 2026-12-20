# Guía de instalación local — NexoU (Paso a paso para todos los integrantes)

Esta guía permite a **E1, E2, E3 y E4** levantar una copia local completa, aislada y funcional del proyecto **sin necesitar claves de Gemini ni instalar Ollama**.

---

## 1. Requisitos previos
- **Git** (para clonar el repositorio y trabajar en ramas).
- **Docker Desktop** (Windows/macOS) o **Docker Engine + Docker Compose v2** (Linux).
  - Verifica que Docker esté corriendo:
    ```bash
    docker --version
    docker compose version
    docker info --format "{{.ServerVersion}}"
    ```
- **Puerto disponible:** `8080` en `localhost` (puedes cambiarlo en `.env` con `HTTP_PORT`).

---

## 2. Clonar y configurar el entorno local

### Paso 1 — Clonar el repositorio (una sola vez)
```bash
git clone <URL_DEL_REPOSITORIO>
cd nexou
```

### Paso 2 — Crear tu archivo `.env` local
- **Windows (PowerShell):**
  ```powershell
  Copy-Item .env.example .env
  ```
- **Linux / macOS / WSL (Bash):**
  ```bash
  cp .env.example .env
  ```

### Paso 3 — Configurar secretos locales en `.env`
Abre `.env` y reemplaza los valores `CHANGE_ME_*` por valores locales seguros.

Para generar secretos aleatorios rápidamente:
- **PowerShell:**
  ```powershell
  -join ((48..57)+(65..90)+(97..122) | Get-Random -Count 32 | ForEach-Object {[char]$_})
  ```
- **Linux / macOS / WSL:**
  ```bash
  openssl rand -hex 24
  ```

Variables clave que debes revisar en `.env`:
- `COMPOSE_PROJECT_NAME`: déjalo único si ejecutas más de un entorno (ej. `nexou_e2`, `nexou_e3`, `nexou_e4`).
- `HTTP_PORT`: por defecto `8080` (cámbialo si ese puerto está ocupado en tu PC).
- `DB_PASSWORD` y `DB_ROOT_PASSWORD`: contraseñas locales de tu MariaDB.
- `AI_INTERNAL_TOKEN`: token interno mínimo de 32 caracteres para autenticar `phpbb -> ai`.
- `AI_PROVIDER`: **déjalo en `mock`** (no necesitas `GEMINI_API_KEY` ni Ollama).

> **Importante:** Nunca subas `.env` a Git (ya está excluido en `.gitignore`).

---

## 3. Construir e iniciar los contenedores

### Opción rápida con script incluido
- **PowerShell:**
  ```powershell
  .\infrastructure\scripts\start.ps1
  ```
- **Bash:**
  ```bash
  bash infrastructure/scripts/start.sh
  ```

### Opción manual con Docker Compose
```bash
docker compose config --quiet
docker compose up -d --build
docker compose ps
```

Espera ~20-30 segundos hasta que los tres servicios (`db`, `ai`, `phpbb`) muestren estado **`healthy`**.

---

## 4. Completar la instalación inicial de phpBB (solo la primera vez)

La primera vez que arrancas con volúmenes vacíos, phpBB habilita automáticamente su instalador oficial:

1. Abre en tu navegador: **`http://localhost:8080/install/`** (ajusta el puerto si cambiaste `HTTP_PORT`).
2. Haz clic en la pestaña **Install** → botón **Install**.
3. **Administrator configuration:** define tu usuario administrador local (ej. `admin`), contraseña y correo local (ej. `admin@nexou.local`).
4. **Database configuration:** completa exactamente estos valores:
   - **Database type:** `MySQL with MySQLi Extension`
   - **Database server hostname or DSN:** **`db`** *(muy importante: usar `db`, NO `localhost`)*
   - **Database server port:** *(dejar vacío)*
   - **Database username:** el valor de `DB_USER` en tu `.env` (por defecto `nexou_user`)
   - **Database password:** el valor de `DB_PASSWORD` en tu `.env`
   - **Database name:** el valor de `DB_NAME` en tu `.env` (por defecto `nexou_phpbb`)
   - **Prefix for tables in database:** `phpbb_`
5. **Server configuration:** deja los valores por defecto (el puerto detectado es `80` dentro del contenedor o tu `HTTP_PORT` según corresponda) y continúa.
6. **Board configuration:** puedes cambiar el idioma, el nombre del sitio (`NexoU`) y la descripción.
7. Haz clic en **Submit** y espera a que aparezca el mensaje de instalación completada.

---

## 5. Cerrar el instalador (`/install`) — Paso obligatorio de seguridad

Por documentación oficial de phpBB, el directorio `/install` no debe quedar accesible tras instalar:

- **PowerShell:**
  ```powershell
  .\infrastructure\scripts\lock-install.ps1
  ```
- **Bash:**
  ```bash
  bash infrastructure/scripts/lock-install.sh
  ```

Esto reinicia el contenedor `phpbb`; al detectar `PHPBB_INSTALLED` en `config.php`, el entrypoint retira `/install` automáticamente y el script confirma que `http://localhost:8080/install/` devuelve `404`.

---

## 6. Verificar que todo funciona correctamente

Ejecuta el script de verificación:
- **PowerShell:**
  ```powershell
  .\infrastructure\scripts\verify.ps1
  ```
- **Bash:**
  ```bash
  bash infrastructure/scripts/verify.sh
  ```

También puedes comprobar manualmente:
1. Foro principal: `http://localhost:8080/`
2. Panel de administración (ACP): inicia sesión con tu cuenta admin y entra a **ACP → Personalizar → Administrar extensiones**.
3. Activa `University AI Assistant (Base)` y abre `http://localhost:8080/app.php/aiassistant/status` para confirmar conectividad `phpBB → FastAPI (mock)`.

---

## 7. Comandos diarios recomendados

| Acción | Comando |
| --- | --- |
| Ver estado de contenedores | `docker compose ps` |
| Ver logs en tiempo real | `docker compose logs -f phpbb ai` |
| Aplicar cambios en tu extensión o tema | `docker compose up -d --build phpbb` |
| Detener servicios (conservando tus datos) | `docker compose stop` o `docker compose down` |
| Crear respaldo local antes de pruebas grandes | `.\infrastructure\scripts\backup.ps1` (o `bash infrastructure/scripts/backup.sh`) |
| Ejecutar pruebas unitarias de FastAPI | `docker run --rm -v "${PWD}/ai:/app" -w /app python:3.12.10-slim-bookworm sh -c "pip install -q -r requirements-dev.txt && ruff check app tests && pytest -v"` |

> **ADVERTENCIA:** No ejecutes `docker compose down -v` salvo que quieras **borrar completamente** tu base de datos local, `config.php`, adjuntos y avatares para empezar desde cero.

---

## 8. Solución de problemas frecuentes

- **`open //./pipe/dockerDesktopLinuxEngine`:** Docker Desktop no está abierto. Inícialo y espera a que el ícono indique *Engine running*.
- **Error de puerto `8080` en uso:** cambia `HTTP_PORT=8081` (u otro puerto libre) en `.env` y ejecuta `docker compose up -d`.
- **Error de conexión a BD en el instalador (`Connection refused`):** asegúrate de escribir `db` en *Database server hostname*, nunca `localhost` ni `127.0.0.1`.
- **Cambios en una extensión o tema no se reflejan:** reconstruye la imagen (`docker compose up -d --build phpbb`) y purga la caché de phpBB desde ACP o con:
  ```bash
  docker compose exec phpbb php bin/phpbbcli.php cache:purge
  ```
- **Necesitas reiniciar desde cero un entorno roto de pruebas:**
  ```bash
  docker compose down -v
  docker compose up -d --build
  ```
  *(Solo hazlo en tu entorno local descartable, nunca en datos que quieras conservar).*
