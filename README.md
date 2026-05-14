# HRManager — Leave Management System

A web-based HR platform built with **Laravel 13** and **Filament 5** for managing employee vacations, holiday moves, and team absences. Designed for small-to-medium teams that need a simple but complete leave workflow with approval chains.

## Features

- **Dual-panel interface** — a full admin panel (`/admin`) and a self-service employee portal (`/employee`)
- **Vacation requests** — employees submit requests; supervisors approve, reject, or request more info
- **Holiday move requests** — employees can reschedule movable public holidays to alternative dates
- **Approval workflow** — supervisor hierarchy with CEO fallback; pending queues visible on dashboards
- **Vacation periods** — configurable days-per-year allocation per employee, tracked by anniversary year
- **Business-day calculation** — end dates computed excluding weekends, fixed holidays, and approved holiday moves
- **Conflict detection** — overlapping requests and insufficient balance caught at submission time
- **Dashboard widgets** — today's absences, upcoming absences, pending approvals, personal event calendar, and recent activity
- **In-app notifications** — database-backed notifications for status changes and planning reminders
- **Role-based access** — three roles (Admin, Supervisor, Employee) controlling panel and action visibility

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Admin UI | Filament 5.6 |
| Frontend | Vite, Tailwind CSS 4 |
| Database | SQLite (dev/test) — configurable for production |
| Testing | PHPUnit 12.5 |

---

## Installation

### Requirements

- PHP 8.3+
- Composer
- Node.js 18+ and npm

### Steps

```bash
# 1. Clone the repository
git clone <repo-url> hrmanager
cd hrmanager

# 2. Install all dependencies, copy .env, generate key, run migrations and build assets
composer setup
```

The `composer setup` command handles everything in one step. If you prefer to run the steps manually:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
```

### Start the development server

```bash
composer dev
```

This starts the Laravel server, queue listener, log tail, and Vite simultaneously.

Then open [http://localhost:8000](http://localhost:8000) in your browser.

---

## Demo Accounts

After running `migrate --seed`, the following accounts are ready to use:

| Name | Email | Password | Role | Access |
|---|---|---|---|---|
| Alex Rivera | `admin@example.com` | `password` | Admin | `/admin` + `/employee` |
| Sarah Mitchell | `sarah@example.com` | `password` | Supervisor | `/admin` + `/employee` |
| James Parker | `james@example.com` | `password` | Employee | `/employee` |
| Emily Chen | `emily@example.com` | `password` | Employee | `/employee` |
| Michael Torres | `michael@example.com` | `password` | Employee | `/employee` |
| Anna Kowalski | `anna@example.com` | `password` | Employee | `/employee` |

The demo data includes vacation requests in all statuses (Pending, Approved, Rejected, Taken, Cancelled), holiday move requests, active vacation periods, and a full team hierarchy (Sarah manages all employees; Alex is the CEO).

---

## Running Tests

```bash
composer test
```

To run a single test or filter by name:

```bash
php artisan config:clear && ./vendor/bin/phpunit --filter TestName
```

## Code Style

```bash
./vendor/bin/pint
```

---

## Configuration

Key environment variables in `.env`:

| Variable | Default | Description |
|---|---|---|
| `DB_CONNECTION` | `sqlite` | Database driver |
| `HOLIDAYS_COUNTRY` | `US` | Country code for public holiday seeding ([supported codes](https://date.nager.at/)) |
| `MAIL_*` | SMTP | Mail settings for notifications |
| `QUEUE_CONNECTION` | `database` | Queue driver (`sync` disables queuing) |
