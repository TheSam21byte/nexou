# Datos de demostración y configuración de comunidad

`nexou.seed.json` es la fuente versionada para la estructura inicial: categorías, subforos, grupos, perfil universitario y ejemplos ficticios. `seed.schema.json` valida la forma del documento. Estos archivos no son un volcado SQL ni escriben directamente en la base de datos. phpBB no importa este formato de forma nativa; aplicar la configuración se hace desde el ACP mediante las APIs y pantallas nativas descritas en [../policies/README.md](../policies/README.md).

## Aplicación reproducible

1. Activar `university/community` desde **ACP → Personalizar → Administrar extensiones**. La extensión no crea tablas propias; las funciones comunitarias usan foros, perfiles, grupos y permisos nativos.
2. Desde **ACP → Foros → Administrar foros**, crear las categorías y sus foros con los `slug`, nombres y descripciones del JSON. Mantener los nombres de slug en el registro de configuración del equipo; phpBB usa IDs internos para ACL y no ofrece un slug de foro nativo.
3. Desde **ACP → Usuarios y grupos → Campos personalizados**, crear `university_type`, `university_name`, `university_region`, `study_area` y `study_stage`. Todos son opcionales. Para listas, usar estas opciones: tipo `Pública`, `Privada`, `Otra`; región `Amazonas`, `Áncash`, `Apurímac`, `Arequipa`, `Ayacucho`, `Cajamarca`, `Callao`, `Cusco`, `Huancavelica`, `Huánuco`, `Ica`, `Junín`, `La Libertad`, `Lambayeque`, `Lima`, `Loreto`, `Madre de Dios`, `Moquegua`, `Pasco`, `Piura`, `Puno`, `San Martín`, `Tacna`, `Tumbes`, `Ucayali`; área `Ciencias`, `Ciencias de la salud`, `Ciencias sociales`, `Humanidades`, `Ingeniería`, `Otra`; etapa `Pregrado`, `Posgrado`, `Egresado`, `Otra`.
4. Crear los grupos declarados y asignar los roles estándar documentados en la matriz de [políticas](../policies/README.md). Añadir usuarios manualmente con contraseñas locales de demostración y luego asignarlos a los grupos. Nunca guardar contraseñas en estos archivos.
5. Crear los temas de `demo.topics` como cuentas de demostración en el foro local. Los correos usan el dominio reservado `.invalid`; no enviar correo ni reutilizar contraseñas reales.
6. Registrar los IDs de foro/grupo que phpBB muestre al crear elementos en una hoja de ejecución local temporal, y validar ACL con las cuentas de prueba. No se versiona ese registro con datos del sitio.

## Repetición y cambios

Antes de crear un elemento, buscar su nombre y descripción en ACP. Si ya existe, actualizarlo en lugar de duplicarlo. Al repetir la preparación en otra instancia limpia, seguir el mismo orden y el mismo JSON. No exportar ni compartir la base de datos local. Para evitar duplicados de temas, buscar primero el título exacto; si ya existe, editarlo o dejarlo intacto.

El formato es una lista de intención reproducible, no un instalador automático. Si posteriormente se implementa un comando de importación, deberá validar contra el esquema, resolver identificadores usando servicios/API de phpBB, hacer operaciones idempotentes y mantener cambios reversibles.
