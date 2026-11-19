# DM Classic Lodge

## Deploy on Railway

The project includes a Docker deployment configuration for Railway. Railway can provide public HTTPS and host MySQL, PHP and the website.

1. Create a GitHub repository and upload this project, or create a Railway project from a Git repository.
2. In Railway, add a MySQL database service.
3. Open the MySQL service's variables and copy its public or internal connection values.
4. Open the website service variables and add:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASSWORD`
5. Deploy the Dockerfile.
6. Import `db.sql` into Railway MySQL through Railway's database tools or a secure database client.
7. Generate a Railway domain in **Settings > Networking**.
8. Open `staff-login.html` and sign in after creating a staff account through Railway Shell:

   ```sh
   php create-admin.php
   ```

Do not upload `.env` or commit real database credentials. The checked-in `.env.example` shows variable names only.

## XAMPP and database

1. Install XAMPP, then open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. Copy the entire project folder into XAMPP's `htdocs` directory. For example:
   `C:\xampp\htdocs\dm-classic-lodge`
3. Open `http://localhost/phpmyadmin` in a browser.
4. In phpMyAdmin, select **Import**, choose this project's `db.sql`, and select **Import**. The script creates the database and tables if they do not exist. If you already imported the earlier schema, importing the updated file adds the administrators table without deleting existing records.
5. Keep the connection settings in `database.php` matched to your XAMPP database. Do not replace working credentials with defaults.
6. Visit `http://localhost/dm-classic-lodge/`.

Use the site over `http://localhost`, not by opening the HTML files directly. PHP forms and the database only work through Apache.

## Guest features

- Guest registration stores password hashes, never plain-text passwords.
- Login uses prepared SQL statements and starts a guest session.
- Booking requests are validated and saved in MySQL. Guests who are logged in can view their own requests on `dashboard.php`.
- Contact form messages are saved to the `contact_messages` table.

## Staff dashboard

The staff dashboard can view the latest 100 booking requests and contact messages, and update a booking's status to pending, confirmed, or cancelled.
The dashboard also lets staff change room display names, nightly prices, guest capacity and inventory. Public room cards and availability checks use these values.

1. Import `db.sql` in phpMyAdmin if you have not already done so after this update. It creates the `administrators` table.
2. Open PowerShell in the project directory under `htdocs`, then run:
   `C:\xampp\php\php.exe .\create-admin.php`
3. Enter a staff name, email and a unique password of at least 12 characters. This script only runs through PHP CLI and is blocked over the web. Type the password in a private terminal because command-line input may be visible.
4. Open `http://localhost/dm-classic-lodge/staff-login.html` to sign in.

To add another staff user, repeat the CLI command with a different email. Do not expose the database SQL or CLI helper on a public server.

## Hosting it online

Choose a web host that supports PHP and MySQL/MariaDB, create a database and database user in that host's control panel, and import `db.sql` into the hosted database. Upload the project files to the host's document root, then change the host, database name, username, and password in `database.php` to the values supplied by the host. Do not use the local XAMPP `root` account or a blank database password on a public server. Enable HTTPS before collecting real customer details.

The lodge's contact information and room prices in the pages are based on the details present in the original project; please confirm them before publishing. The gallery currently uses sample remote photos and requires an internet connection. Replace them with photographs you own or have permission to use.

## Before using for real reservations

The booking form records requests as `pending`; staff must review and update their status in the dashboard. The system does not check live room inventory, take payments, or send confirmation emails. Contact messages are stored in the staff dashboard and are not emailed. Confirm bookings directly with guests until those integrations are implemented.
