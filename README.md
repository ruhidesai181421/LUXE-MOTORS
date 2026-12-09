# LUXE MOTORS — Luxury Car Showroom Management System (version 3)

PHP + MySQL + HTML + CSS. No JavaScript.

## 1. Install

**Needs:** XAMPP (Apache with `mod_rewrite`, PHP 7.4 or newer, MySQL/MariaDB).

1. Copy this folder into `htdocs` (for example `htdocs/Ruhi`  → open `http://localhost:8080/Ruhi/`).
   The site works from any folder name; it finds its own address.
2. Start **Apache** and **MySQL**.
3. phpMyAdmin → **Import**:
   * **New install:** `database/luxe_motors.sql`
   * **You already have the database from the previous version and want to keep your data:** `database/upgrade.sql`
   Neither file deletes anything. (If the database already exists, the fresh-install file stops with an error instead of overwriting it.)
4. If MySQL has a password, type it in `includes/db.php`.

## 2. Addresses (clean URLs, no `.php`, no `?next=`)

| Page | Address |
|---|---|
| Home | `/Ruhi/` |
| Collection (filters keep working: `/collection?brand=BMW`) | `/Ruhi/collection` |
| One car | `/Ruhi/car/bmw-m5` |
| Login / Register | `/Ruhi/login` · `/Ruhi/register` |
| Test drive | `/Ruhi/test-drive` |
| Dashboard | `/Ruhi/dashboard` |
| Admin | `/Ruhi/admin` (everything under it: `/admin/cars`, `/admin/customers`, `/admin/testdrives` …) |

After login the site returns you to the page you wanted. This is remembered **in the session**, not in the address.

## 3. Logins

| Who | Email | Password |
|---|---|---|
| Admin | admin@luxemotors.in | admin123 |
| Admin | ruhi@luxemotors.in | admin123 |
| Admin | karishma@luxemotors.in | admin123 |
| Customer | demo@luxemotors.in | demo123 |
| Any other sample customer | e.g. ananya.shah@gmail.com | demo123 |

**Change the admin passwords** in Admin → Admin Team before showing the project to others.

### How to open the Admin Panel
Open `/Ruhi/admin` (also: footer → Admin, or Login page → "Admin sign-in").
If you are not signed in as an admin, **every** admin address sends you to `/admin/login`.
An admin who is not active for 30 minutes is signed out automatically. Use **Logout** (top right) when you finish.
The login is kept in the browser's session cookie, so closing the browser or pressing Logout ends it.

## 4. What changed in version 3

1. **Soft delete for cars** (`cars.deleted_at`): "Delete" hides a car from the website; its sales, test drives and reviews stay. Admin → Cars → *Deleted cars* → **Restore**.
2. **No `?next=`**: login uses the session. `/login` stays clean.
3. **Admin security**: redirect to `/admin/login`, 30-minute idle timeout, new session id at login, no-cache headers (Back button does not show admin pages after logout), 5 wrong passwords → 10-minute wait.
4. **Reviews are public**: approved reviews show on every car page and on the home page ("Owner voices") for everybody. Only *writing* a review needs a login. A new review is first checked by an admin (Admin → Reviews → Approve).
5. **Photos page removed.** Manage images in **Admin → Cars → Edit**: main photo, gallery photos, colour photos (upload or link). Replaced or removed uploads disappear from the website, and a file that is still used elsewhere is never deleted. Photos already saved in `images/cache/` are still used automatically.
6. **Two broken photos** (Porsche Panamera, Rolls-Royce Phantom) now use Wikimedia's `Special:Redirect` links, which follow renamed files. See "Not verified" below.
7. **Defender**: the home-page Defender tile used a 3000 px picture from another website, which can make scrolling stutter. It now uses the normal Defender photo; tile images decode asynchronously.
8. **Website Content** (Admin → Website Content): home page titles and texts, closing banner, footer description, address, phone, email, hours and social links.
9. **CRUD**: cars, brands, customers, test drives (also for walk-in guests), enquiries, reviews, sales (with payment status), admins.
10. **Test drives belong to the account** (`user_id`). The dashboard shows only the logged-in customer's own bookings. Approve/Reject/Complete/Cancel gives the customer a notification, the new status and your note.
11. **Security**: prepared statements for every query, CSRF token on every POST form (favourites and logout are now POST forms too), validation on all forms, secure session cookie (HttpOnly, SameSite), per-project cookie name and path.
12. **Records are protected**: cars are never hard-deleted by the app; a customer who bought a car cannot be deleted (block instead); the SQL files contain no `DROP`/`TRUNCATE`/`DELETE`.

## 5. What was actually tested — and what was not

This version was prepared **without PHP, Apache or MySQL available**, so the site was **not run**.

Checked by scripts/reading the code (all passed):
* every PHP file: brackets balanced, every `foreach/if … endforeach/endif` pair matched, no function defined twice, every called function exists;
* all 164 SQL strings in the PHP code compared with the table columns of `luxe_motors.sql` (this is the check that catches errors like a missing `deleted_at` column);
* every `INSERT` in the SQL file has the right number of values and only existing columns;
* every page link, admin tab, `.htaccess` rule and router entry matches; no hard-coded `.php`, `localhost`, `/UDP` or old-folder links;
* every POST form carries the CSRF token;
* neither SQL file contains `DROP`, `TRUNCATE` or `DELETE FROM`.

**Not tested** (please check these in the browser): the actual pages in Apache/PHP, real form submissions, uploads, the SQL import on your MySQL version, the look on a phone, and every photo link.

## 6. Known limits / remaining issues

* The **two repaired Wikimedia photo links and all other internet photos are not verified**. If one still does not show, open that car in Admin → Cars → Edit and upload your own photo.
* The "5 wrong passwords" limit is kept per browser session; it slows guessing down but is not an IP block.
* `upgrade.sql` does not change the old foreign-key rules (they were `ON DELETE CASCADE`). The application never hard-deletes cars, so this is safe in normal use; only deleting a car by hand inside phpMyAdmin would still remove its related rows. The fresh-install file has the safer `RESTRICT` rules.
* "Payments" means the payment **status** of each sale (Pending / Partial / Paid); there is no separate payments table.
* New reviews are hidden until an admin approves them (moderation). Tell me if you prefer them to appear immediately.
* Passwords of the sample accounts are simple (`admin123`, `demo123`) because this is a college project.

## 7. Folder map

```
index.php            public router        admin.php   admin entry (redirects to /admin/login)
header.php footer.php   page frame and car card
includes/  db, helpers, security (sessions, CSRF), cars, users, settings, match, icons, data, boot
pages/     one file per public page       panel/   one file per admin tab
assets/    style.css, cinematic.css, admin.css
database/  luxe_motors.sql (new install)  upgrade.sql (keep your data)
uploads/   photos uploaded from the admin panel     images/cache/  saved copies of internet photos
```
