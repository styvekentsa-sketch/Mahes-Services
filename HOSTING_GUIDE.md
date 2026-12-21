# MAHE'S SERVICES — Hosting Guide

What you have in this folder
- public_html/        -> the website. Upload everything inside it.
- database_import/schema.sql -> the database structure (import once).
- env-template.txt    -> copy it, rename the copy to  .env  and fill it in.

Hosting needed: any shared hosting with Apache or LiteSpeed (cPanel is ideal),
PHP 8.1 or newer (8.2 best) with pdo_mysql, mbstring, curl, fileinfo, and MySQL.
Avoid Nginx-only hosts: they ignore .htaccess (security rules).

## Steps

1. Domain + SSL
   Point the domain to the host. In the panel turn on the free SSL (Let's Encrypt / AutoSSL)
   and "Force HTTPS".

2. PHP version
   Panel -> "Select PHP Version" -> choose 8.2 (or 8.1). Make sure pdo_mysql, mbstring,
   curl and fileinfo are ticked.

3. Create the database
   Panel -> MySQL Databases -> create a database, a user, a strong password, and add the user
   to the database with ALL PRIVILEGES. Write down the 3 names (they usually get a prefix,
   e.g. cpuser_mahe).

4. Import the structure
   Panel -> phpMyAdmin -> click your database -> Import -> choose database_import/schema.sql -> Go.

5. Make the .env file
   Copy env-template.txt, rename to  .env  and fill in:
   DB_NAME, DB_USER, DB_PASSWORD (from step 3), MAHE_PUBLIC_URL (https://your-domain, no slash at end),
   MAHE_SETUP_KEY (a long random password, used only once), Traccar details if you use GPS.
   Best location: one folder ABOVE public_html. If you can't, put it inside public_html
   (the .htaccess blocks it from the web).

6. Upload
   Panel -> File Manager (or FTP) -> upload everything inside public_html/ into the host's
   public_html/ (domain root). Show hidden files so .htaccess and .user.ini are included.
   Make sure the folder data/uploads/bookings is writable (permission 755; try 775 if uploads fail).

7. Create the super admin
   Open  https://your-domain/setup-admin.php and type your MAHE_SETUP_KEY when asked
   Check that all items are green, enter the president's name, email, password, submit.
   The page deletes itself. Confirm /setup-admin.php now shows 404, then remove the
   MAHE_SETUP_KEY line from .env.

8. Test (in this order)
   - Home page and the 3 service pages load, no broken images.
   - Submit a test booking -> email arrives at mahesservices@gmail.com (check spam).
   - Log in at /admin/login.php. Create an operator. Log in as the operator in another browser.
   - Team Chat works between admin and operator.
   - Try https://your-domain/.env and /config/database.php -> both must be blocked (403/404).

9. After going live
   - Change the Traccar password (it was shared in chat) and put the new one in .env.
   - Give emails more trust: create a mailbox like info@your-domain and set MAHE_MAIL_FROM to it.
   - Submit https://your-domain/sitemap.xml in Google Search Console.
   - Back up the database monthly (phpMyAdmin -> Export) and the data/uploads folder.

## If something goes wrong
- Blank page / error 500: open data/php-errors.log (File Manager) — it says why.
- "Database connection failed": recheck DB_* values (prefix on name and user).
- Admin pages show raw links / rules not working: host is Nginx — ask support, or switch host.
- Emails not arriving: check spam, then set MAHE_MAIL_FROM to a real mailbox on your domain.
