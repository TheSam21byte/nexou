# Políticas de comunidad y matriz de permisos

Estas reglas se configuran con las ACL de phpBB en el ACP. Los roles indicados son plantillas nativas de phpBB; aplícalas por foro y comprueba el resultado con **Permisos → Probar permisos de usuario**. La ACL efectiva depende de la combinación de grupos, por lo que se deben evitar permisos de moderación o administración heredados accidentalmente.

## Roles y acceso recomendado

| Actor / grupo | Lectura | Publicar y responder | Editar/eliminar | Moderar | Administrar |
| --- | --- | --- | --- | --- | --- |
| Visitante | Foros públicos: sí | No | No | No | No |
| Usuario registrado | Sí | Sí, excepto espacios restringidos | Solo mensajes propios conforme a las opciones phpBB | No | No |
| Estudiantes NexoU | Igual que usuario registrado; acceso a espacios de grupo si se crean | Sí | Solo contenido propio | No | No |
| Moderadores de comunidad | Sí | Sí | En foros asignados | Sí, únicamente foros asignados | No |
| Equipo administrador | Sí | Sí | Sí | Sí | ACP, grupos, foros y ACL |

Usar los roles phpBB `ROLE_USER_STANDARD`, `ROLE_MOD_FULL` y `ROLE_ADMIN_STANDARD` como punto de partida, revisando cada permiso antes de asignarlo. No dar rol administrador a moderadores. Mantener por defecto lectura pública y escritura para usuarios registrados en las categorías iniciales. Los foros que contengan datos o conversaciones privadas deben tener acceso explícito limitado; no se presupone que el nombre de una categoría cree privacidad.

## Configuración en ACP

1. Crear categorías y foros desde **ACP → Foros → Administrar foros** siguiendo [el seed versionado](../seed/README.md).
2. Crear los grupos desde **Usuarios y grupos → Administrar grupos** y asignar los roles en **Permisos → Permisos de grupos de foros**.
3. Para cada categoría y foro, aplicar `FORUM_STANDARD` al grupo de usuarios registrados/estudiantes, `FORUM_MOD_FULL` a moderadores solo donde fueron asignados y reservar `FORUM_ADMIN` para administradores. En los foros públicos, permitir a visitantes leer y denegar crear temas/responder.
4. Mantener activas las funciones nativas de temas, respuestas, búsqueda, suscripción y notificaciones. Permitir adjuntos solo con límites de tamaño y extensiones establecidos por el administrador del sitio.
5. Verificar con **Probar permisos de usuario** para visitante, usuario registrado, estudiante, moderador de un foro asignado y moderador fuera de su asignación. Confirmar que el último no puede moderar.

## Perfiles y privacidad

Los campos de universidad, tipo, región, área y etapa son opcionales. Mostrar solo la información que el usuario decida proporcionar. Declarar una universidad no verifica identidad, matrícula ni afiliación y no representa respaldo institucional. No solicitar documentos de identidad, códigos de estudiante, domicilio, teléfono ni credenciales. Los usuarios pueden editar o retirar esos datos desde su perfil.

## Convivencia y moderación

- Tratar a las personas con respeto; debatir ideas sin acoso, insultos, discriminación, amenazas ni hostigamiento.
- No publicar datos personales propios o ajenos, capturas privadas, credenciales ni información que permita localizar a otra persona.
- Compartir materiales solo cuando se tenga permiso. Citar autor y fuente; no publicar libros, exámenes filtrados, respuestas de evaluaciones activas ni contenido protegido sin autorización.
- Indicar fuente y fecha en becas, empleos y convocatorias. No presentar rumores como información oficial ni publicar ofertas engañosas.
- Mantener cada tema en el foro pertinente. No hacer spam, publicidad repetitiva, suplantación ni manipular encuestas.
- Reportar contenido con la función nativa de phpBB. Moderadores revisan reportes, ocultan o editan contenido según reglas y registran el motivo en la nota de moderación cuando corresponda.
- Aplicar medidas graduales: aviso, edición/ocultamiento, restricción temporal y escalamiento a administradores ante reincidencia o riesgo. Para amenazas creíbles o exposición de datos, retirar visibilidad y escalar de inmediato.

Las cuentas y publicaciones del seed son ficticias y solo para entornos de demostración. Antes de una demostración, cambiar contraseñas locales, no habilitar correo saliente con `.invalid` y borrar los datos mediante ACP si la instancia se reutiliza. Esta documentación describe configuración; la matriz debe quedar aplicada y comprobada en cada instancia mediante ACP, pues los permisos no se versionan en una base de datos compartida.
