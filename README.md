# Shkolla — Student Management System

A web application for managing student records, built with PHP and MySQL.

Shkolla lets a school keep track of its students: who is enrolled, which class
they are in, and whether they are active or graduated. Staff sign in with their
own accounts, and every change is recorded so it is always clear who did what.

---

## What it does

**Manage students.** Add, view, edit, and remove student records. Each student
has a name, age, email, class, and status (active, inactive, or graduated).

**Find records quickly.** Search by name or email, filter by class or status,
sort by any column, and page through results ten at a time.

**Control access.** Users sign in with their own account. Administrators can
delete records and review the history; regular users can add and edit.

**See the whole picture.** A dashboard shows how many students are enrolled,
how many have graduated, the average age, and who was added recently.

**Track every change.** An audit log records each create, edit, delete, and
login, together with the user and the time it happened.

**Connect other tools.** A JSON API exposes the same data so other programs can
read or update it.

---

## Screens

| Screen | Purpose |
|--------|---------|
| **Studentet** | The main list, with search, filters, sorting, and pagination |
| **Paneli** | Dashboard with statistics and the most recent students |
| **Shto / Edito** | Forms for adding and editing a student |
| **Historiku** | Audit log of every action (administrators only) |
| **Profili** | Account details and password change |
| **Hyrje / Regjistrohu** | Login and registration |

The interface is in Albanian. It adapts to phone screens: the navigation
collapses into a menu and tables restack as cards.

---

## Built with

| Layer | Technology |
|-------|-----------|
| Language | PHP 8.1+ (developed on 8.3) |
| Database | MySQL 8.0+ / MariaDB 10.4+ |
| Database access | MySQLi with prepared statements |
| Frontend | Server-rendered HTML and hand-written CSS |
| Configuration | Environment variables via a `.env` file |

No frameworks and no build step. The project uses plain PHP so that every part
of it is readable, which also means it runs anywhere PHP and MySQL are
available — including a standard XAMPP install.

---

## How it is organised

The project separates configuration, data access, and pages, so no page
contains raw SQL and no logic is written twice.

```
shkolla/
│
├── index.php              Entry point
│
├── bootstrap.php          Sessions, login checks, CSRF, validation, audit
├── connect-db.php         Database connection
│
├── src/
│   ├── config.php         Reads settings from .env
│   └── students.php       All student queries in one place
│
├── view.php               Student list with search, filters, sorting
├── new.php                Add a student
├── edit.php               Edit a student
├── delete.php             Remove a student
├── _form_fields.php       Form fields shared by add and edit
│
├── login.php              Sign in
├── register.php           Create an account
├── logout.php             Sign out
├── profile.php            Account details and password change
│
├── dashboard.php          Statistics
├── audit.php              History of actions
├── api.php                JSON API
│
├── nav.php                Navigation bar
├── style.css              Styling
│
├── database.sql           Database schema and starting data
└── migrations/            Upgrade script for an existing database
```

**How a page works.** Every page starts by including `bootstrap.php`, which
loads the settings, connects to the database, starts a secure session, and
provides the shared helpers. The page then checks whether the visitor is
allowed in, validates whatever was submitted, and reads or writes data through
the functions in `src/students.php`.

---

## Database design

Three tables, each with the constraints and indexes needed to keep the data
correct and the queries fast.

**players** — the student records. Ages are limited to 5–100 by a database
constraint as well as by the application, so bad data cannot get in through any
route. Email addresses are optional but must be unique. Indexes on name, class,
status, and creation date support the search and sorting features.

**users** — accounts, with a role of either `admin` or `user`. Passwords are
stored as bcrypt hashes, never as text. Usernames are unique.

**audit_log** — a record of every action, linked to the user who performed it.
If an account is later removed, its history is kept and the link is simply
cleared.

Both tables track when each row was created and last updated.

---

## Security

Security was treated as a requirement throughout rather than something added at
the end.

**Protecting the database.** Every query that includes user input uses a
prepared statement, so input is never treated as SQL. Sorting is restricted to
an approved list of columns rather than accepting a column name from the URL.

**Protecting the page.** All output is escaped before it reaches the browser,
so a student name containing HTML is displayed as text and never executed.

**Protecting the user.** Passwords are hashed with bcrypt. Forms that change
data carry a CSRF token, so another site cannot submit them on the user's
behalf. Actions that change data require POST, so a link or image cannot
trigger one.

**Protecting the session.** Session cookies are HttpOnly and SameSite, and use
the Secure flag over HTTPS. The session identifier is regenerated at login and
after a password change. Sessions expire after thirty minutes of inactivity,
and five failed login attempts trigger a temporary lockout.

**Protecting the configuration.** Database credentials and the API key live in
a `.env` file that is excluded from version control and blocked from web
access. Errors are written to the server log; visitors see only a short,
generic message with no technical detail.

---

## Validation

Every rule is enforced on the server. The browser's `required` and `min`/`max`
attributes make the form easier to use, but nothing relies on them.

| Field | Rule |
|-------|------|
| First and last name | Required, up to 100 characters |
| Age | Whole number between 5 and 100 |
| Email | Optional; valid format, not used by another student |
| Class | Optional, up to 50 characters |
| Status | Active, inactive, or graduated |
| Username | 3–50 characters: letters, numbers, `.`, `-`, `_` |
| Password | At least 8 characters, including a letter and a number |

When something is wrong, the message appears next to the field it refers to,
and whatever was already typed is kept.

---

## JSON API

The same data is available to other programs. Reading is open; anything that
changes data requires an API key sent in the `X-API-Key` header.

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api.php` | List students |
| `GET` | `/api.php?id=1` | A single student |
| `POST` | `/api.php` | Add a student |
| `PUT` | `/api.php?id=1` | Replace a student |
| `PATCH` | `/api.php?id=1` | Update selected fields |
| `DELETE` | `/api.php?id=1` | Remove a student |

The list endpoint accepts `q`, `status`, `class`, `sort`, `dir`, `page`, and
`per_page`, and returns pagination details alongside the results.

```bash
curl "http://localhost:8000/api.php?q=ana&status=active&sort=lastname&dir=ASC"
```

```bash
curl -X POST http://localhost:8000/api.php \
  -H "Content-Type: application/json" \
  -H "X-API-Key: your-key-here" \
  -d '{"firstname":"Arta","lastname":"Hoxha","age":16,"class":"9A"}'
```

Responses use the appropriate status code: `200` for success, `201` when
something is created, `400` for a malformed request, `401` for a bad key, `404`
when a record does not exist, `422` when validation fails, and `500` for an
unexpected error.

---

## Running the project

**You will need** PHP 8.1 or newer with the `mysqli` and `mbstring` extensions,
and MySQL 8.0+ or MariaDB 10.4+. A standard XAMPP installation includes
everything.

**1. Create the database.**

```bash
mysql -u root -p < database.sql
```

In phpMyAdmin: **Import → choose `database.sql` → Go**.

**2. Set up the configuration.**

```bash
cp .env.example .env
```

Open `.env` and fill in the database details:

```ini
APP_ENV=production
DB_HOST=localhost
DB_NAME=crud
DB_USER=root
DB_PASS=
API_KEY=
APP_ORIGIN=http://localhost:8000
```

For the API, generate a key with:

```bash
php -r "echo bin2hex(random_bytes(32));"
```

**3. Start the application.**

```bash
php -S localhost:8000
```

Then open <http://localhost:8000>. With XAMPP, place the folder in `htdocs`,
start Apache and MySQL, and visit `http://localhost/shkolla`.

**Signing in.**

| Username | Password | Role |
|----------|----------|------|
| `admin` | `Admin123!` | Administrator |

Change this password after the first login, from the profile page. Accounts
created through the registration form are always regular users; only an
administrator can grant the admin role.

**Already have data?** Run `migrations/001_upgrade_from_original.sql` instead
of `database.sql`. It adds the new columns and tables while keeping existing
records. Back up first with `mysqldump -u root -p crud > backup.sql`.

---

## Design decisions

**Plain PHP over a framework.** A framework would have provided routing and an
ORM, but it would also have hidden how requests, sessions, and queries actually
work. Writing those directly made the project a better exercise and keeps the
code approachable.

**A separate data layer.** All student queries live in `src/students.php`
rather than being spread across pages. Each query is written once, pages stay
readable, and adding a feature such as filtering means changing one file.

**Validation returned as a list of errors.** Instead of stopping at the first
problem, validation collects every error keyed by field name. The form can then
show each message beside the field it concerns, which is far more helpful than
a single generic warning.

**Rules enforced in two places.** The age limit exists in the application and
again as a database constraint. Duplicating it is deliberate: the application
gives a clear message, and the database guarantees the rule holds even if data
arrives another way.

**Configuration outside the code.** Credentials come from environment
variables, so the same code runs unchanged on a laptop and on a server, and no
password is ever committed.

---

## Possible extensions

- Automated tests covering validation, authentication, and the API
- An administration screen for managing user accounts and roles
- Password reset by email
- Exporting the student list to CSV or PDF
- Attendance and grade records linked to each student
- Versioning and rate limiting for the API
