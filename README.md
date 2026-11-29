# Blaze231 Certificate Generator

A PHP 8.1+ and MySQL certificate generator by Blaze231 Technologies. It includes 65 distinct HTML/CSS certificate designs, including 15 wedding-themed templates, quick and custom creation, A4 PDF downloads, unique verification IDs and QR codes, and an administrator dashboard.

## Run with XAMPP

1. Copy this project to `C:\xampp\htdocs\idcard` and start Apache and MySQL in the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`, import `database/blaze231_certificate_generator.sql`, and make sure MySQL is listening on port `3306`.
3. In `C:\xampp\php\php.ini`, enable the bundled GD extension (`extension=gd`) and restart Apache. Dompdf needs GD to preserve and render uploaded PNG logos/signatures; JPEG uploads and certificates without images do not require it.
4. Install Composer dependencies from this folder:

   ```powershell
   C:\xampp\php\php.exe -d extension=zip C:\path\to\composer.phar install
   ```

   The `-d extension=zip` option enables XAMPP's bundled ZIP extension for this command without changing the shared PHP configuration. If it is already enabled, `composer install` works directly. Dompdf creates the print-ready PDFs and chillerlan/php-qrcode creates their verification QR codes.
5. Create the first administrator from PowerShell. The script prompts for any values not supplied as arguments:

   ```powershell
   C:\xampp\php\php.exe .\bin\create-admin.php
   ```

   Choose a strong password of at least 12 characters. Avoid supplying passwords as command-line arguments, where they may be recorded in shell history.
6. To change an administrator's password, click **Reset password** on the sign-in page and enter the current password and a new password. If the current password is forgotten, reset it from PowerShell:

   ```powershell
   C:\xampp\php\php.exe .\bin\create-admin.php reset
   ```

   The command only resets accounts with the `admin` role. Choose a password of at least 12 characters.
7. Visit `http://localhost/idcard/`. The public certificate gallery becomes available after the database is imported; it seeds the 65 template records automatically the first time it connects.

## Configuration

The defaults target XAMPP (`127.0.0.1:3306`, database `blaze231_certificate_generator`, user `root`, empty password). Override `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the Apache/PHP environment for another setup. Set `APP_BASE_URL` to the public site URL when deploying under a nonstandard URL path, behind a proxy, or with a canonical hostname different from the request host. Set `APP_TIMEZONE` to the desired IANA timezone.

Uploads are limited to 2 MB and validated as PNG/JPEG. Uploaded files are stored under `uploads/logos` and `uploads/signatures`; keep those folders writable by Apache. The included Apache rules prevent script execution in upload folders and direct browsing of internal application files.

## Use

- Browse or search the 65 designs at `templates.php`, including the Wedding and Romance collection; template availability is controlled in the administrator dashboard.
- Choose **Quick generate** to preserve the original design or **Customize** to change colors, font, sizing, logo alignment, and signature alignment.
- Complete the required recipient, certificate title, course/achievement, organization, issue date, and director/instructor fields. Logo and signature uploads are optional.
- Generate an A4 portrait or landscape certificate. The generated page shows the original design with **Print certificate** and **Download PDF** actions; each issued record receives a unique ID and QR code linking to `verify.php`.
- Verify an ID at `verify.php`. Only records stored in the database are shown, and administrators can revoke or restore verification status.
- Sign in at `login.php` to search certificate records, manage verification and template availability, and manage account roles.

## Security and operations

The application uses prepared PDO statements, password hashing, session hardening, CSRF tokens, role checks, strict input validation, and image MIME/size checks. There is deliberately no public administrator registration; provision administrators with the CLI script. Back up the MySQL database and both upload directories together.

Apache/PHP error details are written to the server error log. If PDF generation reports missing dependencies, run `composer install` from the project directory and confirm the `vendor` folder was created.
