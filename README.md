# Inventory Management System

Laravel 13 port of the original IMS app. Local development uses SQLite.

## Requirements

- PHP 8.3+ (tested on PHP 8.5) with the `pdo_sqlite` extension
- Composer 2

## Run locally

```bash
composer install
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000 and log in:

- Admin: `admin@mail.com` / `password123!`
- Staff: `staff@mail.com` / `password123!`

No `npm install` or asset build is required; the compiled AdminLTE assets are in `public/`.

## Notes

- Database: `database/database.sqlite` (config: `DB_CONNECTION=sqlite` in `.env`).
- The old front-end build pipeline (Laravel Mix 2) was not ported; views use the prebuilt files in `public/`. Rebuilding those assets would need the original front-end sources.
- For a clean database at any time: `php artisan migrate:fresh --seed`.
