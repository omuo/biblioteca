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

## Modelo de datos (fase 2, catálogo)
`works` (obra) → `editions` (edición, ISBN-13 normalizado, portada en `storage/app/private/covers/{library_id}`) → `copies` (ejemplar, con `location_id`). Además `people` + `contributions` (colaboradores con función), `categories`, `tags`, `category_work`, `tag_work` y `locations` (jerarquía con `parent_id`). Todas llevan `library_id`; las rutas `/bibliotecas/{library}/…` usan `scopeBindings()` para que un registro de otra biblioteca dé 404. Las obras, ediciones y ejemplares usan papelera (`/bibliotecas/{library}/papelera`). Las portadas se sirven por una ruta autenticada, no desde `public/`.

Importación por ISBN: `ImportController` + `App\Support\IsbnLookup` (Google Books, luego Open Library; clave opcional `GOOGLE_BOOKS_API_KEY`); escáner en `public/js/scan.js`. Exportación: `App\Support\CatalogExport` (ZIP de CSV UTF-8 con BOM). Datos ficticios: `php artisan biblioteca:demo {id_biblioteca}`.

## Modelo de datos (fase 3, préstamos)
`loans` (`copy_id`, prestatario = miembro `borrower_user_id` o nombre libre `borrower_name`, `lent_on`, `due_on`, `returned_on`; abierto = `returned_on` nulo). `copies.availability` pasa a `loaned` al prestar y vuelve a `available` al devolver. Prestar, renovar y devolver: admin y editor; cada miembro ve solo los préstamos propios. Un ejemplar prestado no se puede eliminar.

## Modelo de datos (fase 3, lecturas)
`readings`: una ficha por usuario y obra (`status`: want|reading|read|abandoned, fechas, valoración 1–5, notas). Es privada: solo la ve su dueño, también para lectores. Las notas no se guardan en la auditoría.

## Pendiente / decisiones abiertas
- Licencia (no comercial) por decidir; no hay fichero `LICENSE`.
- BNE como fuente bibliográfica: pendiente de validar su servicio.
