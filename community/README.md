# NexoU — Comunidad | feature/community

## Entregable

Paquete fuente inicial para phpBB 3.3.x y PHP >=8.1. Está diseñado para una
instalación nueva de desarrollo con phpBB ya configurado. No incluye phpBB,
Docker Compose, credenciales, datos de la instalación ni código de wiki, IA o tema.

**Estado de verificación:** contrato JSON 2020-12, referencias, copias, YAML y rutas de
servicios, sintaxis Bash comprobados. El entorno de autoría no disponía de PHP,
Docker ni del repositorio real; por tanto, la sintaxis PHP, activación, migraciones,
compatibilidad exacta, ACL y flujo de publicación deben probarse en el Docker local.
No considerar listo para integrar hasta superar las pruebas de aceptación.

## Archivos a crear / modificar

| Acción | Ruta | Finalidad |
|---|---|---|
| Renombrar/reemplazar | extensions/university/community/composer.json | Metadatos de extensión; NO compose.json |
| Crear | extensions/university/community/ext.php | Compatibilidad de versión |
| Crear | extensions/university/community/config/services.yml | Servicios, listener y comando |
| Modificar | community/seed/nexou.seed.json | Fuente de datos 1.1 |
| Modificar | community/seed/seed.schema.json | Contrato declarativo |
| Modificar | extensions/university/community/config/nexou.seed.json | Copia de distribución |
| Crear | extensions/university/community/config/seed.schema.json | Copia de distribución |
| Crear | extensions/university/community/config/community_rules.txt | Reglas nativas |
| Crear | extensions/university/community/migrations/v100_install.php | Registro de identificadores propio |
| Crear | extensions/university/community/migrations/pf_university_type.php | Tipo de universidad |
| Crear | extensions/university/community/migrations/pf_university_name.php | Universidad |
| Crear | extensions/university/community/migrations/pf_university_region.php | Región |
| Crear | extensions/university/community/migrations/pf_study_area.php | Área |
| Crear | extensions/university/community/migrations/pf_study_stage.php | Etapa |
| Crear | extensions/university/community/event/listener.php | Integración de traducciones |
| Crear | extensions/university/community/language/en/common.php | Etiquetas requeridas en inglés |
| Crear | extensions/university/community/language/es/common.php | Etiquetas español |
| Crear | extensions/university/community/command/community.php | Comando CLI con acciones |
| Crear | extensions/university/community/service/seed_loader.php | Carga JSON |
| Crear | extensions/university/community/service/seed_validator.php | Validación sintáctica y semántica PHP |
| Crear | extensions/university/community/service/registry.php | Relación slug-ID, tabla propia |
| Crear | extensions/university/community/service/forum_manager.php | Categorías y foros nativos |
| Crear | extensions/university/community/service/group_manager.php | Grupos nativos |
| Crear | extensions/university/community/service/profile_manager.php | Verificación y valores CPF |
| Crear | extensions/university/community/service/permission_manager.php | ACL locales mediante auth_admin |
| Crear | extensions/university/community/service/policy_manager.php | Reglas para foros |
| Crear | extensions/university/community/service/demo_manager.php | Usuarios y temas ficticios |
| Crear | community/policies/convivencia.md | Convivencia |
| Crear | community/policies/moderacion.md | Protocolo de moderación |
| Crear | community/policies/publicaciones.md | Publicación responsable |
| Crear | community/policies/foro.txt | Versión breve que se muestra en los foros |
| Crear | community/seed/sync.sh | Sincronización de fuentes de distribución |
| Crear | community/seed/check.py | Verificación JSON Schema y referencias |
| Crear | community/seed/apply.sh | Instalación Docker y validación |
| Crear/actualizar | community/README.md | Documentación reproducible |

## 1. Preparación

Descomprime el ZIP y revisa los archivos. Copia exclusivamente las carpetas
autorizadas sobre la raíz del repositorio. Compara primero los cambios con tu rama,
ya que pueden existir archivos no compartidos en la conversación.

    git status --short --branch
    git fetch origin
    git switch feature/community
    git merge origin/develop

Si no existe feature/community, créala desde origin/develop. No cambies main ni
develop directamente. No subir la configuración local, credenciales ni DB.
Si el archivo previo realmente se llama compose.json, renómbralo a composer.json
o reemplázalo por el incluido y elimina el nombre incorrecto solo dentro del módulo.

Desde la raíz del repositorio, comprueba Docker:

    docker compose config --services
    docker compose ps

Identifica la ruta phpBB dentro del servicio. Por ejemplo, si el servicio se
llama phpbb y el directorio es /var/www/html:

    docker compose exec -T phpbb sh -c 'pwd; ls /var/www/html/bin/phpbbcli.php'
    docker compose exec -T phpbb php -v

Si tu imagen tiene otra ruta, servicio o usuario, cambia los argumentos
--root, --service y --user en el instalador. No edites Compose para este módulo.

## 2. Validar antes de instalar

Opcionalmente, con Python y el paquete jsonschema disponibles:

    python3 community/seed/check.py

Para modificar datos, edita la fuente en community/seed; después, desde
feature/community:

    bash community/seed/sync.sh

La validez del esquema no implica que las versiones instaladas de phpBB y sus APIs
sean compatibles; hay que efectuar la prueba en el contenedor.

## 3. Instalar la estructura

Si la extensión no está montada desde el repositorio, el script copia el módulo
a la ubicación nativa de phpBB. Si ya está montada, añade --mounted.

    bash community/seed/apply.sh --service phpbb --root /var/www/html

    # alternativa para montaje existente
    bash community/seed/apply.sh --service phpbb --root /var/www/html --mounted

Se comprueba la ruta, PHP, sintaxis PHP de los archivos y coincidencia de las
copias, se habilita la extensión si no figura ya su comando, se limpian las cachés
y se ejecutan validate, plan, apply y status. Si falla cualquiera de las etapas,
detén el proceso, conserva el error y verifica la versión exacta; no fuerces
permisos de archivos de toda la aplicación ni borres la base de datos.
En imágenes donde no exista www-data, usa el usuario real de PHP.

El copiado a la capa del contenedor puede desaparecer al recrearlo; conserva
el módulo en Git y vuelve a ejecutar el instalador, o usa el montaje acordado
por el equipo. Los datos persisten únicamente si el Compose existente ya utiliza
volúmenes persistentes. No se cambian esos volúmenes.

## 4. Datos de demostración (solo en Docker local)

Si quieres iniciar sesión con las cuentas demo, proporciona una contraseña de
prueba por variable de entorno. Evita escribirla en historial, JSON o repositorio.

    read -r -s -p "Contraseña demo (12–64 caracteres): " NEXOU_DEMO_PASSWORD
    echo
    export NEXOU_DEMO_PASSWORD
    bash community/seed/apply.sh --service phpbb --root /var/www/html --demo
    unset NEXOU_DEMO_PASSWORD

Si usas --mounted, añádelo también a ese comando. Sin variable se generan
contraseñas aleatorias que no se muestran y las cuentas no podrán usarse para
iniciar sesión hasta que un administrador local les asigne una nueva contraseña.
Repetir demo nunca cambia contraseñas existentes. No usar la opción en producción.
El campo display_name es informativo del seed: phpBB muestra el username nativo.
Las publicaciones son explícitamente ficticias, y se crean aprobadas mediante la
API nativa para mostrar la demo.

## 5. CLI tras habilitar la extensión

    docker compose exec -T --user www-data --workdir /var/www/html phpbb php bin/phpbbcli.php nexou:community validate
    docker compose exec -T --user www-data --workdir /var/www/html phpbb php bin/phpbbcli.php nexou:community plan
    docker compose exec -T --user www-data --workdir /var/www/html phpbb php bin/phpbbcli.php nexou:community status

La acción status comprueba también los permisos efectivos básicos del invitado y de las cuentas demo existentes sobre los foros de NexoU. Las pruebas desde el navegador siguen siendo necesarias.

La acción plan no crea foros, pero requiere una extensión ya habilitada (por tanto,
las migraciones de perfil ya corrieron). No simula la habilitación completa.

## 6. Seguridad y decisiones de integración

- Invitados: rol nativo local ROLE_FORUM_READONLY.
- Registrados y miembros de los grupos: ROLE_FORUM_STANDARD en subforos y lectura
  de categorías. Los usuarios registrados pueden participar sin tener que unirse
  a un grupo por separado. El grupo Estudiantes sirve para organizar miembros,
  no para comprobar matrícula.
- Moderadores de comunidad: ROLE_MOD_STANDARD en los subforos de NexoU.
- Equipo comunidad: ROLE_MOD_FULL en los subforos de NexoU; no se otorga
  ROLE_ADMIN_STANDARD. La creación y estructura se gestiona por CLI y la
  administración global la conserva el responsable del servidor. Los usuarios
  ordinarios no pueden acceder al ACP por pertenecer a esos grupos.
- Todas las asignaciones nuevas se limitan a IDs de foros propios; no se configura
  forum_id=0. Se reutilizan los roles del sitio sin modificar su definición.
  Si el sitio cambió previamente esos roles, hay que revisar los permisos efectivos.
- Los grupos son cerrados; los demo se asignan automáticamente y los usuarios
  reales pueden gestionarse con las funciones nativas de grupos.
- Los campos universitarios no son obligatorios. Se visualizan en el perfil,
  no en cada mensaje. Los desplegables añaden "No especificado".
  Las opciones son en español en los idiomas instalados al migrar; los encabezados
  se traducen al inglés/español. Si se instala otro idioma más adelante, hay que
  incorporar sus opciones mediante una migración adicional.
- Las reglas nativas de todos los foros nuevos incluyen convivencia y reportes.
  Documentación ampliada en policies/. Cambiar las reglas de foros ya creados
  no es automático con apply: se preserva la edición de moderación existente.
- Los roles estándar permiten funciones nativas de phpBB de acuerdo con sus ACL:
  creación/respuesta, reportes, marcadores, suscripciones y encuestas según rol.
  No se cambian opciones globales (adjuntos, mensajería, registro, etc.) del CMS.
- No hay SQL directo para crear o editar filas nativas. Los gestores emplean
  mecanismos nativos: acp_forums, group_create, group_user_add, acl_set,
  profilefield_base_migration, user_add, submit_post. SQL de lectura identifica
  entidades, y SQL de escritura se limita a la tabla propia de la extensión.
- No ejecutar dos importaciones simultáneas. El registro impide duplicados en
  ejecuciones secuenciales. No garantiza atomicidad conjunta entre cada API
  nativa y el registro. Si el proceso se interrumpe, se detiene al detectar una
  colisión; revisa el registro y el elemento en ACP antes de decidir cómo resolverlo.
- Una entidad no registrada con el mismo nombre se considera colisión y no se
  adopta. No se eliminan datos, categorías iniciales ni publicaciones existentes.
- Cada aplicación reaplica las ACL declaradas en los foros propios. Los cambios
  manuales sobre esos roles locales pueden ser sobrescritos. Los nombres,
  descripciones y reglas de foros y grupos ya gestionados se conservan.
- No purgar la extensión en una instalación con datos: el mecanismo de reversión
  de migraciones puede eliminar campos y el registro; no se deben perder datos.
  Deshabilitar no equivale a deshacer la estructura nativa. Respaldar antes.

## 7. Pruebas de aceptación (obligatorias antes del PR)

1. Desde phpBB limpio, habilitar y ejecutar apply. Ver 7 categorías nuevas,
   16 foros nuevos, 3 grupos y 5 campos nativos, además de cualquier elemento inicial.
2. Volver a ejecutar apply; comprobar los mismos IDs y ausencia de duplicados.
3. Ejecutar --demo dos veces y verificar 3 cuentas y 3 temas, con autores correctos.
4. Acceder como invitado: leer categorías y foros públicos; no crear ni responder.
5. Acceder como ana_demo / marco_demo: crear, responder, reportar; editar un
   mensaje propio; no acceder al ACP ni moderar publicaciones ajenas.
6. Acceder como mod_comunidad_demo: comprobar reportes, aprobación, bloqueo y
   traslado dentro de NexoU; no acceso al ACP ni moderación fuera de NexoU.
7. Probar campos de perfil: selección de opciones correctas y campos opcionales;
   verificar que se muestran en perfil, no en la cabecera de cada mensaje.
8. Revisar reglas de un foro y probar las opciones de participación que el equipo
   habilitó en phpBB. Verificar roles ACL efectivos, no solo que existan grupos.
9. Confirmar que un foro preexistente no se ha alterado ni eliminado; comprobar
   los archivos modificados con git diff --name-only y git status.
10. Replicar la instalación en otra DB independiente. No compartir credenciales
    o exportar la DB. Adjuntar resultados de pruebas al Pull Request.

## 8. Evolución de la configuración

El seed 1.1 añade slug a los temas y permissions; sustituye las plantillas globales
de usuario/administrador por roles locales. Para cambiar un campo o sus opciones,
crea una **nueva migración** explícita de versión; no edites una migración ya aplicada
ni reordenes opciones dropdown, pues cambiarían los valores de usuarios existentes.
El verificador detecta incompatibilidad de tipos, obligatoriedad u opciones.
Agregar nuevos foros o grupos al JSON es posible con apply. Eliminar o renombrar
slugs requiere una migración de cambio explícita, no borrado automático.

## Referencias técnicas

- https://area51.phpbb.com/docs/dev/3.3.x/migrations/index.html
- https://area51.phpbb.com/docs/dev/3.3.x/extensions/skeleton_extension.html
- https://area51.phpbb.com/docs/dev/3.3.x/cli/getting_started.html
- https://area51.phpbb.com/docs/dev/3.3.x/extensions/permission_system.html
- https://area51.phpbb.com/docs/code/3.3.x/phpbb/db/migration/profilefield_base_migration.html

Las APIs ACP/legacy utilizadas requieren prueba de integración con la versión
exacta de phpBB instalada. Los nombres, rutas y usuario del contenedor son parámetros,
no datos verificados en el equipo del desarrollador.
