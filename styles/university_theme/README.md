# Tema visual `university_theme`

**Responsable:** E2  
**Rutas autorizadas:** `styles/university_theme/`  
**Dependencia pública:** Herencia oficial de `prosilver` (phpBB 3.3.20).

## Estado actual
Fases 0 a 8 completadas: tema hijo de prosilver con identidad NexoU, verificado con pruebas reales como invitado y con sesión (ver «Verificación final y calidad (Fase 8)»). Idioma actual: inglés; el español queda como mejora futura.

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

## Base CSS (corrección E2)
**Problema:** con `university_theme` activo la interfaz salía sin estilos. phpBB hereda las *plantillas* del padre, pero no los archivos de `theme/`: `{T_STYLESHEET_LINK}`, `{T_STYLESHEET_LANG_LINK}` y `{T_THEME_PATH}/*.css` apuntan siempre al estilo activo, y `theme/stylesheet.css`, `theme/en/stylesheet.css` y `theme/tweaks.css` devolvían 404 (también los iconos de `icons.css`).

**Solución:** archivos mínimos que hacen `@import` del homónimo de prosilver. Las `url()` internas se resuelven respecto al archivo importado, así que las imágenes de prosilver siguen funcionando.

| Archivo | Importa |
| --- | --- |
| `theme/stylesheet.css` | `prosilver/theme/stylesheet.css`. Los estilos propios de NexoU van **debajo** del import |
| `theme/en/stylesheet.css` | `prosilver/theme/en/stylesheet.css` (si se instala otro idioma, crear `theme/<iso>/stylesheet.css` igual) |
| `theme/bidi.css`, `theme/plupload.css`, `theme/tweaks.css` | Sus homónimos (cargas condicionales: RTL, adjuntos, IE ≤ 9) |
| `theme/print.css` | `prosilver/theme/print.css` (vista de impresión de temas y MP) |
| `theme/images/no_avatar.gif` | Copia del archivo de prosilver: las plantillas lo piden en `{T_THEME_PATH}/images/` y una imagen no se puede importar |

`template/overall_header.html` no se modificó (11 eventos Twig, favicons y `theme-color` intactos).

**Pruebas realizadas** (`/index.php?style=2`, tras `docker compose up -d --build phpbb`):
- Todas las hojas del `<head>` y las condicionales responden 200 con `Content-Type: text/css`.
- Los 12 `@import` de prosilver responden 200, igual que las 55 imágenes referenciadas en su CSS.
- Font Awesome responde 200 y los 5 favicons responden 200.
- Los datos persisten (volúmenes `db_data`, `phpbb_config` y demás) y `/install` responde 404.

## Identidad visual (Fase 2)
En la Fase 2 se aplicó solo con CSS sobre prosilver (la Fase 3 añade plantillas; ver más abajo) y todos los eventos Twig siguen intactos. Todo está en `theme/stylesheet.css`, debajo del `@import`, ordenado por secciones numeradas: tipografías, tokens, base, jerarquía, enlaces, estructura, superficies, botones, formularios, tablas, capas flotantes, UCP/MCP y móvil.

### Dirección
Estilo editorial universitario: fondo marfil, superficies blancas y **dos masas oscuras** de carbón que estructuran la página: la cabecera y la fila de títulos de cada lista de foros o temas. El terracota se reserva para tres usos: la marca, la acción principal de cada formulario y los avisos. No hay degradados, transparencias ni sombras decorativas. Solo flotan con sombra los menús desplegables y las alertas.

### Paleta y tokens (`--nx-*` en `:root`)
| Token | Valor | Uso | Contraste medido |
| --- | --- | --- | --- |
| `--nx-carbon` | `#242321` | Texto, títulos, cabecera, títulos de listas | 14,42:1 sobre marfil |
| `--nx-terracota` | `#EF7959` | Botón principal, marca, insignias. **Siempre con texto carbón** | carbón/terracota 5,64:1 |
| `--nx-arena` | `#E7DDCC` | Pestañas del UCP, paginación en *hover* | carbón/arena 11,67:1 |
| `--nx-marfil` | `#F7F5F1` | Fondo general, citas | — |
| `--nx-blanco` | `#FFFFFF` | Paneles, filas, mensajes, campos | — |
| `--nx-terracota-oscuro` | `#A63F2A` | Enlaces, foco del teclado, errores | 6,24:1 blanco · 5,73:1 marfil · 4,64:1 arena |
| `--nx-texto-secundario` | `#5E5950` | Metadatos, etiquetas, fechas | 6,95:1 blanco · 5,17:1 arena |
| `--nx-texto-sobre-oscuro` | `#B9B1A4` | Descripción del sitio sobre carbón | 7,39:1 |
| `--nx-borde-fuerte` | `#8A8274` | Borde de campos y botones (WCAG 1.4.11) | 3,8:1 blanco |
| `--nx-borde`, `--nx-borde-suave` | `#DDD3C2`, `#EEE8DD` | Divisores decorativos | — |

**Regla:** el terracota claro (`#EF7959`) nunca se usa como color de texto sobre fondos claros (2,78:1, no cumple AA). Para texto o enlaces se usa `--nx-terracota-oscuro`.

Además hay escalas de espaciado (`--nx-esp-1…6`, múltiplos de 4px), radios (`--nx-radio-sm` 4px, `md` 6px, `lg` 10px), una sombra (`--nx-sombra-flotante`) y una transición (`--nx-transicion`, 120ms, desactivada con `prefers-reduced-motion`).

### Tipografía
- **Manrope** (600–800) para títulos, nombres de foros y de temas, y el nombre del sitio.
- **Source Sans 3** (400–700, con cursiva) para texto, navegación y formularios.
- Ambas están **auto-alojadas** en `theme/fonts/` en formato WOFF2 variable, con los subconjuntos latin y latin-ext (unos 216 KB en total). Las licencias OFL 1.1 están en `fonts/OFL-*.txt`. `local()` va primero en cada declaración y, como alternativa, se usan Segoe UI y `system-ui`. No se usa ningún servicio externo.
- El `body` pasa de 10px a 12px: prosilver dimensiona todo en `em` y Source Sans 3 es más estrecha que Verdana. El texto de los mensajes queda en unos 16px (17px en móvil), con interlineado de 1,55.

### Componentes
| Componente | Clase de phpBB | Tratamiento |
| --- | --- | --- |
| Acción principal | `input.button1`, `a.button1` | Fondo terracota, texto carbón 700; en *hover*, borde carbón |
| Acción secundaria | `input.button2`, `.button` | Blanco con borde fuerte; en *hover*, fondo `--nx-fila-hover` y borde carbón |
| Enlaces | `a`, `.postlink` | Terracota oscuro con subrayado separado; en *hover*, carbón |
| Campos | `.inputbox`, `select`, `textarea` | Borde 3,8:1 y anillo de foco terracota oscuro |
| Listas | `.forabg`, `.forumbg`, `li.row` | Título carbón y filas blancas con divisor suave; en *hover*, fila arena clara |
| Tarjetas | `.panel`, `.post` | Blanco, borde de 1px y radio de 10px, sin sombra |
| Tablas | `table.table1` | Cabecera sobre carbón y filas con divisor y *hover* |
| Paginación | `.pagination` | Página activa en carbón y *hover* en arena |
| Foco del teclado | `:focus-visible` | Contorno de 2px terracota oscuro (terracota sobre carbón) |
| Superficies del navegador | `::selection`, `accent-color`, `caret-color`, `scrollbar-color` | Tomadas de la paleta |

### Marca
`theme/images/nexou-mark.svg` sustituye al logo de phpBB en la cabecera. Tiene la misma forma de "N" que `favicon.svg`, pero en terracota y carbón. También se muestra en móvil, donde prosilver ocultaba el logo. **Los favicons no se han tocado.** Siguen en turquesa `#14b8a6`, un color fuera de la paleta, igual que `<meta name="theme-color">` en `overall_header.html`. Hay que coordinar con el equipo si se alinean con la paleta.

### Pendiente (fuera de alcance de esta fase)
- Los iconos GIF de foros y temas de prosilver (`forum_read.gif` y similares) siguen en azul. Recolorearlos implica crear imágenes propias en `theme/images/`.
- Rediseño estructural de la página principal.
- El nombre del sitio (`yourdomain.com`) y su descripción se configuran en el ACP (`{SITENAME}`), no en el tema.

## Cabecera, navegación y pie (Fase 3)
Se rediseñaron con el marcado nativo de phpBB. Se conservan todas las condiciones de permisos, variables, formularios, ids y clases que usa el JavaScript de prosilver (`forum_fn.js`, `core.js`). **Los 28 eventos Twig** de `overall_header.html` y `navbar_header.html` de prosilver siguen presentes: ninguno falta ni se duplica (comprobado con un script de comparación).

### Distribución
```
Escritorio
┌ carbón · 64px ───────────────────────────────────────────────────────┐
│ [N] Nombre del sitio      [ Buscar…                     🔍 ⚙ ]  🔔 ✉ [◐ usuario ▾] │
│     Descripción (≥1100px)                         invitado: Login [Register] │
└──────────────────────────────────────────────────────────────────────┘
┌ blanco ──────────────────────────────────────────────────────────────┐
│ ☰ Quick links ▾  Unread  New posts  Active topics  Unanswered  FAQ   ·  ACP MCP │
└──────────────────────────────────────────────────────────────────────┘
  ⌂ Board index › Categoría › Foro                        (migas sobre marfil)
  …
┌ arena ───────────────────────────────────────────────────────────────┐
│ ⌂ Board index                      Contact · Team · Members · Cookies · UTC │
│ Powered by phpBB® …   Privacy | Terms   ACP                          │
└──────────────────────────────────────────────────────────────────────┘

Móvil (≤700px)
┌ carbón ──────────────────────────┐
│ [N] Nombre…        🔔 ✉ [◐ ▾]    │   invitado: Login [Register]
│ [ Buscar…                 🔍 ⚙ ] │
└──────────────────────────────────┘
 ☰ ▾  FAQ …   ← lo que no cabe pasa al menú ☰ (mecanismo nativo de forum_fn.js)
```

### Archivos
| Archivo | Cambio |
| --- | --- |
| `template/overall_header.html` | Único cambio: `<!-- INCLUDE nexou_header_user.html -->` dentro de `.headerbar`, tras `overall_header_searchbox_after` |
| `template/nexou_header_user.html` | **Nuevo.** Bloque de usuario trasladado desde `navbar_header.html` de prosilver, con las mismas condiciones (`S_REGISTERED_USER`, `S_NOTIFICATIONS_DISPLAY`, `S_DISPLAY_PM`, `S_REGISTER_ENABLED`…), los mismos enlaces y sus 7 eventos `navbar_header_*` |
| `template/navbar_header.html` | **Sobrescrito.** Los atajos de búsqueda (sin leer, nuevos, activos, sin respuesta) salen de "Quick links" a la barra, con las mismas condiciones. MCP y ACP van al final de la barra (`U_MCP`, `U_ACP`: solo con permiso). Migas de pan intactas |
| `template/nexou-dropdowns.js` | **Nuevo** (cargado con `INCLUDEJS`). Escape cierra el menú abierto y devuelve el foco a su disparador; usa la API nativa `phpbb.toggleDropdown` |
| `theme/stylesheet.css` | Sección 6 reescrita (6.1 cabecera, 6.2 navegación, 6.3 pie, 6.4 escritorio ancho, 6.5 móvil), más el contorno de foco de `input.button1/2/3`, que prosilver elimina |

`overall_footer.html` y `navbar_footer.html` **no se sobrescriben**, porque el primero carga los scripts. El pie se rediseñó solo con CSS y conserva todos sus enlaces, el crédito de phpBB, Privacidad, Términos y el enlace al ACP.

### Decisiones
- **Invitado y usuario:** el invitado ve `Login` y `Register` (botón terracota). El usuario ve notificaciones, MP con insignia y su menú de perfil. Las etiquetas de notificaciones y MP están ocultas visualmente, pero se mantienen para lectores de pantalla y como `title`.
- **Menús a la derecha:** usan `dropdown-{S_CONTENT_FLOW_BEGIN}` para abrirse hacia dentro de la pantalla (en RTL se invierte solo).
- **Sin enlaces a Wiki ni IA:** no existen rutas para usuarios (`university/wiki` y `university/community` no tienen rutas; la IA solo expone `/aiassistant/status`, que es diagnóstico). Cuando las extensiones inyecten enlaces por `overall_header_navigation_prepend/append` o `navbar_header_quick_links_*`, aparecerán en la barra o en "Quick links" sin tocar el tema.
- **Buscador:** mismo formulario (`#search`, `keywords`, `S_SEARCH_HIDDEN_FIELDS`). En móvil se muestra a ancho completo y se oculta el atajo de lupa de las migas.
- **Foco:** sobre carbón se usa terracota (5,64:1); sobre claro, terracota oscuro.

### Pruebas (invitado, Edge sin interfaz vía DevTools Protocol, 21/21)
Escritorio 1366px: cabecera de 64px, buscador de 482px, sin desbordamiento, Login y Register visibles, sin notificaciones, MP, perfil, ACP ni MCP. Recorrido con Tab: marca → saltar al contenido → buscador → botones → Login → Register → Quick links → atajos → FAQ → migas, todos con contorno visible. Enter abre "Quick links", Escape lo cierra y devuelve el foco, y un clic fuera también lo cierra. El buscador envía a `search.php?keywords=…`. Móvil 390px: sin desbordamiento, buscador de 366px, marca visible, barra en una línea y menú ☰ con los atajos colapsados.

### Pendiente
- **Vista con sesión iniciada** (notificaciones, MP, menú de perfil, MCP, ACP): la revisará el equipo. No se pudo probar sin una cuenta.
- **Textos en inglés:** solo está instalado el idioma `en`. Las etiquetas salen de las variables de idioma de phpBB.
- **Prosilver se reorganiza a 1220px y 700px** (`max-device-width`). Las capturas sin interfaz pueden no reflejar el centrado de escritorio real.

## Página principal (Fase 4)
Rediseño de `index.php` con datos reales de phpBB: no se inventaron textos, cifras, categorías ni enlaces.

### Distribución
```
Escritorio (> 960px)                                   Tablet y móvil (≤ 960px): una columna
┌ arena ─────────────────────────────────────────┐     ┌ bienvenida ─────────┐
│ Welcome to {SITENAME} forums        [Forums ↓] │     │ título · [Forums ↓] │
│ {SITE_DESCRIPTION}                              │     └─────────────────────┘
└─────────────────────────────────────────────────┘      hora / marcar leídos
 hora · marcar leídos                                  ┌ categorías y foros ─┐
┌ 70 % ─────────────────────────┐ ┌ 30 % ──────────┐   └─────────────────────┘
│ ▌Categoría  Topics Posts Last │ │ Login · Register│   ┌ lateral ────────────┐
│ ◯ Foro         1     1   Tema │ │ ─────────────── │   │ acceso / conectados │
│   descripción             por │ │ Who is online   │   │ cumpleaños / estad. │
└───────────────────────────────┘ │ Birthdays       │   └─────────────────────┘
                                  │ Statistics      │
                                  └─────────────────┘
```

### Archivos
| Archivo | Cambio |
| --- | --- |
| `template/index_body.html` | **Sobrescrito.** Bienvenida (`WELCOME_SUBJECT` con `SITENAME`, `SITE_DESCRIPTION`, `L_FORUMS`) y contenedores 70/30. Los bloques originales conservan su orden, condiciones, variables y sus **12 eventos** (mismo orden que prosilver). El acceso de invitados, los conectados, los cumpleaños y las estadísticas pasan a la columna lateral. Las estadísticas se muestran una por línea, en el mismo `<p>`, para no romper los eventos `index_body_block_stats_*` |
| `forumlist_body.html` | **No se sobrescribe** (17 eventos; también lo usa `viewforum`). Categorías y filas se rediseñan solo con CSS |
| `theme/layout-index.css` | **Nuevo**, importado desde `stylesheet.css`. Todas sus reglas empiezan por `.section-index`, la clase que phpBB pone en el `<body>` de la portada: solo afectan a la portada y ganan en especificidad aunque el `@import` se cargue antes |
| `theme/images/forum-{read,unread,read-locked,unread-locked,link}.svg` | **Nuevos.** Iconos de estado en la paleta; sustituyen en la portada los GIF azules de prosilver |
| `theme/stylesheet.css` | `@import` de `layout-index.css` y dos correcciones de la cabecera (ver abajo) |

### Decisiones
- **Bienvenida compacta** sobre arena: titular en Manrope 800 y descripción del sitio. La acción "Forums" salta a la lista (`#nx-forums`, que recibe el foco). En la portada la descripción ya no se repite en la cabecera.
- **Filas de foros:** icono de 40px, título en Manrope 700, descripción en texto secundario, contadores en Manrope con cifras tabulares y la última publicación con el asunto en negrita.
- **Estado de lectura:** "sin leer" usa un icono terracota con punto sólido y un título más pesado (800). "Leído" usa arena. El estado no depende solo del color. Se mantiene el enlace nativo `row-item-link` sobre el icono.
- **Cabecera de categoría:** nombre en Manrope sin mayúsculas forzadas. Las etiquetas de columna van a 12px, el mínimo legible.
- **Barra lateral:** un único panel blanco con secciones separadas por divisores, no una pila de tarjetas.
- **Corrección 1, nombre de usuario sobre carbón:** `CURRENT_USERNAME_SIMPLE` trae el color del rol en línea (por ejemplo `#AA0000`, ilegible sobre carbón). El texto se pinta en marfil con `-webkit-text-fill-color` y el color del rol se conserva en un punto de 8px (`currentColor`) con un anillo marfil.
- **Corrección 2, flechas duplicadas:** prosilver añade una flecha `::after` a cada `<span>` de `.header-avatar` (hasta 3 flechas). Se suprimen y queda solo el icono `fa-caret-down`.

### Pruebas (invitado; Edge sin interfaz vía DevTools Protocol, 29/29)
- **Sin desbordamiento horizontal** a 1366, 820 y 390px.
- **Columnas:** 2 en escritorio, con proporción medida de 70/30; 1 en tablet y móvil, con la barra lateral después del contenido.
- **Enlaces:** los 9 enlaces de la portada responden 200.
- **Bienvenida:** "Forums" lleva a la lista; es alcanzable con Tab y muestra contorno de foco.
- **Iconos e indicadores:** los 5 SVG se sirven como `image/svg+xml`. Las filas leídas usan el icono propio, y siguen presentes los contadores, la última publicación (asunto, autor y fecha) y los datos de conectados y estadísticas.
- **Simulaciones en el DOM** (no se pueden generar como invitado):
  - Fila "sin leer": icono terracota y título 800.
  - Usuario con color de rol en la cabecera: una sola flecha, texto marfil y punto con el color del rol (`rgb(170, 0, 0)`).
- **Eventos Twig:** los 12 de `index_body.html` y los 28 de cabecera y navegación coinciden con los de prosilver.
- **Revisión de Impeccable** (`detect` sobre la portada renderizada): se corrigieron 3 etiquetas de 10,8px. Queda `cream-palette` sobre `#F7F5F1`, que es intencionado porque el Marfil es el fondo general obligatorio de la paleta.

### Pendiente
- **Estados con sesión iniciada** (sin leer reales, "Mark forums read", última visita, cumpleaños, leyenda de grupos): los revisará el equipo. Aquí se probaron con simulación o no aparecen como invitado.
- **Una sola categoría:** con datos reales hay solo una categoría y un foro, así que el diseño con varias categorías, subforos y moderadores no se ha visto renderizado.
- ~~El rediseño de foros es solo de la portada~~: resuelto en la Fase 5 (iconos SVG también en subforos y listas de temas).

## Foros, temas, mensajes y editor (Fase 5)
Rediseño de `viewforum.php`, `viewtopic.php` y `posting.php` **casi solo con CSS**, heredando las plantillas de prosilver. No se añadieron datos ni funcionalidades.

### Archivos
| Archivo | Cambio |
| --- | --- |
| `template/viewforum_body.html` | **Sobrescrito con diff mínimo:** se aplica la nota del propio prosilver (*"remove the style=display:none when you want to have the forum description"*) y se añaden las clases `nx-forum-meta` / `nx-forum-desc`. La descripción estaba oculta con `style="display:none !important"` en línea, que el CSS no puede anular. Conserva sus **25 eventos** en el mismo orden |
| `viewtopic_body.html`, `posting_*.html`, `forumlist_body.html` | **No se sobrescriben** (heredados de prosilver) |
| `theme/layout-forum.css` | **Nuevo.** Página de foro (`.section-viewforum`) e iconografía de estado de todas las listas de temas (`ul.topiclist`) |
| `theme/layout-topic.css` | **Nuevo.** Vista de tema (`.section-viewtopic`) y contenido de mensajes (`.postbody .content`, global: también vista previa, revisión del tema, MP y MCP) |
| `theme/layout-posting.css` | **Nuevo.** Editor (`.section-posting`) |
| `theme/images/topic-{topic,hot,sticky,announce}-{read,unread}.svg`, `topic-moved.svg`, `badge-locked.svg`, `badge-mine.svg` | **Nuevos.** 11 iconos que cubren las 37 clases de estado de prosilver |
| `theme/stylesheet.css` | `@import` de los tres archivos y anillo de foco para `.button` (ver Accesibilidad) |
| `template/nexou-dropdowns.js` | Los disparadores `<span class="dropdown-trigger">` (filtros, moderación rápida) pasan a ser accesibles con teclado |

### Listado de temas
- **Cabecera del foro:** nombre en Manrope 800, descripción visible (máximo 70ch) y moderadores.
- **Acción principal:** "New Topic" en terracota (`a.button[href*="mode=post"]`). Si el foro está bloqueado (icono `fa-lock`) conserva el estilo neutro.
- **Iconografía:** el tipo se distingue por el glifo (tema, popular, fijado, anuncio y movido) y el estado por el color (terracota sin leer, arena leído). Encima van dos insignias: un **candado** (`*_locked`) y un **punto** si has participado (`*_mine`). Los temas sin leer llevan el título en 800; los bloqueados, el título atenuado. Los fijados y anuncios tienen un tinte marfil, y los reportados, terracota tenue.
- **Columnas:** respuestas y visitas en Manrope con cifras tabulares, y la última publicación con la fecha.
- **Paginación y filtros:** paginación de 28px. Los filtros nativos ("Ordenar" con `st/sk/sd`) van en una fila flexible. La barra de acciones pasa de 11 a 12px.
- **Subforos:** usan los iconos de foro de la Fase 4.

### Vista de tema
- **Título:** Manrope 800 con `text-wrap: balance`. "Post Reply" es la acción principal en terracota, salvo si el tema está bloqueado.
- **Autor:** en escritorio LTR va en una **columna izquierda de 168px** (avatar redondo de 64px, nombre en Manrope, rango en versalitas y datos atenuados). En móvil se mantiene la franja superior de prosilver. En RTL se conserva la disposición de prosilver.
- **Lectura:** el contenido mide como máximo 34em (unos 70–75 caracteres), con interlineado de 1,65 y `overflow-wrap: anywhere`. Los mensajes sin leer llevan un borde terracota completo, no una barra lateral.
- **Botones del mensaje** (citar, editar, borrar, reportar, avisar, info): transparentes hasta el *hover* o el foco. Se muestran según los permisos nativos.
- **Contenido:** citas con autor en Manrope; bloques de código con cabecera en versalitas y monoespaciada del sistema; enlaces subrayados con desplazamiento; imágenes con `max-width: 100%`; adjuntos en una caja marfil; encuestas con barras terracota; firma y avisos de edición atenuados.

### Editor
- **Asunto:** campo de 40px en Manrope. Respeta el `.autowidth` de prosilver y se limita con `max-width: 100%`.
- **Barra BBCode:** forma **un solo control** con el área de texto (mismo ancho y sin separación). Los botones miden 32px en escritorio y 40px en móvil. Los BBCodes personalizados (`button-secondary`) se ven como texto.
- **Envío:** "Submit" (`.default-submit-action`) es la acción principal. "Preview" (que prosilver marca también como `button1`) y "Save draft" son secundarios. En móvil, los botones ocupan el ancho.
- **Pestañas** de opciones, adjuntos y encuesta, la vista previa y la revisión del tema, con el mismo lenguaje visual.
- **Corrección de desbordamiento:** los `fieldset` tienen `min-width: min-content` por defecto. El asunto (`size="45"`) y el área de texto (`cols="76"`) fijaban un mínimo de unos 495px y **desbordaban a 390px**. Se corrige con `min-width: 0`. En móvil los emoticonos pasan debajo del área de texto (`order`, sin tocar el DOM).

### Accesibilidad
- **Foco de los botones:** prosilver tiene `.button:focus, .button:hover { outline: none }`, que dejaba **sin foco visible a todos los `.button`** del foro. Se restaura con `.button:focus-visible`.
- **Disparadores `<span>`:** los filtros "Ordenar" y las herramientas no podían recibir el foco. Ahora tienen `tabindex="0"` y `role="button"`, se abren con Enter o Espacio y se cierran con Escape.
- **Área de texto:** el anillo de foco tardaba 0,5s (`transition: all .5s` de prosilver); ahora tarda 120ms.
- **Orden de tabulación:** se mantiene el de prosilver (`tabindex` positivos: asunto → mensaje → envío → barra BBCode).

### Pruebas
**Real, como invitado:** foro (`f=2`) y tema (`t=1`).

**Con fixtures**, porque como invitado no se puede publicar y los datos reales no tienen fijados, anuncios, bloqueados, citas, código ni adjuntos:
- El editor completo.
- Un tema con cita, código, enlace, adjunto, firma, aviso de edición, botones de moderación y un mensaje sin leer.
- Una lista con los 11 estados de tema.

Los fixtures reproducen el marcado de prosilver, cargan el CSS real por un proxy de mismo origen y viven fuera del repositorio. Su texto es de relleno.

**Resultado: 43/43 comprobaciones** (Edge sin interfaz vía DevTools Protocol):
- **Desbordamiento:** ninguno a 1366, 820 y 390px en las 5 páginas.
- **Foro:** descripción visible, "New Topic" en terracota y centrado, iconos SVG, respuestas, visitas y última publicación, paginación, y filtros con selectores nativos que se abren con Enter y se cierran con Escape.
- **Tema:** "Post Reply" en terracota, perfil a la izquierda (escritorio) y arriba (móvil), medida de lectura y botón de cita con foco visible.
- **Editor:** el real (`posting.php`, invitado) pide identificarse sin errores. En el fixture: barra y área de texto unidas con el mismo ancho a 1366 y 390px, botones de al menos 32 y 40px, Submit principal y Preview secundario, barra alcanzable con Tab, y foco visible y opaco en los botones y en el área de texto.
- **Recursos:** 25 (CSS, fuentes e iconos) responden 200 con su tipo.
- **Eventos Twig:** `viewforum_body` (25), `index_body` (12) y cabecera y navegación (28) coinciden con prosilver.
- **Revisión de Impeccable** (`detect` sobre páginas y fixtures), sin configuraciones fuera del tema:
  - Corregido: texto de 11,55px en la barra de acciones y longitud de línea de unos 87 caracteres.
  - Se mantienen por motivo justificado: `cream-palette` (marfil obligatorio); `cramped-padding` en `li.row` (truco de alturas iguales de prosilver, `padding-bottom: 999px`); `nested-cards` (la barra BBCode unida al texto, y la cita, el código y el adjunto, que son contenido del mensaje); y `repeated-container-text` (datos de relleno del fixture y el "by »" nativo de cada fila).

### No verificado (requiere sesión iniciada)
- **Editor real:** publicar, previsualizar, guardar borradores, subir adjuntos (plupload), crear encuestas y la paleta de colores.
- **Respuesta rápida** (`#qr_postform`) y **herramientas de moderación** (moderación rápida, MCP).
- **Botones de editar, borrar y reportar con permisos reales.**
- **Mensajes privados**, con el editor y el contenido compartidos.
- **Estados reales** de sin leer, `_mine`, fijados, anuncios y bloqueados, solo probados con fixtures.

## Autenticación y registro (Fase 6)
Rediseño **solo con CSS** (`theme/layout-auth.css`). **No se sobrescribe ninguna plantilla**: `login_body`, `ucp_agreement`, `ucp_register`, `ucp_reset_password`, `ucp_resend`, `login_forum` y las de CAPTCHA son las de prosilver. Por tanto, los eventos Twig, las condiciones, los campos ocultos, los tokens CSRF (`form_token`, `creation_time`), las acciones, el CAPTCHA, la activación y las variables de idioma son exactamente los nativos. No hay autenticación propia, OAuth ni servicios externos.

### Cómo se identifica cada página
Por el **id nativo del formulario**, sin prefijo de sección. `login_body.html` aparece en cualquier página que exija sesión (`body.section-posting`, `section-viewforum`…) y la recuperación es un controlador (`body.section-app/user/forgot_password`). Un prefijo `.section-ucp` dejaba esas vistas sin estilo; se detectó en las pruebas y se corrigió.

| Formulario | Página |
| --- | --- |
| `form#login` | Acceso (`ucp.php?mode=login` y cualquier página que pida identificarse) |
| `form#agreement` / `form#register` | Términos de registro / formulario de registro |
| `form#reset_password` | Recuperar y restablecer contraseña (`app.php/user/forgot_password`, `…/reset_password`) |
| `form#resend` | Reenviar el correo de activación |
| `form#login_forum` | Contraseña de un foro protegido |
| `.panel:has(.agreement)` | Páginas de términos y privacidad (`mode=terms`, `mode=privacy`) |

### Diseño
- **Acceso:** dos columnas con un ancho máximo de 960px; una sola por debajo de 760px.
  - *Tarjeta de acceso* (blanca): marca NexoU sobre el título, etiquetas encima de campos de 42px a todo el ancho, "I forgot my password" y "Resend activation", casillas de 18px y botón "Login" terracota a todo el ancho.
  - *Aviso de registro* (arena): texto, términos y privacidad, y botón "Register" con borde carbón.
  - Si el registro está desactivado o es un acceso de administración, queda una sola tarjeta de 520px.
- **Recuperar contraseña, reenviar activación y contraseña de foro:** misma tarjeta centrada de 520px.
- **Términos:** lectura de 70ch con interlineado de 1,65. "I agree" es la acción principal y "I do not agree", la secundaria.
- **Registro** (refinado): **una columna centrada de 560px y una sola tarjeta**.
  - Los paneles nativos (datos personales, zona horaria, CAPTCHA, COPPA y envío) pierden su caja y se separan con divisores dentro de la tarjeta.
  - Cada campo se ve como **etiqueta → control → instrucción**. Lo consigue `dt { display: contents }` con `order`, sin plantilla propia. El orden del DOM no cambia, así que los lectores de pantalla siguen leyendo la instrucción antes del campo.
  - Campos de 44px, selectores de zona horaria y botón Submit (48px, terracota) a todo el ancho. El código del CAPTCHA y Refresh van en una fila que se parte en móvil.
  - Todo se limita a `form#register:has(#username)`: no afecta al selector de idioma de la página de términos (`form#register` sin `#username`, que sigue a 880px) ni a los formularios del UCP.
- **Errores:** bloque terracota tenue con icono `fa-exclamation-circle` y texto terracota oscuro (contraste **5,08:1**). El de registro agrupa todos los errores nativos. Los errores de campos de perfil se muestran como texto dentro de la etiqueta.
- **`!important` de prosilver:** prosilver usa `.autowidth { width: auto !important }` e `input.button1 { width: auto !important }`. Los campos y botones a todo el ancho usan `min-width: 100%`, sin añadir `!important`.

### Pruebas (Edge sin interfaz vía DevTools Protocol, 49/49)
Solo se hicieron **envíos vacíos**, que phpBB rechaza antes de escribir en la base de datos:
- **Acceso:** `db.php` devuelve `NO_PASSWORD_SUPPLIED` o `LOGIN_ERROR_USERNAME` (L96 y L104) antes de registrar el intento (L147).
- **Recuperación:** `reset_password.php` responde `NO_EMAIL_USER` (L169) antes de buscar al usuario.
- **Registro:** solo valida. *Total members* sigue en 1 tras las pruebas.

Resultados:
- **Desbordamiento:** ninguno a 1366, 820 y 390px en acceso, términos, registro, recuperación, reenvío de activación y términos de uso (18 comprobaciones).
- **Acceso:**
  - Dos columnas en escritorio y una en móvil; marca, campos y botón a todo el ancho; "Login" en terracota.
  - Recordar sesión, ocultar estado, recuperar contraseña y registro presentes.
  - `form_token`, `creation_time` y `redirect` presentes.
  - Orden de teclado: usuario → contraseña → recordar → ocultar → Login, con anillo opaco.
  - Envío vacío: error nativo visible, con icono y contraste de 5,08:1, y el foco vuelve al usuario (`data-focus` nativo).
- **Acceso desde `posting.php`** (`section-posting`): mismo diseño.
- **Términos:** "I agree" en terracota y con foco visible; medida de 35em y contraste del texto de 15,7:1.
- **Registro:**
  - Están username, new_password, password_confirm, email, zona horaria y CAPTCHA (imagen), además de `form_token`, `creation_time` y `agreed`.
  - La explicación de la contraseña es visible y "Submit" va en terracota.
  - Envío vacío: errores nativos visibles (contraste de 5,08:1) y no se crea ninguna cuenta.
- **Recuperar:** campo de correo con explicación, token CSRF y "Submit" a todo el ancho. El envío vacío devuelve el mensaje nativo sin errores.
- **Revisión de Impeccable** (`detect` en acceso, términos, recuperación, reenvío y términos de uso): solo `cream-palette`, el marfil obligatorio. No se crearon configuraciones fuera del tema.

**Refinamiento del registro (31/31):**
- **En las tres anchuras (1366, 820 y 390px):** sin desbordamiento; tarjeta de 560px o menos y centrada; orden etiqueta → campo → instrucción; campos, zona horaria y botón a todo el ancho; y una sola tarjeta (ningún panel nativo con caja propia).
- **CAPTCHA:** la imagen queda dentro de la tarjeta, y el código y "Refresh" en la misma fila.
- **Tokens y campos ocultos:** `form_token`, `creation_time`, `agreed` y `confirm_id` presentes.
- **Estilo y contraste:** "Submit" en terracota; instrucciones con contraste de 6,95:1.
- **Teclado:** orden nativo usuario → contraseña → confirmación → email → código, con foco opaco.
- **Errores:** visibles dentro de la tarjeta, con contraste de 5,08:1 y sin desbordamiento a 820 ni a 390px.
- **Sin efectos colaterales:** los términos siguen a 880px, y un formulario de UCP simulado no recibe las reglas de la tarjeta.

### No verificado
- **Acceso correcto, sesión iniciada y "recordar sesión" real:** requieren credenciales.
- **Restablecer la contraseña con un token real** (`reset_password?u=…&token=…`, que requiere el correo). Comparte la tarjeta y las reglas de `form#reset_password`.
- **CAPTCHA de pregunta y respuesta, reCAPTCHA y campos de perfil personalizados obligatorios:** no están activos en esta instalación. Hay reglas para `.captcha-panel` y `dt span.error`, pero no se han visto renderizadas.
- **Página de COPPA, activación por correo o por administrador, y acceso al ACP** (`S_ADMIN_AUTH`, una sola tarjeta).
- **Revisión de Impeccable del formulario de registro:** solo se llega a él con POST.

## Perfil, miembros, UCP y mensajería privada (Fase 7)
Rediseño **solo con CSS**: no se sobrescribe ninguna plantilla (`memberlist_view`, `memberlist_body`, `memberlist_search`, `memberlist_email`, `ucp_header`, `ucp_footer`, los módulos `ucp_*`, `ucp_pm_*` y `posting_pm_layout` son los de prosilver). Por tanto, los eventos Twig, los permisos, los formularios, los tokens CSRF y los enlaces de contacto (que solo aparecen si el permiso los genera) son los nativos. No hay campos de perfil nuevos ni cambios en el ACP.

### Archivos
| Archivo | Cambio |
| --- | --- |
| `theme/layout-ucp.css` | **Nuevo.** UCP y MP (`.section-ucp` + `#cp-menu`/`#cp-main`: no afecta al acceso ni al registro, que no tienen `#cp-main`, ni al MCP, `.section-mcp`). También los mensajes de información (`.panel#message`, global) |
| `theme/layout-profile.css` | **Nuevo.** Perfil público, listado de miembros, equipo, búsqueda y contacto (`.section-memberlist`) |
| `theme/layout-posting.css` | Las 32 reglas propias del editor reciben el selector gemelo `.section-ucp #postform …`: la **redacción de MP y la edición de firma reutilizan el editor de la Fase 5** sin duplicar declaraciones. No se usa `#postform .panel.bg3`, porque en la redacción de MP `form#postform` envuelve todo el panel del UCP |
| `theme/layout-auth.css` | El bloque de error con icono también se aplica a `#cp-main p.error` (misma regla, sin copiarla) |
| `theme/stylesheet.css` | `@import` de los dos archivos nuevos; `.action-bar` pasa de 11 a 12px **globalmente** (paginación y acciones de foro, tema, UCP, miembros, búsqueda y MCP) |

### Diseño
- **UCP:**
  - *Módulos* (Resumen, Perfil, Preferencias, MP, Grupos, Amigos): pestañas subrayadas; la activa lleva una línea terracota.
  - *Escritorio:* la rejilla sustituye a los floats de prosilver. Navegación lateral de 220px y contenido en tarjetas blancas; la sección activa va sobre arena.
  - *Tablet y móvil (≤ 900px):* la navegación pasa a una fila desplazable sobre el contenido.
  - *Mini paneles* (amigos y leyenda de colores) como tarjetas pequeñas.
- **Formularios del UCP** (perfil, firma, avatar, preferencias, cuenta):
  - Etiquetas en 600 y explicaciones atenuadas.
  - **Guardar** ("Submit", `button1`) como acción principal a la derecha y "Reset" secundario; en móvil, a todo el ancho.
  - Errores como bloque con icono y terracota oscuro (contraste 5,08:1).
  - "[ View profile ]" junto al título, en tamaño secundario.
- **Resumen y perfil:** las listas `dl.details` pasan a una **rejilla etiqueta / valor** (el mismo componente en el UCP y en el perfil público).
- **Mensajería privada:**
  - *Carpetas:* usan los iconos de estado de la Fase 5. Los mensajes sin leer llevan el título en 800 y los leídos en 600; las carpetas con mensajes sin leer destacan su recuento.
  - *Colores de marcado:* marcado, respondido y reportado pasan a la paleta; amigo e ignorado conservan los nativos.
  - *Lectura:* tarjeta con medida de 34em. *Redacción:* el editor de la Fase 5 (barra unida al texto, "Submit" principal, "Preview" y borrador secundarios).
- **Perfil público:**
  - Cabecera con **avatar redondo de 112px**, rango y el **nombre como titular** (Manrope 800, conserva el color del grupo).
  - Contacto y estadísticas en dos columnas (una en móvil).
  - Cada canal de contacto disponible se muestra como botón. **"Enviar mensaje privado" es el principal (terracota)**.
  - Añadir amigo o ignorado como botones discretos.
- **Listado de miembros:** cabecera carbón con etiquetas marfil (14,42:1), nombres en Manrope y fechas con cifras tabulares. Los selectores siguen la plantilla real: la celda del nombre no tiene clase, así que se usa `td:first-child`.
- **Mensajes de información** (`message_body.html`: "perfil actualizado", avisos…): tarjeta centrada de 640px con el título en Manrope.

### Correcciones encontradas en las pruebas
- **Móvil:** prosilver da `margin: 0 -5px` a todo `.panel`; el panel exterior del UCP y los interiores lo acumulaban (**desbordamiento de 5px a 390px**). Se anula solo en el exterior.
- **Color del error:** la regla de párrafos del contenido le quitaba el terracota oscuro al error (seguía siendo legible, a 12,79:1, pero ya no parecía un error). Se corrige con `p:not(.error)`.

### Pruebas (Edge sin interfaz vía DevTools Protocol)
Las pruebas reales (marcadas [REAL]) se separan de las simuladas ([SIMULADO]).

**[REAL] 20/20**, en páginas de phpBB accesibles como invitado:
- Contacto con la administración (`memberlist.php?mode=contactadmin`), y miembros, perfil, UCP y MP (que piden identificarse) a 1366, 820 y 390px: sin errores ni desbordamiento.
- Contacto: tarjeta del tema y `form_token` nativo.
- Miembros como invitado: acceso con el diseño de la Fase 6.
- Mensaje de información real (envío vacío de recuperación, sin escribir datos): tarjeta de 640px con título en Manrope.

**[SIMULADO] 48/48**, en 7 fixtures con el marcado de prosilver y el CSS real servidos en el mismo origen: resumen, editar perfil con error, bandeja de entrada, lectura de MP, redacción de MP, perfil público y listado de miembros.
- **Desbordamiento:** ninguno a 1366, 820 y 390px.
- **Armazón del UCP:** navegación a la izquierda en escritorio y encima en tablet, como fila desplazable; sección activa en arena y pestaña activa en terracota; rejilla de datos con etiquetas a 6,95:1; foco visible en la navegación.
- **Formularios:** guardar en terracota; error con icono, contraste de 5,08:1 y color terracota oscuro.
- **MP:** sin leer en 800 y leído en 600, con sus iconos; recuento de la carpeta destacado; marcado en la paleta; tarjeta de lectura.
- **Redacción de MP:** el editor de la Fase 5 se reutiliza (barra y texto unidos y del mismo ancho a 1366 y 390px; Submit y Preview).
- **Perfil público:** avatar de 112px, nombre en Manrope con el color del grupo, dos columnas en escritorio y una en móvil, y MP como acción principal.
- **Miembros:** nombre en Manrope; cabeceras a 14,42:1.

**Revisión de Impeccable** (`detect` en el contacto real y en los 7 fixtures):
- Corregido: texto de 11px en `.action-bar` (globalmente) y una palabra sola en la última línea (`text-wrap: pretty`).
- Se mantienen: `cream-palette` (marfil obligatorio) y `cramped-padding` (truco de alturas iguales de prosilver, ya documentado en la Fase 5).
- No se crearon configuraciones fuera del tema.

### No verificado (requiere sesión iniciada; se completará en la Fase 8)
- **UCP real:** todos sus módulos con datos reales (preferencias, suscripciones, marcadores, borradores, adjuntos, grupos, notificaciones, amigos e ignorados, y la configuración de reglas y carpetas de MP).
- **Guardar cambios real:** perfil, firma, avatar (subida, galería, Gravatar) y cuenta, con sus mensajes de confirmación reales.
- **MP reales:** enviar, responder, citar, reenviar, borrar, mover, exportar y recibir, y los colores de amigo, ignorado y respondido con datos reales.
- **Perfil y miembros reales:** con permisos (correo, MP, avisos, notas, administrar usuario y prohibir), campos de perfil personalizados, filtros por letra, búsqueda de miembros, equipo y grupos.
- **Pestañas del UCP en móvil:** el colapso de las pestañas en un desplegable (`forum_fn.js`) solo funciona con el JavaScript de la página real.
- **Insignia "Online" del perfil:** es una imagen de idioma de prosilver (`en/icon_user_online.gif`, azul). No se ha sustituido porque su texto depende del idioma.

## Verificación final y calidad (Fase 8)
Pruebas funcionales reales con una cuenta de pruebas **sin permisos administrativos**, revisión de código, corrección de errores atribuibles al tema y eliminación de duplicaciones. Las credenciales se usaron solo como variables de entorno durante las pruebas: no están en el código, el README, los scripts ni Git.

### Errores corregidos
| # | Error | Archivo | Corrección |
| --- | --- | --- | --- |
| 1 | **Móvil, sin avatar:** el menú de perfil no tenía nombre accesible (`.nx-username` en `display: none`; los iconos son `aria-hidden`) | `stylesheet.css` §6.5 | Se oculta a la vista con `clip-path`, sin sacarlo del árbol de accesibilidad |
| 2 | **Insignias** de candado y "has participado" **fuera del icono** en las listas del UCP, la búsqueda y el MCP (posición fija pensada solo para `viewforum`) | `layout-forum.css` §1 | Se calculan con variables de la geometría del icono (`--nx-icon-x`, `--nx-icon-size`, `--nx-icon-cy`); cada contexto solo cambia las variables |
| 3 | **Candado duplicado** en los foros bloqueados (su icono ya lo dibuja) | `layout-forum.css` §1 | `:not([class*="forum_"])`; las insignias se limitan a LTR, porque en RTL `bidi.css` lleva el icono a la derecha |
| 4 | **Registro:** un campo de perfil de tipo `textarea` quedaba en 44px y los selectores de fecha (día, mes y año) se apilaban a todo el ancho | `layout-auth.css` §5 | La altura fija solo se aplica a `input`. Solo los `dd > select` van a todo el ancho; `timezone.js` añade un `#timezone_copy` oculto, por eso no se usa `:only-of-type` |
| 5 | **Firma en móvil:** los emoticonos quedaban entre la barra BBCode y el texto (78px de separación); la regla dependía de `#postingbox`, que la firma no tiene | `layout-posting.css` §6 | `#postform fieldset.fields1:has(> #format-buttons)` |
| 6 | **Regresión de la limpieza:** al unir el reset de `.navbar` se rompió la regla, de modo que la barra de cabecera pasó a ser una tarjeta y el pie se volvió azul (prosilver) | `stylesheet.css` §6.2 | Se restauró y se añadieron 3 comprobaciones permanentes a la batería de la cabecera |

### Calidad y duplicaciones (−70 líneas)
- **Reglas muertas eliminadas:** `.ucprowbg`, `.fieldsbg`, `input.button3` y `.cp-main .pm-message`. Ninguna plantilla, PHP ni JS de phpBB 3.3.20 las genera (búsqueda en todo el árbol).
- **Unificado:**
  - la barra de acciones y el botón principal del foro y del tema (`layout-forum.css` §3);
  - los títulos de acceso y términos;
  - el reset de `.navbar` de cabecera y pie;
  - la tarjeta del editor y de la vista previa.
- **Sobra el `font-size: 12px`** de las barras de acciones por sección: ya es global desde la Fase 7.
- **Auditoría de selectores** contra las plantillas de prosilver, las del tema y el JS de phpBB: los únicos tokens sin coincidencia los genera el PHP (`pm_read`, `topic_moved`, `username-coloured`, `posthilit`…).
- **Se mantiene a propósito:** `dt span` en `layout-auth.css` y `layout-ucp.css`, porque son dos contextos que se cargan de forma independiente.

### Pruebas reales con sesión (cuenta de pruebas · 119/119)
- **Acceso real** con el formulario de la Fase 6.
- **Cabecera:** nombre en marfil, una sola flecha, notificaciones y MP. El menú de perfil y las notificaciones se abren con Enter y se cierran con Escape, con foco visible.
- **Páginas:** 24 páginas en 3 anchuras (**72/72 sin errores ni desbordamiento**): UCP (resumen, suscripciones, marcadores, borradores, notificaciones y sus opciones, firma, avatar, cuenta, preferencias, grupos, amigos), MP (entrada, redactar, enviados, opciones), miembros, equipo, perfil propio y ajeno, editor, foro, tema y portada.
- **UCP:** navegación lateral, sección activa, pestaña activa y rejilla de datos. En móvil, `forum_fn.js` agrupa las pestañas en un desplegable (una sola fila) y la navegación es una fila desplazable.
- **Editor real y firma real** a 1366 y 390px: barra BBCode unida al texto. "Submit" principal, "Preview" secundario y pestañas de opciones. La barra es alcanzable con Tab, con foco visible. La vista previa se renderiza con las citas del tema.
- **Perfil y miembros reales:** nombre como titular, dos columnas y tabla de miembros.
- **Escrituras reversibles acordadas**, cada una verificada antes de registrarse:
  - *Firma:* se guardó un valor temporal (confirmación nativa en la tarjeta del tema) y se **restauró** el original.
  - *Tema:* se creó (la cuenta nueva pasa por la **cola de moderación** nativa). En el foro se comprobó el estado `_mine` real con su insignia, el aviso de moderación y los botones del mensaje según permisos, y se **borró de forma permanente**.
  - *Verificación final:* sin tema ni MP de prueba, y la firma con su valor original.
- **Compatibilidad con extensiones:** `university/aiassistant` (`/aiassistant/status`) carga con la cabecera, el pie y las tarjetas del tema, como invitado y con sesión, en 3 anchuras (6/6). `university/community` y `university/wiki` no aportan plantillas ni eventos todavía. No se modificó ninguna extensión.

### Efecto secundario de las pruebas: contador de mensajes
Tras las pruebas, la portada muestra **«Total posts -3»** (antes, 1).
- **Causa:** los 4 temas de prueba (`t=2`…`t=5`) de la cuenta recién registrada quedaron en la **cola de moderación**. Al borrarlos, phpBB restó del contador global (`num_posts`) unos mensajes que nunca había sumado.
- **Alcance:** no hay mensajes reales afectados; solo el contador en caché.
- **Corrección:** un administrador debe ejecutar en el ACP **General → Estadísticas del foro → «Resynchronise statistics»** (`Resync board statistics`). La cuenta de pruebas no tiene ese permiso.
- **En futuras pruebas:** usar una cuenta ya aprobada, que no pase por la cola, o aprobar el tema antes de borrarlo.

### Límites de la cuenta de pruebas (no atribuibles al tema)
- **"Editar perfil"** (`ucp_profile&mode=profile_info`) responde *Module not accessible*, igual con prosilver (`style=1`): es un permiso o una configuración del módulo en el ACP. La edición de perfil se probó con la firma.
- **Mensajes privados:** phpBB deniega redactar a las cuentas recién registradas (*not authorised to use this feature*). El aspecto de la bandeja, la lectura y la redacción de MP está verificado con los fixtures de la Fase 7; el envío real queda pendiente de una cuenta con ese permiso.
- **Moderación:** los temas de la cuenta pasan por la cola de moderación, así que no se probó responder en un tema propio aprobado.

### Regresión final (imagen reconstruida)
| Batería | Resultado |
| --- | --- |
| Fase 3 · cabecera y navegación (con las 3 comprobaciones de estructura nuevas) | 24/24 |
| Fase 4 · portada | 29/29 |
| Fase 5 · foros, temas y editor | 43/43 |
| Fase 6 · autenticación y registro | 49/49 |
| Fase 6 · registro refinado | 31/31 |
| Fase 7 · perfil, miembros, UCP y MP (20 [REAL] + 48 [SIMULADO]) | 68/68 |
| Fase 8 · correcciones | 9/9 |
| Fase 8 · sesión real | 119/119 |
| Fase 8 · extensión aiassistant | 6/6 |

**Notas para repetir las pruebas:**
- **Registro vacío y token CSRF:** el envío vacío del registro puede volver a la página de términos de forma intermitente. Es la comprobación CSRF nativa (`check_form_key` en `ucp_register.php`, líneas 49-51), que rechaza el token en envíos automatizados muy rápidos. No depende del tema: dos repeticiones seguidas dieron 49/49.
- **Navegador de las pruebas:** cada batería debe usar un puerto de depuración libre. Un Edge sobrante en el mismo puerto hace que el script se conecte al navegador equivocado.
- Eventos Twig: sin cambios en las plantillas durante esta fase (`viewforum_body` 25, `index_body` 12, cabecera y navegación 28).

## Mejoras futuras (no bloqueantes)
- **Español como idioma principal** (análisis previo a la Fase 8):
  - *Paquete:* el oficial *Español (Tú)* (`es_x_tu`, phpBB España) está validado para 3.3.16 y cubre el 99,5% de las claves de 3.3.20; faltan 29 claves y 3 correos, que se verían como nombres de clave.
  - *Infraestructura:* hay que instalarlo en la imagen Docker (E1: `Dockerfile`, versión fijada por commit y SHA-256), y después elegir el idioma por defecto y la zona horaria `America/Lima` en el ACP.
  - *Tema:* solo necesitará `theme/es_x_tu/stylesheet.css` (un `@import` de `prosilver/theme/es_x_tu/stylesheet.css`). La simulación con los textos reales del paquete no mostró desbordamientos.
- **Insignia "Online" del perfil:** es una imagen de idioma de prosilver (azul).
- **Favicons y `theme-color`:** siguen en turquesa `#14b8a6`, fuera de la paleta (pendiente de coordinación con el equipo).
- **Iconos de estado en RTL:** las insignias de candado y "has participado" solo se muestran en LTR.

## Cómo desarrollar un tema hijo de `prosilver` sin romper extensiones
1. **Nunca edites `prosilver` directamente:** phpBB hereda automáticamente de `prosilver` cualquier archivo que no exista en `styles/university_theme/`.
2. **Prioriza CSS y tokens visuales:** crea `theme/stylesheet.css` (importando las hojas necesarias de `prosilver` o usando CSS custom properties) en lugar de duplicar plantillas HTML/Twig completas.
3. **Conserva todos los eventos Twig (`<!-- EVENT ... -->`):** si alguna vez necesitas copiar una plantilla específica en `template/`, **debes conservar intactos todos los marcadores `<!-- EVENT ... -->`** para que `university/aiassistant`, `university/community` y `university/wiki` puedan inyectar sus bloques sin acoplarse al tema.
4. **Marca configurable:** evita quemar textos de marca fijos donde phpBB ya expone `{SITENAME}` y `{SITE_DESCRIPTION}`.

## Cómo probar el tema en tu entorno local
1. Realiza cambios dentro de `styles/university_theme/`.
2. Reconstruye solo `phpbb`: `docker compose up -d --build --no-deps phpbb` (tras verificar que `config.php` y los volúmenes persisten).
3. En phpBB ACP → `Personalizar` → `Instalar estilos` → instala `university_theme` y pruébalo en escritorio y móvil.

## Criterios de aceptación (Fase funcional de E2)
- Tema instalable y activable sin errores en phpBB 3.3.20.
- Conserva intactos los eventos Twig del núcleo.
- Diseño responsivo y accesible en móvil y escritorio.
