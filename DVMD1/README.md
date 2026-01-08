# Digital Village Management Dashboard (DVMD)

Purpose: unified web platform for village management (KPLB) — monitoring, complaints, emergencies, welfare, and reporting.

Quick start (local)

1. Ensure you have PHP and MySQL/MariaDB installed (e.g., XAMPP, WAMP, or native stacks).
2. Import the database schema:

```bash
mysql -u root -p < database/dvmd_db.sql
```

3. Edit DB credentials via environment variables or in `db_connect.php` if needed.

4. Run the seed script to create sample data and an admin user (`admin@dvmd.local`, password `admin123`):

```bash
php seed.php
```

5. Place the `DVMD` folder into your web server document root (or configure virtual host).
6. Open `http://localhost/DVMD/` and sign in with the seeded admin credentials.

Notes
- The `seed.php` script adds a sample village, an admin user, and a few sample rows for complaints, emergencies, and messages.
- No APIs are added yet; the system uses server-rendered pages and includes in `includes/`.

Next steps:
- Implement role-based admin pages to manage users and villages.
- Build complaint & emergency forms and management views.
- Add PWA manifest + service worker for mobile support.
