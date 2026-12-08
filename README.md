# Mini Store — Vanilla PHP Assignment Project

A tiny online store (browse products, register/login, place an order) written in
**plain PHP 8.4 with no framework**. The whole application is ~600 lines of
source code, organised into a simple layered structure that is easy to walk
through during a code review.

## Why this project is simple to explain

There are only **12 small files** in `src/`, each with one obvious job:

```
public/index.php        Front controller: the ONLY web entry point.
                        Loads config, wires objects together ("composition root"),
                        and routes URLs with a single match() statement.

config/database.php     Reads .env and returns a factory that opens a PDO connection.

src/Model/              Plain data objects (User, Product). No logic beyond fields.
src/Repository/         All SQL lives here. DatabaseRepository talks to MySQL/SQLite
                        via PDO prepared statements; OrderTransactionRepository does
                        the stock-decrement + order-insert inside one DB transaction.
src/Service/            Business rules: AuthService (register/login, password hashing),
                        OrderService (validate stock, compute total, place order),
                        LogNotifier (writes "emails" to a log file instead of sending them).
src/Controller/         HTTP layer: reads request, calls a service, renders a template.
                        AbstractController adds view rendering, CSRF tokens and flash messages.
templates/              Four plain PHP files (layout, home, login, register). Every dynamic
                        value is escaped with e() to prevent XSS.
schema.sql              Tables + a few sample products.
tests/                  PHPUnit unit tests using fakes (no database needed).
```

The request flow for every page is the same three steps, which makes the review
predictable:

```
Browser → public/index.php (router) → Controller → Service → Repository → Database
                                   ← template (HTML) ←
```

Design choices worth mentioning in the review (each fits in one sentence):

- **No framework** — routing is one `match (true)` block; autoloading is Composer PSR-4.
- **Constructor dependency injection** — services receive repositories/interfaces, so tests can substitute fakes (`tests/FakeRepository.php`).
- **SQL injection safety** — 100% prepared statements, never string interpolation.
- **XSS safety** — all template output goes through `e()` (`htmlspecialchars`).
- **Password safety** — `password_hash()` / `password_verify()` (bcrypt), plaintext is never stored.
- **CSRF protection** — session token checked with `hash_equals()` on every POST form.
- **Money as integer cents** — no floating-point rounding bugs.
- **Stock integrity** — order + stock decrement run in a single transaction with `SELECT ... FOR UPDATE`.

## Requirements

- PHP **>= 8.4** with the `pdo` extension (`pdo_mysql` for MySQL, or `pdo_sqlite` for the zero-setup option)
- [Composer](https://getcomposer.org)
- MySQL 8 (or SQLite — see below)

## How to run it

### 1. Install dependencies

```bash
composer install
```

### 2. Configure the database

```bash
cp .env.example .env      # then edit DB credentials
```

Create the schema (run as an admin user, it also creates a least-privilege app user):

```bash
mysql -u root -p < schema.sql
```

### 3. Start the built-in PHP server

```bash
php -S 127.0.0.1:8080 -t public
```

Open **http://127.0.0.1:8080** — register a user, log in, and place an order.

### Zero-setup alternative (SQLite)

If you don't want to install MySQL, point `.env` at SQLite instead:

```bash
DB_DSN=sqlite:/absolute/path/to/var/store.sqlite
```

Then load the schema adapted for SQLite (same tables; drop the MySQL-only
`ENGINE`/`AUTO_INCREMENT` clauses) or use it purely for demos/tests.

## Running the tests & quality checks

```bash
composer test        # PHPUnit unit tests (use fakes, no real DB required)
composer stan        # PHPStan static analysis
composer cs-check    # PSR-12 code style check
composer check       # everything above + composer validate + dependency audit
```

All of these also run automatically on every push via GitHub Actions
(`.github/workflows/ci.yml`).

## Project layout

```
public/          web root (index.php front controller)
config/          environment / database configuration
src/             application code (Model, Repository, Service, Controller)
templates/       HTML views
tests/           PHPUnit tests + fakes
schema.sql       MySQL schema and seed data
.env.example     template for local configuration (.env is git-ignored)
var/             runtime logs (app.log) — git-ignored
```
