# Review Report

## Project summary

A PHP + MySQL student management application with user accounts, CRUD
operations, and a JSON API. The version I received had already been through one
hardening pass: it had prepared statements, bcrypt password hashing, CSRF
tokens, POST-only delete and logout, session regeneration on login, and API key
protection on writes. Those were in good shape and I kept them.

This pass focused on what that earlier review left behind: a set of logic bugs,
missing authorization, error handling that leaked internals, a thin database
schema, and the feature list that had been written up as "recommended next
steps" but never built.

### How this was verified

I installed PHP 8.3.6 and MariaDB 10.11.14 in the container, imported the
schema, ran the original application on PHP's built-in server, and drove it
with a scripted HTTP client covering registration, login, session handling,
CRUD, pagination, validation boundaries, the API, and injection payloads. The
bugs below were reproduced against the running application, not inferred from
reading the code.

After rewriting, I re-ran the schema import, linted every PHP file, verified the
migration against a copy of the original schema seeded with out-of-range data,
and smoke-tested every page plus the login and create flows.

**What I did not do:** the automated test suite was dropped at your request, so
there is no `tests/` directory and no PHPUnit run. Everything below was checked
by hand with `curl` and direct database queries.

---

## Bugs found

| # | Issue | Evidence |
|---|-------|----------|
| 1 | **Editing a non-existent student reported success.** `edit.php` ran the `UPDATE` without checking the row existed; MySQL reports zero affected rows, which the code ignored. Posting `id=999999` produced "Studenti u perditesua me sukses." | Reproduced: success flash shown for an ID with no matching row |
| 2 | **Raw error text with HTTP 200.** `edit.php` responded to a bad or missing ID with `echo 'Error: ...'; exit;` — an unstyled bare string, and a `200 OK` status for what was really a `400` or `404`. | `edit.php?id=abc` → `200`, body `Error: ID i pavlefshëm.` |
| 3 | **API returned numbers as JSON strings.** MySQLi returns every column as text, and nothing cast them back, so `id` and `age` serialized as `"1"` and `"14"` instead of `1` and `14`. Any typed client consuming this breaks. | `GET /api.php` → `{"id":"1",...,"age":"14"}` |
| 4 | **Age accepted padded and signed input.** `FILTER_VALIDATE_INT` accepts `" 20 "` and `"+20"`, so these passed validation and were silently stored. | Both accepted; `20.9`, `1e3`, `0x14` correctly rejected |
| 5 | **Unescaped output in `register.php`.** The success message was echoed with `<?= $success ?>` rather than through `e()`. It only ever held a fixed string, so it was not exploitable, but it is the one output path that bypassed escaping. | Line 71 of the original |
| 6 | **No authorization on delete.** Every logged-in user could delete any student. The application had authentication but no roles, so there was no permission layer at all. | Any account could delete |
| 7 | **Sessions never expired.** No idle timeout existed; a session stayed valid indefinitely. | No timeout logic anywhere in the codebase |
| 8 | **No lockout on repeated failed logins.** Unlimited password guessing was possible. | No attempt counter |
| 9 | **Conflicting SQL files.** `players.sql` and `users.sql` were phpMyAdmin dumps that overlapped `database.sql` and disagreed with it — different seed rows, and tables without `AUTO_INCREMENT` until a trailing `ALTER`. Importing the wrong pair produced a broken schema. | Three files, two definitions per table |
| 10 | **Two list pages had duplicated markup.** `view.php` and `view-paginated.php` each carried their own copy of the table, and only one paginated. | Duplicate table markup |

### Checked and found already correct

Worth recording so the earlier work is not undone: SQL injection (all queries
parameterized), stored XSS (escaped on output), CSRF (tokens verified on every
state-changing form), `GET`-triggered deletes and logouts (both return `405`),
session fixation (ID regenerated on login), password storage (bcrypt), API
writes without a key (`401`), and CORS (no wildcard). I confirmed each of these
against the running application rather than assuming.

---

## Security issues fixed

- **Missing authorization** — added `admin` / `user` roles. `delete.php` and
  `audit.php` now call `require_admin()`. Registration always assigns `user`,
  so nobody can self-promote.
- **Unlimited login attempts** — five failures trigger a five-minute lockout.
- **Sessions without expiry** — 30-minute idle timeout; the session is
  destroyed and the user is redirected with an explanatory message.
- **Session ID after password change** — regenerated, so an old session cannot
  outlive the credential it was created with.
- **Account enumeration** — unknown username and wrong password now return the
  same message, and failures are logged server-side only.
- **Database credentials in code** — moved entirely to `.env` (with real
  environment variables taking precedence), and `.env` is git-ignored and
  blocked from web access.
- **Error disclosure** — database exceptions are caught, logged, and replaced
  with a generic message. `APP_ENV` controls whether errors reach the screen.
- **Exposed source and data files** — added `.htaccess` rules blocking `.env`,
  `.sql`, and `.md`, plus a deny rule on `src/`.
- **Missing response headers** — added `X-Content-Type-Options`,
  `X-Frame-Options: DENY`, and `Referrer-Policy` to every page.
- **Session cookie name** — changed from the default `PHPSESSID`, and an
  explicit `path` was added to the cookie parameters.
- **API key misconfiguration** — an empty `API_KEY` now returns `503` rather
  than comparing against an empty string.

---

## Fixes applied

1. `update_student()` checks the row exists and returns `false` otherwise;
   `edit.php` responds `404` instead of reporting success.
2. Added `fail_page()` — a styled error page with the correct status code,
   replacing every bare `echo ... exit`.
3. Added `normalize_student()` to cast `id` and `age` back to integers, so the
   API emits correct JSON types.
4. Age validation switched to `preg_match('/^\d{1,3}$/')`, rejecting padded,
   signed, decimal, exponent, and hex input before the range check.
5. All output now goes through `e()`, including the registration message.
6. Deleted `players.sql` and `users.sql`; `database.sql` is the single source
   of truth, and `migrations/001_upgrade_from_original.sql` handles upgrades.
7. Merged the two list pages; `view.php` paginates and `view-paginated.php`
   was removed.
8. Validation now returns errors keyed by field name, so each message renders
   next to its own input instead of as one generic banner.

---

## Features added

- **Search** across first name, last name, and email
- **Filtering** by status and class
- **Sorting** on any column, ascending or descending, via an allow-list
- **Pagination** with filters preserved across page links
- **New student fields** — email (unique, optional), class, status, and
  automatic `created_at` / `updated_at`
- **Dashboard** — totals by status, average age, recent additions
- **User roles** — `admin` and `user`
- **Audit log** — every state change recorded with user, IP, and timestamp
- **Profile page** with password change
- **API** — `PATCH` support, pagination metadata, per-field validation errors,
  and multi-origin CORS configuration
- **Responsive tables** that stack into cards on small screens
- **Accessibility** — `aria-sort` on sortable headers, `aria-invalid` and
  `aria-describedby` on invalid fields, visible focus outlines, a mobile nav
  toggle, and `role="alert"` on messages

---

## Database changes

- `players`: added `email` (unique), `class`, `status`, `created_at`,
  `updated_at`; `age` narrowed to `TINYINT UNSIGNED` with a
  `CHECK (age BETWEEN 5 AND 100)` constraint
- `users`: added `role`, `updated_at`, and a unique constraint on `username`
- New `audit_log` table with a foreign key to `users`
  (`ON DELETE SET NULL`, so history survives account removal)
- Indexes on `firstname`, `lastname`, `class`, `status`, and `created_at`
  to support search, filtering, and sorting
- Collation standardized to `utf8mb4_unicode_ci`

The migration clamps out-of-range ages before applying the constraint, and
promotes the first existing account to `admin`. I verified this against a
scratch database seeded with ages of 200 and 2 — both were clamped and the
migration completed without error.

---

## Verification performed

| Area | Result |
|------|--------|
| PHP syntax (`php -l`, all 16 files) | Clean |
| `database.sql` import | Succeeds; tables, seed data, indexes created |
| `CHECK` constraint | Rejects `age=200` (error 4025) |
| Unique email constraint | Rejects duplicates (error 1062); allows multiple `NULL`s |
| Migration on original schema | Applies cleanly; ages clamped; first user promoted |
| Default admin login | `admin` / `Admin123!` verifies against the stored hash |
| Page loads | Public pages `200`; protected pages redirect `302` to login |
| Login → dashboard → audit | All reachable after authenticating as admin |
| Create student + search | Record created and found via search |
| API JSON types | `id` and `age` emit as integers |
| Repository functions | Search, filter, sort, stats, and CRUD verified directly |
| Update/delete of missing row | Correctly return `false` |

---

## Scores

| Category | Before | After | Notes |
|----------|:------:|:-----:|-------|
| Functionality | 7 | 9 | Edit-nonexistent bug fixed; search, sort, filter, dashboard, profile added |
| Security | 7 | 9 | Was already solid; added authorization, session expiry, lockout, header hardening |
| Code quality | 6 | 9 | SQL moved to a repository layer, shared form partial, duplicate page removed |
| User interface | 6 | 9 | Per-field errors, responsive tables, accessibility attributes |
| Database design | 4 | 9 | Constraints, indexes, timestamps, audit table, migration path |
| Maintainability | 6 | 9 | Clear separation, `.env` config, documented structure |
| Testing | 2 | 3 | Manual verification only — no automated suite, at your request |

The "before" security score is higher than the original review's 4/10 because
that review scored the project *before* its own fixes were applied. Measured
against what I actually received, the baseline was considerably better.

---

## Remaining limitations

- **No automated tests.** This is the weakest point. Every check was manual, so
  regressions will not be caught automatically.
- **Login throttling is per session.** It slows casual guessing but not an
  attacker who discards cookies. Production needs IP or username throttling in
  shared storage.
- **The audit log grows without bound.** It needs periodic archiving.
- **No password reset flow.** An admin must reset passwords in the database.
- **No admin UI for user management.** Roles are assigned via SQL.
- **The API is unversioned and unthrottled.**
- **`students.php` uses a global `$conn`** rather than dependency injection —
  a deliberate choice to keep the code readable for a student project.

## Recommended next steps

1. Add a PHPUnit suite covering validation, authentication, authorization, CRUD,
   and API status codes — this is the highest-value addition.
2. Move login throttling into the database, keyed by IP and username.
3. Build an admin screen for managing users and roles.
4. Add a password reset flow with expiring, single-use tokens.
5. Version the API (`/api/v1/students`) and add rate limiting.
6. Add a `Content-Security-Policy` header.
7. Add Docker Compose for reproducible setup.
