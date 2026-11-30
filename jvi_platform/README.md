# Joint Ventures Investment — Customer & Agent Management Platform

Joint Ventures Investment sells and installs electrical products (solar, wiring, generators, appliances) and runs a money transfer service in Sierra Leone. This platform serves its customers, transfer agents and technicians.

DCOMP207 Web Programming · Final Project (continuation of Assignment 1 `auth_portal`).
PHP 8 + MySQL, no frameworks, works on XAMPP and free PHP hosting.

## Features (mapped to the marking criteria)

| Criterion | Pages |
|---|---|
| User registration | `register.php` – validation, interests, experience level, hashed passwords, code of conduct |
| Login | `login.php` – username or email, session regeneration, lockout after 5 failed tries, login history |
| Member profiles | `profile.php`, `profile_edit.php` – profile picture upload (type/size checked), bio, interests, password change, activity history |
| Logout | `logout.php` – clears session data, deletes cookie, destroys session |
| Dashboard | `dashboard.php` – booked events, training progress per topic, personalised event/resource picks, forum activity, mentorship status |
| Events & workshops | `events.php`, `event.php` – filters, register/cancel, capacity, “who's going”, attended history |
| Resources | `resources.php`, `resource.php` – library with search/filters, start/complete progress tracking |
| Community | `forum.php`, `thread.php` (forum), `mentorship.php` (mentor matching by interests, request/accept/decline/end, volunteer as mentor), `members.php` (directory) |
| Products | `products.php` (public catalogue: categories, search, sort, in-stock filter, prices in Leones), `product.php` (details, related products, **Buy now** form) |
| Buy & chat | `product.php` → places an order; `order.php` (order details + live chat with the sales team, auto-refreshes every 5 s, customer can cancel while pending); `orders.php` (my orders with unread message counts) |
| Admin panel | `admin.php` (KPIs + charts), `admin_users.php`, `admin_events.php`, `admin_attendance.php`, `admin_resources.php`, `admin_forum.php`, `admin_reports.php`, `admin_products.php` (add/edit/delete products, photo upload, quick stock update, featured on home page), `admin_orders.php` (all orders by status, unread chats, paid sales; open an order to reply and change its status — stock is reduced on confirmation and returned on cancellation) (engagement & participation reports, date range, CSV export, print) |

Security: PDO prepared statements, `password_hash`, CSRF tokens on every form, output escaping, HttpOnly/SameSite cookies, role checks, upload validation and no script execution in `uploads/`.

## Run it on XAMPP

1. Copy the `jvi_platform` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin → **Import** → choose `database.sql` → **Go**.
   (It creates the `jvi_platform` database, all 12 tables and sample data.)
4. Open http://localhost/jvi_platform/

Test accounts:

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `Admin@123` |
| Member | `mariama` (also `isatu`, `kadiatu`) | `Member@123` |
| Mentor | `aminata` (also `fatmata`) | `Member@123` |

Before submitting, put your names and IDs in `includes/footer.php`.

## Put it online (live link) — e.g. InfinityFree

1. Create a free account and site at infinityfree.com.
2. In the control panel create a MySQL database. Note the host, database name, user and password.
3. Open its phpMyAdmin and import `database.sql` — **first delete the two lines `CREATE DATABASE …` and `USE jvi_platform;`** (free hosts give you a database with a fixed name).
4. Edit `config/db.php`: set `$host`, `$dbname`, `$dbuser`, `$dbpass` to the values from step 2.
5. Upload all files to `htdocs/` with the File Manager or FileZilla.
6. Change the admin password after your first login (Profile → Edit).

## GitHub

```
git init
git add .
git commit -m "Joint Ventures Investment customer and agent platform"
git branch -M main
git remote add origin https://github.com/<your-username>/jvi-platform.git
git push -u origin main
```

Then add the live link and GitHub link to section 6 of the portfolio, and make QR codes for both (any free QR generator, e.g. qr-code-generator.com) and paste them in the two QR boxes.

## Optional: run without MySQL

For a quick demo you can run with SQLite: `DB_DRIVER=sqlite php -S localhost:8000` inside the folder. The database file is created automatically in `data/`.

## Folder structure

```
config/db.php          database connection (MySQL, optional SQLite demo mode)
includes/auth.php      sessions, roles, CSRF, helpers
includes/header.php    navigation       includes/footer.php   footer + small JS
includes/admin_nav.php admin tabs + bar chart helper
assets/style.css       all styles        assets/logo.png      logo
uploads/avatars/       profile pictures (scripts blocked by .htaccess)
uploads/products/      product photos uploaded by admins
assets/products/       default category pictures for products without a photo
database.sql           schema + sample data
```
