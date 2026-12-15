# Running D'Square Cafe locally on macOS

Tested with Homebrew PHP 8.3 and MySQL 8.0 on Apple Silicon. Intel Macs work the same way.
Allow about 10 minutes.

## 1. Install PHP, MySQL and Composer

Install [Homebrew](https://brew.sh) if you don't have it, then in Terminal:

```bash
brew install php mysql composer
brew services start mysql
php -v        # should say PHP 8.1 or newer
php -m | grep mysqli   # should print "mysqli"
```

A fresh Homebrew MySQL has a `root` user with **no password**. If you set one before (for example with
`mysql_secure_installation`), have it ready for step 3.

## 2. Configure the app

```bash
cd dsquare-cafe
cp .env.example .env
```

Open `.env` and set `DB_PASS` to a new password of your choice. This is the password the **website** will use for
its own MySQL account (`dsquare_app`); the installer creates that account for you. Do not reuse a password you use
anywhere else. `.env` is git-ignored.

## 3. Create the database (non-destructive)

```bash
php bin/install-database.php
```

It asks for the MySQL `root` password (just press Enter if there is none), then:

- creates the `dsquare` database if it doesn't exist,
- creates the `dsquare_app` user with only SELECT/INSERT/UPDATE/DELETE rights,
- applies the migrations in `database/migrations/` (original tables, restoration changes, menu content).

You can run it again at any time; it never drops or overwrites anything.
The original 2023 `legacy/assets/backend/DB.sql` is **not** used: it begins with `DROP DATABASE`.

## 4. Create a staff account

```bash
php bin/create-admin.php manager --role=MANAGER
php bin/create-admin.php counter --role=STAFF     # optional: a staff account with fewer rights
```

You will be asked for a password (at least 12 characters).

## 5. Optional: add fictional demo orders

```bash
php bin/seed-demo.php
```

Adds four made-up orders in different states and one review waiting for approval, so the staff area isn't empty.

## 6. Start the website

```bash
php -S 127.0.0.1:8000 -t public router.php
```

Open <http://127.0.0.1:8000>. Staff area: <http://127.0.0.1:8000/admin/login.php>. Stop the server with Ctrl+C.

`-t public router.php` matters: only the `public/` folder is served, so `legacy/`, `src/`, `config/` and `.env` can't be reached from the browser.

## 7. Run the tests

```bash
composer install
composer test:unit                                   # no database needed
DSQ_TEST_DB_ADMIN_USER=root DSQ_TEST_DB_ADMIN_PASS='' composer test   # everything
```

The full run creates and drops its own `dsquare_test` database; your `dsquare` data is untouched.

## Alternative: MAMP

1. In MAMP → Preferences → Server, set the document root to the `public/` folder of this project.
2. In `.env` set `DB_PORT=8889` (MAMP's MySQL port).
3. Run the installer with MAMP's PHP and admin password:
   `DB_ADMIN_PASS=root /Applications/MAMP/bin/php/php8.*/bin/php bin/install-database.php`
4. Open <http://localhost:8888>.

If you put the whole project folder (not just `public/`) inside an Apache web root, the included `.htaccess` files block
access to everything outside `public/`.

## Troubleshooting

| Problem | Fix |
|---|---|
| "The website cannot reach its database" | Is MySQL running? `brew services list`. Do `DB_USER`/`DB_PASS` in `.env` match what the installer created? |
| `Access denied for user 'root'` during install | Use the right admin password, or another admin account: `DB_ADMIN_USER=you php bin/install-database.php` |
| `Can't connect to MySQL server on '127.0.0.1'` | MySQL may be listening only on a socket. Set `DB_SOCKET=/tmp/mysql.sock` in `.env` |
| Changed `DB_PASS` after installing | The installer never changes an existing user's password. Run `mysql -u root -e "ALTER USER 'dsquare_app'@'localhost' IDENTIFIED BY 'new'; ALTER USER 'dsquare_app'@'127.0.0.1' IDENTIFIED BY 'new';"` |
| Staff login says "Too many failed attempts" | Wait 15 minutes, or clear the table: `mysql -u root dsquare -e "DELETE FROM admin_login_attempts"` |
| Port 8000 in use | Use another one: `php -S 127.0.0.1:8080 -t public router.php` |
