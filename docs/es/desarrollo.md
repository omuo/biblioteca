# Desarrollo

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan test          # usa SQLite en memoria
```

## Modelo de datos (fase 1)
`users` (rol global `is_super_admin`, idioma, TOTP cifrado, soft delete) · `recovery_codes` · `libraries` (soft delete) · `library_user` (rol por biblioteca: `admin|editor|reader`) · `audit_logs` · `settings` (clave/valor: SMTP, TOTP lectores) · `password_reset_tokens`.

## Cómo encaja la fase 2 (catálogo)
- `libraries` es la **clave de inquilino**: obras, ediciones, ejemplares, ubicaciones, categorías… llevarán `library_id` y se consultarán siempre acotadas por la biblioteca del usuario.
- Permisos ya definidos como `Gate`: `view-library`, `edit-catalog` (admin/editor), `manage-library`. Los controladores del catálogo solo deben autorizar con ellos.
- Los modelos nuevos usarán `SoftDeletes` (papelera) y `App\Support\Audit::log()` para las acciones relevantes.
- Idioma de las vistas: claves en `lang/{es,en}/app.php`.
- Sin Node: CSS en `public/css/app.css`; sin JS por ahora (la CSP lo bloquea salvo ficheros propios; el escáner de ISBN tendrá su script en `public/js`).

## Pendiente / decisiones abiertas
- Licencia (no comercial) por decidir; no hay fichero `LICENSE`.
- Datos de ejemplo ficticios opcionales: se añadirán con el catálogo.
