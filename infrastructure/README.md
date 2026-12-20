# Infraestructura (`infrastructure/`)

**Responsable:** E1 — Sam21  
**Rutas autorizadas:** `infrastructure/`, `compose.yaml`, `compose.prod.yaml`, `.env.example`

## Contenido
- `phpbb/Dockerfile`: imagen reproducible de phpBB 3.3.20 sobre `php:8.3.19-apache-bookworm` con verificación SHA-256 oficial, extensiones PHP requeridas y copia de `extensions/university/*` y `styles/university_theme/` sin alterar el núcleo.
- `phpbb/apache-phpbb.conf`: VirtualHost Apache, cabeceras básicas, bloqueo de directorios internos, alias `/_healthz` y alias globales `/favicon.ico` y `/apple-touch-icon.png` apuntando a `styles/university_theme/theme/images/` sin duplicar archivos.
- `phpbb/docker-entrypoint.sh`: inicialización de volúmenes vacíos desde semillas, enlace persistente de `config.php`, retiro automático de `/install` una vez instalado y permisos seguros sin `chmod 777`.
- `nginx/nexou.conf.template`: plantilla de proxy inverso HTTPS para el host VPS (sin certificados ni dominio productivo en Fase 0).
- `scripts/`: utilidades PowerShell (`.ps1`) y Bash (`.sh`) para `start`, `verify`, `lock-install`, `backup` y `restore`.

## Notas de producción
Validar configuración antes de cualquier despliegue futuro:
```bash
docker compose -f compose.yaml -f compose.prod.yaml config --quiet
```
No desplegar ni emitir certificados en VPS real en Fase 0.
