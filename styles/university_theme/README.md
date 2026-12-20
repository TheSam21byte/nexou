# Tema visual `university_theme`

**Responsable:** E2  
**Rutas autorizadas:** `styles/university_theme/`  
**Dependencia pública:** Herencia oficial de `prosilver` (phpBB 3.3.20).

## Estado en Fase 0
Este directorio incluye un **tema hijo mínimo válido** (`style.cfg` con `parent = prosilver`) y los recursos base de **favicon e identidad visual** de NexoU, listo para instalarse en ACP sin errores. No modifica `prosilver` ni el núcleo de phpBB.

## Recursos de favicon e identidad visual
Todos los recursos gráficos viven en una única ubicación (`styles/university_theme/theme/images/`) para evitar duplicación:

| Archivo | Formato / Tamaño | Uso |
| --- | --- | --- |
| `theme/images/favicon.svg` | SVG vectorial (`64×64`, `#14b8a6` / `#ffffff`) | Navegadores modernos (fuente original conservada sin cambios de diseño ni color) |
| `theme/images/favicon.ico` | ICO multi-resolución (`16×16`, `32×32`, `48×48`) | Compatibilidad clásica y fallback `/favicon.ico` |
| `theme/images/favicon-32x32.png` | PNG `32×32` | Pestañas estándar y accesos directos |
| `theme/images/favicon-16x16.png` | PNG `16×16` | Pestañas de baja densidad |
| `theme/images/apple-touch-icon.png` | PNG `180×180` | iOS / iPadOS (Apple Touch Icon) |

### Integración en phpBB
- `template/overall_header.html`: copia fiel de la plantilla oficial de phpBB 3.3.20 conservando **todos** los eventos Twig nativos (`<!-- EVENT ... -->`), añadiendo únicamente las etiquetas `<link rel="icon">`, `<link rel="shortcut icon">`, `<link rel="apple-touch-icon">` y `<meta name="theme-color" content="#14b8a6">` dentro de `<head>`.
- `infrastructure/phpbb/apache-phpbb.conf`: define los alias `/favicon.ico` y `/apple-touch-icon.png` apuntando directamente a `/var/www/html/styles/university_theme/theme/images/` para atender solicitudes raíz del navegador sin duplicar archivos ni alterar `/var/www/html`.

## Cómo desarrollar un tema hijo de `prosilver` sin romper extensiones
1. **Nunca edites `prosilver` directamente:** phpBB hereda automáticamente de `prosilver` cualquier archivo que no exista en `styles/university_theme/`.
2. **Prioriza CSS y tokens visuales:** crea `theme/stylesheet.css` (importando las hojas necesarias de `prosilver` o usando CSS custom properties) en lugar de duplicar plantillas HTML/Twig completas.
3. **Conserva todos los eventos Twig (`<!-- EVENT ... -->`):** si alguna vez necesitas copiar una plantilla específica en `template/`, **debes conservar intactos todos los marcadores `<!-- EVENT ... -->`** para que `university/aiassistant`, `university/community` y `university/wiki` puedan inyectar sus bloques sin acoplarse al tema.
4. **Marca configurable:** evita quemar textos de marca fijos donde phpBB ya expone `{SITENAME}` y `{SITE_DESCRIPTION}`.

## Cómo probar el tema en tu entorno local
1. Realiza cambios dentro de `styles/university_theme/`.
2. Reconstruye `phpbb`: `docker compose up -d --build phpbb`.
3. En phpBB ACP → `Personalizar` → `Instalar estilos` → instala `university_theme` y pruébalo en escritorio y móvil.

## Criterios de aceptación (Fase funcional de E2)
- Tema instalable y activable sin errores en phpBB 3.3.20.
- Conserva intactos los eventos Twig del núcleo.
- Diseño responsivo y accesible en móvil y escritorio.
