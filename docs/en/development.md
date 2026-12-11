# Development

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan test          # uses in-memory SQLite
```

## Data model (phase 1)
`users` (global `is_super_admin` flag, locale, encrypted TOTP, soft delete) · `recovery_codes` · `libraries` (soft delete) · `library_user` (per-library role: `admin|editor|reader`) · `audit_logs` · `settings` (key/value: SMTP, TOTP for readers) · `password_reset_tokens`.

## How phase 2 (catalogue) fits
- `libraries` is the **tenant key**: works, editions, copies, locations, categories… will carry `library_id` and always be queried scoped to the user's library.
- Permissions are already defined as Gates: `view-library`, `edit-catalog` (admin/editor), `manage-library`. Catalogue controllers only need to authorize with them.
- New models will use `SoftDeletes` (trash) and `App\Support\Audit::log()` for relevant actions.
- View strings live in `lang/{es,en}/app.php`.
- No Node: CSS in `public/css/app.css`; no JS yet (the CSP blocks inline scripts; the ISBN scanner will ship its own file under `public/js`).

## Open items
- The (non-commercial) licence is undecided; there is no `LICENSE` file.
- Optional fictitious sample data will be added with the catalogue.
