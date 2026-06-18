# MAHE'S SERVICES Website

Static Bootstrap/PHP service website with a lightweight backend for bookings, contact messages, service catalog data, and an operations dashboard.

## Main Pages

- `index.html` - public home page
- `booking.html` - service booking hub
- `contact.html` - contact and quote form
- `admin/index.php` - operations dashboard for bookings, messages, and services

## Backend

Form submissions post to `forms/contact.php`.

- Contact requests are stored in `data/messages.json.php`
- Booking requests are stored in `data/bookings.json.php`
- Stored JSON files begin with a PHP guard so they cannot be read directly when PHP is enabled
- `data/.htaccess` also blocks direct access on Apache hosting

The endpoint returns `OK` on success to stay compatible with the existing BootstrapMade form JavaScript.

## Environment

Copy `.env.example` settings into `.env` and fill in the values you need:

```env
GEMINI_API_KEY=
ADMIN_PASSWORD=
MAHE_NOTIFY_EMAIL=dispatch@mahesservices.com
```

Notes:

- `ADMIN_PASSWORD` protects `admin/index.php` on production hosting.
- When `ADMIN_PASSWORD` is empty, the dashboard is only unlocked for localhost.
- `ADMIN_PASSWORD_HASH` is also supported if you prefer a PHP `password_hash()` value.
- `MAHE_NOTIFY_EMAIL` is optional. If set and PHP `mail()` is available, the backend sends a notification after saving a record.
- The Gemini chat endpoint supports the current legacy `.env` style where the first line is only the API key, but `GEMINI_API_KEY=value` is recommended.

## Local Run

Use PHP's built-in server from the project root:

```powershell
php -S 127.0.0.1:8000
```

For accurate 404 handling while previewing locally, use the included router:

```powershell
php -S 127.0.0.1:8000 router.php
```

Then open:

- Website: `http://127.0.0.1:8000/index.html`
- Booking hub: `http://127.0.0.1:8000/booking.html`
- Dashboard: `http://127.0.0.1:8000/admin/`

## Service Catalog

The booking backend reads service names, base prices, and service pages from `includes/services.php`. Update that file when adding or changing services so the dashboard and backend stay aligned.
