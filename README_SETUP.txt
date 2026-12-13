PETCARE MANAGEMENT SYSTEM - PHP + MYSQL VERSION
================================================

WHAT IS INCLUDED
- MVC architecture with OOP: Models, Views (app/Views), Controllers, Services (business rules) and Repositories (all SQL) under app/.
- Design patterns: Singleton (Core\Database), Repository, Front Controller (api.php + Core\Router), Strategy (chatbot rules), Factory (ControllerFactory).
- Full CRUD: pets (owner), appointments (create/reschedule/cancel by owner, approve/reject by admin), medical records (admin create/edit/delete, owners read), messages, plus read-only notifications.
- Server-side data validation for every input (Core\Validator) and HTML5/JS validation in the browser.
- Dynamic menu: the self-referencing table menu_items (parent_id -> id) is turned into a role-specific drop-down menu. Add a row to change the menu.
- Authentication with user roles (admin / user): password_hash, PHP sessions, role checks on every page and API route, CSRF tokens.
- Automated unit tests: php tests/run.php (92 test methods; requires pdo_sqlite, no MySQL needed). See tests/README.md.
- Appointment reminders (cron/send_reminders.php), Naive Bayes FAQ intent-classification chatbot, owner/admin messaging and product owner feedback.
- Design artifacts: diagrams, data design, UI design and project plan in design/ and project-plan.md.

PROJECT LAYOUT
  api.php, app/routes.php        JSON API front controller and route table
  home.php, pets.php, ...        page entry points (call PageController)
  app/Core, Models, Repositories, Services, Controllers, Views
  js/                            browser code (api, ui, views, forms, widgets, app)
  database/                      schema.sql (+ menu seed), reset_schema.sql
  tests/                         unit tests

INSTALL ON XAMPP (WINDOWS)
1. Extract the folder PetCare_PHP_MySQL into C:\xampp\htdocs\
2. Open XAMPP Control Panel and start Apache and MySQL.
3. UPGRADING from an older version: back up the database, then visit install.php again - it creates any missing tables (including menu_items and feedback) without dropping existing data. If you have an old/broken petcare_db from a previous attempt, first delete that database in phpMyAdmin (this permanently deletes its data). Then visit http://localhost/PetCare_PHP_MySQL/install.php
4. Wait for “PetCare database installed successfully”. This creates the petcare_db database, all tables with matching BIGINT UNSIGNED foreign keys, and demo accounts.
5. The installer creates clean accounts but does not insert sample pets, appointments or care records. Add real pet profiles after signing in. IMPORTANT: Delete install.php after successful installation.
6. Open http://localhost/PetCare_PHP_MySQL/login.php

DEMO ACCOUNTS
Admin: admin@petcare.com / Admin123!
Pet owner: user@petcare.com / User123!
New users can also register through Create an account.

MYSQL CONFIGURATION
The defaults in config.php are the standard XAMPP settings:
Host: 127.0.0.1
Database: petcare_db
Username: root
Password: (blank)
If your MySQL root password differs, update DB_PASS in config.php.
Make sure the PHP PDO MySQL extension (pdo_mysql) is enabled in XAMPP's php.ini.

ENABLE THE APPOINTMENT REMINDER SCHEDULER
The reminder script must run once per minute. It checks confirmed appointments in MySQL and inserts a notification when the appointment is within the next 30 minutes.

Manual test:
- In Command Prompt, run:
  C:\xampp\php\php.exe C:\xampp\htdocs\PetCare_PHP_MySQL\cron\send_reminders.php

Automatic setup with Windows Task Scheduler:
1. Open Task Scheduler > Create Basic Task.
2. Name it: PetCare Appointment Reminders.
3. Choose Daily, then set Repeat task every: 1 minute; for a duration of: Indefinitely (use the advanced trigger settings if needed).
4. Action: Start a program.
5. Program: C:\xampp\php\php.exe
6. Add arguments: C:\xampp\htdocs\PetCare_PHP_MySQL\cron\send_reminders.php
7. Start in: C:\xampp\htdocs\PetCare_PHP_MySQL
8. Save the task and run it once to test.

BROWSER NOTIFICATIONS
- Sign in as a pet owner.
- Click Enable reminders and allow notifications in the browser.
- The scheduler creates the reminder on the server; the open PetCare page polls for new notifications and shows a browser pop-up.
- Browser pop-ups require the site to be open. A notification stored while the browser is closed will be visible when the user next opens PetCare.
- To deliver messages while the browser is fully closed, configure a real email/SMS provider or Web Push service. Those external credentials/services are not included in this local XAMPP project.

CHATBOT
The included assistant uses a local multinomial Naive Bayes intent classifier trained on built-in FAQ examples for booking, appointment status, pets, care records, reminders and greetings. It is a small supervised text-classification feature, not a generative AI model, and does not send user messages to an external AI service.

SECURITY NOTES
- Do not use the demo credentials on a public deployment. Change the demo passwords or remove the demo accounts.
- Use HTTPS in production so the session cookie's Secure flag is enabled.
- Keep config.php private and use a dedicated MySQL account instead of root in production.
- Delete install.php after installation.
- Back up the petcare_db database regularly.
- This project is prepared for local educational use; a public production deployment should add rate limiting, email verification, audit logging, and a configured external notification provider.

VALIDATION PERFORMED
See VALIDATION_REPORT.txt. Run the unit tests yourself with:  C:\xampp\php\php.exe tests\run.php

DATABASE FOREIGN-KEY REPAIR
If you imported an older schema and still see errno 150 / “Foreign key constraint is incorrectly formed”, the old tables may have incompatible ID types. Back up any data you need, select petcare_db in phpMyAdmin, open Import, and import database/reset_schema.sql. This reset script DROPS all PetCare tables and data, then recreates the schema with matching InnoDB BIGINT UNSIGNED keys. Do not run it if you need to keep existing records.

FEATURE NOTES
- The chatbot uses a local Naive Bayes FAQ intent classifier served by api.php?action=chat; it does not require an external AI API key.
- Signed-in users can submit Product Owner Feedback; administrators can review submitted feedback.
- See DEPLOYMENT.md for the deployment checklist and HTTPS configuration.
- Confirmed appointments generate a notification when they are within 30 minutes.
- Run cron/send_reminders.php every minute with Windows Task Scheduler.
- The notification center polls while the signed-in user's website is open. Browser notification permission must be granted for desktop pop-ups.
- The PHP session cookie is HttpOnly and SameSite=Lax; on HTTPS it is Secure. Do not store passwords or authorization roles in browser-readable cookies.

BONUS FEATURES
- ML-style FAQ intent classification: the chatbot now uses a transparent multinomial Naive Bayes classifier trained from built-in example questions. It runs locally in PHP; it is not a generative AI model.
- Product owner feedback: signed-in users can submit a 1–5 rating, topic and comment from the bottom of the page. Administrators can review submissions in the admin view.
- Deployment: see DEPLOYMENT.md for local and production deployment steps.
- HTTPS: configure a valid TLS certificate and set PETCARE_FORCE_HTTPS=true; session cookies automatically use the Secure flag under HTTPS.
