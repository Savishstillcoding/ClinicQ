# ClinicQ: Online Queueing and Patient Appointment System

Patients book consultations and get a queue number from home. Staff run a live queue
(call next, skip, recall, done, reschedule), and a public **Now Serving** board updates by itself.

Final project for IT-119 Web Systems, Leyte Normal University.

**Stack:** Laravel 13 (PHP 8.3+), Blade, plain CSS/JS (no build step), MySQL.

---

## Setup A: Laragon (Windows)

1. Clone the project into `C:\laragon\www\ClinicQ`.
2. Open the Laragon terminal in that folder:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Create two databases in HeidiSQL (Laragon → Database): **`clinicq`** and **`clinicq_test`**
   (charset `utf8mb4`, collation `utf8mb4_unicode_ci`).
   `.env.example` already uses Laragon's defaults (`root`, no password).
4. Set up the tables and demo accounts:
   ```
   php artisan migrate --seed
   ```
5. Right-click Laragon → **Reload** (so it creates `clinicq.test`), then open **http://clinicq.test**.
6. Run the tests:
   ```
   php artisan test
   ```

## Setup B: Docker (Fedora / Linux)

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan test
```

| What | Where |
|---|---|
| App | http://localhost:8080 |
| phpMyAdmin | http://localhost:8082 (user `clinicq`, password `secret`) |
| MySQL from your host | `127.0.0.1:3307` |

`docker-compose.yml` overrides the `DB_*` values from `.env`, so the **same `.env` works in both setups**.
The `clinicq_test` database is created automatically the first time MySQL starts
(`docker/mysql/init/`). If your MySQL volume is older than that, run
`docker compose down -v` once to recreate it (this deletes your local dev data).

Stop everything: `docker compose down`.

## Demo accounts (local only)

Created by `php artisan migrate --seed`. All passwords are `password`.

| Role | Email |
|---|---|
| Admin | admin@clinicq.test |
| Staff | staff@clinicq.test |
| Patient | patient@clinicq.test |

The seeder skips these in production.

## Tests

Feature tests run on MySQL in the separate `clinicq_test` database, never on your dev data.
`tests/TestCase.php` refuses to run if the database name does not end in `_test`.

## Live site

Render (Docker, free) + TiDB Cloud (MySQL-compatible, free). Set up in Milestone 2.
