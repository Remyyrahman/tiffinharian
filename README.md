# Tiffin Harian

Enterprise-style customer website and operations admin for Tiffin Harian, built with Laravel 10, Filament 3 and MariaDB.

## Features

- Editorial customer landing page with structured packages, delivery zones and weekly menus
- Order intake form that records a pending order before redirecting to WhatsApp
- Optional WhatsApp Cloud API notification to admin after every saved order
- GPS/map picker for customer delivery locations using browser geolocation or a draggable pin
- Filament admin for packages, menu days, delivery zones, orders, payments, tiffin containers and movements
- Delivery route planner that sequences confirmed/active orders by nearest GPS location and opens the route in Google Maps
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

## WhatsApp admin notifications

Set these environment values to enable automatic admin notifications through Meta WhatsApp Cloud API:

```bash
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_ADMIN_NUMBER=60107126726
WHATSAPP_API_VERSION=v21.0
```

For reliable business-initiated notifications outside the 24-hour customer service window, create an approved WhatsApp message template with four body variables — order number, customer name, package name and total — then set:

```bash
WHATSAPP_ADMIN_TEMPLATE=your_template_name
WHATSAPP_ADMIN_TEMPLATE_LANGUAGE=en
```

Without these values, customer orders are still saved and the customer-facing WhatsApp redirect continues to work. Notifications are dispatched as Laravel queue jobs; run a queue worker in production if `QUEUE_CONNECTION` is not `sync`.

## Tests

```bash
php artisan test
```
