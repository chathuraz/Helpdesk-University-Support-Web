# University Helpdesk

A Laravel 13 university support helpdesk where students can submit and track support requests without an account, and staff can manage tickets and post replies from an admin dashboard.

- **Student portal (`/`)**: Submit tickets and track status/comments using a ticket reference and requester email.
- **Staff dashboard (`/admin`)**: Session-authenticated interface for viewing stats, filtering/updating/deleting tickets, and adding comments.
- **REST API (`/api/v1`)**: Consumed by the browser UI. Static assets are served directly from `public/css/helpdesk.css` and `public/js/` (`api-client.js`, `helpdesk.js`, `admin.js`), so Vite is not required to run the app.

## Requirements

- **PHP 8.3+** with standard Laravel extensions including `pdo_mysql`
- **Composer**
- **MySQL** (or MariaDB) reachable at `127.0.0.1:3306`
- **Node.js is not required** to run the helpdesk or admin UI

## Local Setup

Sessions, cache, and queues are configured to use MySQL (`.env.example`), so the database must exist and migrations must run before logging in.

Run the following steps from the project root (PowerShell):

1. Install PHP dependencies:

   ```powershell
   composer install
   ```

2. Create the environment file:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Generate the application key:

   ```powershell
   php artisan key:generate
   ```

4. Create the MySQL database (`university_helpdesk` by default) and update `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` if your local MySQL credentials differ from the defaults (`root` with an empty password).

5. Run database migrations:

   ```powershell
   php artisan migrate
   ```

6. Seed the local administrator account and sample tickets:

   ```powershell
   php artisan db:seed
   ```

> **Note:** `composer run setup` also runs `composer install`, copies `.env`, generates the app key, and migrates, but it requires the MySQL database to exist beforehand and also runs `npm install` / `npm run build` (which this UI does not need).

## Running the Application

Start the local development server:

```powershell
php artisan serve
```

- **Student portal**: `http://localhost:8000`
- **Staff login**: `http://localhost:8000/admin/login`
- **Health check**: `http://localhost:8000/up`

No queue worker or external mail server is required for local development (`MAIL_MAILER=log`, and ticket workflows do not dispatch background jobs).

## Default Local Staff Account

Seeding (`database/seeders/AdminUserSeeder.php`) creates a local development administrator account:

- **Username**: `admin`
- **Password**: `456@admin`

Change these credentials before deploying to any shared or production environment.

## Trying a Seeded Ticket

After running `php artisan db:seed` on a fresh database, you can test ticket tracking on the student portal using the first seeded ticket:

- **Ticket number**: `UHD-00001`
- **Email**: `aisha.rahman@example.com`

Tracking requires both the ticket reference (`UHD-` followed by the ticket ID) and the matching requester email address.

## Running Tests

The test suite uses an in-memory SQLite database configured in `phpunit.xml` and does not require MySQL:

```powershell
php artisan test
```

(Or `composer test`.)

## API Reference

A Postman collection is included at `University-Helpdesk.postman_collection.json`.

- **Public endpoints**:
  - `POST /api/v1/tickets` — submit a new ticket
  - `GET /api/v1/tickets/track` — track a ticket by reference and email
- **Staff endpoints** (require an authenticated admin session cookie and CSRF token):
  - `GET /api/v1/tickets/stats`
  - `GET /api/v1/tickets`, `GET /api/v1/tickets/{ticket}`, `PUT/PATCH /api/v1/tickets/{ticket}`, `DELETE /api/v1/tickets/{ticket}`
  - `GET /api/v1/tickets/{ticket}/comments`, `POST /api/v1/tickets/{ticket}/comments`
