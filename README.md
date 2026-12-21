# Queue Management System

A small queue system for one service center with one counter. Customers take a ticket; staff serve them one at a time.

**Stack:** Laravel (11 or 12) backend, React frontend (Vite), polling every 4 seconds. MySQL or PostgreSQL.

Laravel serves one small Blade page (`resources/views/app.blade.php`) that mounts the React app. Each route (`/`, `/staff/login`, `/staff`) renders that page with a different React screen. The staff login still uses Laravel's normal session authentication.

## Setup

Requirements: PHP 8.2+, Composer, Node.js 20+, MySQL or PostgreSQL.

```bash
composer install
cp .env.example .env
php artisan key:generate

npm install
npm install react react-dom
npm install -D @vitejs/plugin-react vitest jsdom @testing-library/react @testing-library/dom
npm pkg set scripts.test="vitest run"
```

(If you used `install.sh`, the `npm` lines already ran.)

Edit `.env` and set your database (create an empty database first):

```
DB_CONNECTION=mysql        # or pgsql
DB_HOST=127.0.0.1
DB_PORT=3306               # 5432 for pgsql
DB_DATABASE=queue_system
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate --seed
npm run build        # one-off production build of the React app
php artisan serve
```

For development with hot reload, run `npm run dev` in a second terminal instead of `npm run build`.

- Customer page: http://127.0.0.1:8000/
- Staff dashboard: http://127.0.0.1:8000/staff

Run the tests:

```bash
php artisan test     # backend: queue rules, validation, auth (in-memory SQLite, no database setup)
npm test             # frontend: React screens against a mocked API
```

## Staff login

| Email | Password |
|-------|----------|
| staff@example.com | password |

Created by `StaffUserSeeder`. Change it before using this anywhere real.

## How it works

**Customer:** enters a name, gets a ticket number, and sees the status and how many customers are ahead. The page polls every 4 seconds and stops once the ticket is completed or skipped. The ticket is remembered in the browser (`localStorage`), so a page reload keeps it.

**Staff:** logs in, sees waiting / serving / completed / skipped tickets, and can call next, complete, or skip. The dashboard polls every 4 seconds (waiting for each request to finish first, so requests never pile up). A rejected action shows the server's message and keeps it on screen until the next action. An expired session sends staff back to the login page.

### Frontend structure

```
resources/js/
  app.jsx                  mounts the page named in data-page
  pages/CustomerPage.jsx   take a ticket, live status
  pages/StaffLogin.jsx     login form (JSON to /staff/login)
  pages/StaffDashboard.jsx queue controls and lists
  components/              Layout, TicketList
  hooks/usePolling.js      polling loop (no overlapping requests)
  lib/api.js               fetch helper with CSRF token and error handling
resources/css/app.css
tests/js/ui.test.jsx       frontend tests
```

### Queue rules and where they are enforced

| Rule | Enforced by |
|------|-------------|
| Numbers are automatic, sequential, never duplicated | `queue_counters` row per day, locked while a number is taken (`QueueService::issueTicket`). Also `UNIQUE(queue_date, number)`. |
| Only one customer served at a time | App check in `callNext` **and** a database guarantee: `tickets.serving_slot` is `1` while serving, `NULL` otherwise, and is `UNIQUE`. Two staff clicking at the same moment cannot both succeed. |
| Completed / skipped leave the waiting queue | Waiting list is `status = waiting` only. |
| Invalid status changes blocked | `TicketStatus` enum defines the allowed transitions; `QueueService` checks them under a row lock and returns **409 Conflict**. |

Allowed transitions:

```
waiting -> serving      (call next)
waiting -> skipped
serving -> completed
serving -> skipped
completed, skipped      final
```

### Endpoints

Customer (no login):

| Method | URL | Purpose |
|--------|-----|---------|
| POST | `/api/tickets` | Take a ticket (`name`: required, 2-100 chars) |
| GET | `/api/tickets/{public_id}` | Status, people ahead, now serving |

Staff (session login required):

| Method | URL | Purpose |
|--------|-----|---------|
| POST | `/staff/login` | Log in (JSON `email`, `password`); returns `{redirect}` or 422 field errors |
| POST | `/staff/logout` | Log out |
| GET | `/staff/queue` | Queue snapshot |
| POST | `/staff/queue/call-next` | Serve the oldest waiting ticket |
| POST | `/staff/tickets/{id}/complete` | Complete the serving ticket |
| POST | `/staff/tickets/{id}/skip` | Skip a waiting or serving ticket |

Errors: 422 for validation, 401/419 for session problems, 404 for unknown tickets, 409 for queue-rule violations (message shown on the dashboard).

### Database

- `tickets`: id, public_id (uuid, used by customers), queue_date, number, customer_name, status, serving_slot, served_by (staff user), called_at / completed_at / skipped_at, timestamps.
- `queue_counters`: queue_date (primary key), last_number.
- `users`: Laravel default (staff).

## Assumptions

- One center, one counter, so "one serving ticket" is a global rule.
- Ticket numbers restart at 1 each day (app timezone, `APP_TIMEZONE`).
- "Customers ahead" means customers still **waiting** in front of you. The person being served is shown separately as "Now serving".
- Queue order is ticket id order, which matches number order because issuing is serialised by the counter lock.
- Staff may skip a waiting customer (e.g. they left), not only the one being served.
- Customers are identified by an unguessable `public_id` in the API and by browser storage on the page. There is no login, so clearing browser data loses the link to the ticket.
- Waiting/serving tickets from a previous day stay visible on the dashboard until handled. Completed and skipped lists show today only (last 20 each).
- Taking a ticket is rate limited to 10 per minute per IP; login to 5 per minute.

## Unfinished / not done

- WebSockets bonus: **not attempted**. Polling only.
- No way for a customer to cancel their own ticket.
- Nothing stops one person taking several tickets.
- Tests do not simulate truly parallel requests; concurrency safety relies on row locks and the unique constraints described above.
- Not styled beyond basic readability, as requested.
- The React app is a set of small screens chosen by the Laravel route, not a client-side router. This keeps Laravel's own route protection (`auth` middleware) in charge of staff pages.
