# PetCare deployment checklist (bonus)

## Local XAMPP deployment
1. Copy `PetCare_PHP_MySQL` to `C:\\xampp\\htdocs\\`.
2. Start Apache and MySQL, enable `pdo_mysql` and `mbstring` in XAMPP's `php.ini`.
3. Configure a dedicated database user in `config.php` (do not use root on a shared server).
4. Open `http://localhost/PetCare_PHP_MySQL/install.php`, then remove `install.php`.
5. Sign in and verify owner/admin workflows. Configure the Windows Task Scheduler reminder job as described in `README_SETUP.txt`.

## Production deployment
1. Use a supported PHP 8.2+ host with Apache/Nginx, MySQL 8+/MariaDB, `pdo_mysql`, and `mbstring`.
2. Point the web root at the project directory; the included `.htaccess` disables directory listing and blocks direct access to application internals, SQL files and configuration. Confirm Apache `AllowOverride All` is enabled. Prefer placing secrets outside the web root.
3. Create a least-privilege database account, import `database/schema.sql`, and set DB_HOST/DB_NAME/DB_USER/DB_PASS through deployment-managed configuration.
4. Configure a valid TLS certificate at the web server/load balancer. Set environment variable `PETCARE_FORCE_HTTPS=true`; verify HTTP redirects to HTTPS and secure session cookies are enabled.
5. Remove `install.php`, replace demo credentials, use a strong unique admin password, disable directory listing, and keep PHP/database patched.
6. Schedule `cron/send_reminders.php` every minute using the host scheduler. Back up the database and test restore procedures.
7. Smoke-test registration/login, role access, CRUD, feedback, chatbot, reminders, and logs after deployment.

## HTTPS support
The application marks session cookies `Secure` when PHP detects HTTPS. Set `PETCARE_FORCE_HTTPS=true` only after TLS is configured. Behind a trusted reverse proxy, ensure it sets `X-Forwarded-Proto: https`; do not trust that header from arbitrary clients. Local XAMPP stays on HTTP by default.
