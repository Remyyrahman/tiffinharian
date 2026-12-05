# Tiffin Harian

Enterprise-style customer website and operations admin for Tiffin Harian, built with Laravel 10, Filament 3 and MariaDB.

## Features

- Editorial customer landing page with structured packages, delivery zones and weekly menus
- Order intake form that records a pending order before redirecting to WhatsApp
- Filament admin for packages, menu days, delivery zones, orders, payments, tiffin containers and movements
- Tiffin inventory tracking with container status and movement history
- MariaDB-ready configuration with seeded demo data

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d mariadb
php artisan migrate:fresh --seed
php artisan serve
```

Open `http://localhost:8000` for the customer site and `http://localhost:8000/admin` for Filament.

Seeded admin login:

- Email: `admin@tiffinharian.test`
- Password: `password`

## Tests

```bash
php artisan test
```
