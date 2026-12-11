# Seguridad, cuentas y roles

## Cuentas
- No hay registro público. Las cuentas las crea un **administrador general** (con contraseña temporal que debe cambiarse al entrar, o por invitación por correo: la persona elige su contraseña con un enlace).
- Contraseñas: mínimo 12 caracteres con letras y números. Inicio de sesión limitado a 5 intentos por usuario+IP.
- Se entra con **nombre de usuario o correo**; los miembros de una biblioteca se añaden por nombre de usuario.
- Cada usuario elige su idioma (es/en) en el perfil.

## TOTP obligatorio
- Tras la contraseña, toda cuenta debe configurar TOTP (app de autenticación) antes de usar nada más. El secreto se guarda **cifrado** y los códigos no se pueden reutilizar.
- 10 **códigos de recuperación** de un solo uso (se guardan como hash; se muestran una vez; el usuario puede regenerarlos confirmando su contraseña).
- **Restablecimiento administrativo**: un administrador general (no sobre su propia cuenta) introduce su contraseña y un motivo obligatorio; se borran secreto y códigos y la persona debe reconfigurar al entrar. Queda en la auditoría con el motivo.
- Ajuste opcional «Exigir TOTP también a lectores» (activado por defecto = obligatorio para todos). Desactivarlo solo exime a quienes son únicamente lectores.

## Roles
| Rol | Alcance |
|---|---|
| Administrador general | Cuentas, bibliotecas (crear/borrar), ajustes, auditoría, papelera, restablecer TOTP. **No ve el catálogo** de una biblioteca si no es miembro (sí puede gestionar sus miembros para nombrar al primer administrador). |
| Administrador de biblioteca | Miembros (cuentas ya existentes) y catálogo de su biblioteca. Siempre queda al menos uno. |
| Editor | Mantiene el catálogo. |
| Lector | Consulta. |

Se protege al **último administrador general** (no se puede desactivar, degradar ni borrar).

## Auditoría y papelera
- `audit_logs` registra inicios de sesión (y fallos), TOTP, cambios de cuentas, bibliotecas, miembros, ajustes e instalación. Nunca se guardan contraseñas, secretos ni códigos. Los administradores generales la ven en «Auditoría»; los administradores de biblioteca, la de su biblioteca.
- Usuarios y bibliotecas eliminados van a la **papelera** (`SoftDeletes`) y se restauran desde «Papelera». No hay purga automática.

## Otras medidas
Cabeceras de seguridad y CSP estricta (sin scripts ni estilos en línea), cookies de sesión seguras en producción, protección CSRF, SMTP guardado con la contraseña cifrada, `.env` fuera de `public/`.
