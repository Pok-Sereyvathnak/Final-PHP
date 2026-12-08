# Pulse — Blog_Final

**Student:** _your name_ · **Topic:** B — Blog / Content Platform
A small social app like Facebook/TikTok: post moments, add #hashtags, like and comment.

## Features (mapped to requirements)
| Requirement | Where |
|---|---|
| Register / login, hashed passwords | `Auth` (`password_hash`) |
| Roles: `user`, `admin` | `users.role`, `Policy::canEdit`, `/admin` guarded server-side |
| CRUD + server validation | Posts: create / read / edit / delete |
| One-to-many | user→posts, category→posts, post→comments |
| Many-to-many | posts↔tags (`post_tag`), users↔posts (`likes`) |
| File upload | Post photo: random name, JPG/PNG/WEBP, max 2 MB |
| AJAX (`fetch`) | Like, comment (JSON), live search (HTML fragment) |
| Search / filter | Search box, category chips, `#tag` links |
| Security | PDO prepared statements, `e()` escaping, CSRF on all POSTs |
| Responsive UI | Mobile tab bar, fluid layout |
| Seed data | `php bin/seed.php` |
| Draft / published | "Save as draft" checkbox |

## Stack
PHP 8.1+ (with `pdo_sqlite`, `fileinfo`) · SQLite · no Composer needed · plain CSS/JS.
(Plain PHP 8 + PDO is the alternative stack allowed by the brief.)

## Run it
```bash
git clone <repo-url> Blog_Final && cd Blog_Final
cp .env.example .env        # optional
php bin/seed.php            # creates DB + sample data
php -S localhost:8000 -t public
```
Open http://localhost:8000

## Demo accounts (password: `password`)
- Admin: `admin@example.com`
- Users: `sara@example.com`, `leo@example.com`

## Tests
```bash
php tests/run.php     # 12 automated tests
```
Manual scenarios: see `TESTPLAN.md`.

## Structure
`public/index.php` router · `src/bootstrap.php` classes (DB, Auth, Policy, Upload, Posts) · `views/` pages · `database/schema.sql` · `tests/` · `bin/seed.php`
