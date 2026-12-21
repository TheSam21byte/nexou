# Extensión `university/community`

Extensión base de NexoU para phpBB 3.3. Se activa desde **ACP → Personalizar → Administrar extensiones** o con `php bin/phpbbcli.php extension:enable university/community`. Comprueba phpBB 3.3 o superior al habilitarse.

## Alcance actual

La extensión es deliberadamente delgada y no crea tablas, perfiles, grupos ni ACL por sí sola. Foros, temas, grupos, campos personalizados y permisos se administran con las funciones nativas de phpBB. Su configuración inicial versionada y la guía paso a paso están en [`community/seed/`](../../../community/seed/README.md) y [`community/policies/`](../../../community/policies/README.md). No hay importador automático: `nexou.seed.json` es un manifiesto de configuración para aplicar en ACP.

Al mantener el esquema de datos de la comunidad en mecanismos nativos, la extensión no duplica contenido del foro ni modifica tablas del núcleo. Los campos personalizados se crean desde el ACP y los almacena phpBB. Cualquier automatización futura deberá usar APIs/migraciones oficiales, declarar servicios propios con prefijo `university.community.*` y conservar reversibilidad.

## Requisitos y límites

- phpBB 3.3.x y PHP compatible con la instalación.
- No modifica núcleo, `prosilver`, el tema hijo ni extensiones `aiassistant` y `wiki`.
- No define eventos de plantilla ni retira eventos existentes.
- No introduce tablas propias, rutas públicas, dependencias con otras extensiones ni cambios de lógica de negocio.

## Activación y comprobación

1. Instalar la extensión en `ext/university/community` dentro de la instalación phpBB.
2. Habilitar `university/community` desde el ACP.
3. Seguir el seed y la matriz de permisos documentados en la raíz del repositorio.
4. Probar los ACL con cuentas de demostración desde **ACP → Permisos → Probar permisos de usuario**.

La activación solo habilita el módulo; no aplica automáticamente la configuración ACP. Las categorías, perfiles, ACL y usuarios no deben darse por configurados hasta completar esos pasos en la instancia.
