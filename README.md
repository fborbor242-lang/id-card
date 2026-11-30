# Blaze231 Certificate Generator

A PHP 8.1+ and MySQL certificate generator by Blaze231 Technologies. It includes 65 HTML/CSS designs, dynamic certificate types, independent front/back templates and colors, configurable fields, reusable palettes, one- or two-page PDF generation, unique verification IDs, and an administrator dashboard.

## Run with XAMPP

1. Copy this project to `C:\xampp\htdocs\idcard` and start Apache and MySQL in the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`, import `database/blaze231_certificate_generator.sql`, and make sure MySQL is listening on port `3306`.
3. In `C:\xampp\php\php.ini`, enable the bundled GD extension (`extension=gd`) and restart Apache. PNG logos, signatures, stamps, and witness images require GD; JPEG uploads and certificates without PNG images do not.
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
7. For an existing installation, back up the database first. Then run the additive migration from the project folder:

   ```powershell
   C:\xampp\php\php.exe .\bin\migrate-dynamic-certificates.php
   ```

   The migration adds certificate types, template designs, front/back fields, palettes, and immutable design snapshots. It does not delete existing certificate records. Run it for a fresh installation too, after importing the SQL schema, to seed the 12 certificate types and their default templates.
8. Visit `http://localhost/idcard/`.

## Configuration

The defaults target XAMPP (`127.0.0.1:3306`, database `blaze231_certificate_generator`, user `root`, empty password). Override `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the Apache/PHP environment for another setup. Set `APP_BASE_URL` to the public site URL when deploying under a nonstandard URL path, behind a proxy, or with a canonical hostname different from the request host. Set `APP_TIMEZONE` to the desired IANA timezone.

Uploads are limited to 2 MB and validated as PNG/JPEG. Uploaded files are stored under `uploads/logos`, `uploads/signatures`, `uploads/stamps`, and `uploads/witnesses`; keep those folders writable by Apache. Generated PDFs are cached under `storage/certificates`, and Dompdf uses `storage/tmp`; keep `storage` writable by Apache and retain its `.htaccess` protection. The included Apache rules prevent script execution in upload folders and direct browsing of internal application files.

## Use

- Browse or search active designs at `templates.php` (the built-in catalog contains 65). Administrators can manage certificate types, optional front/back fields, templates, dimensions, and reusable designs at `admin/types.php` and `admin/templates.php`.
- The 12 seeded types include achievement, participation, completion, training, wedding, and custom certificates. Administrators can add types and configure fields using the JSON field editor. Wedding records include a notice that generating a certificate alone does not establish legal status; registration and authorization must be confirmed with the relevant authorities.
- Choose **Quick generate** to use the saved design or **Customize design** to change front and back colors, gradients, typography, layout, sizing, logo alignment, and signature alignment. Colors can be selected with the color picker or entered as HEX, RGB, or HSL values. Palettes can be saved in the browser or by an administrator for reuse.
- Complete the required recipient, certificate title, course/achievement, organization, issue date, and director/instructor fields. Type-specific fields, logos, signatures, stamps, and witness images can also be added.
- Create a front-only one-page PDF or a front-and-back two-page PDF. Both pages use the front template's page dimensions and orientation so they match for duplex printing. The issued record retains the selected type, fields, colors, templates, and design snapshot if administrators later edit the templates.
- The generated page provides **Print certificate** and **Download PDF** actions. Downloaded PDFs use the recipient's name followed by `_certificate.pdf`. Existing certificate verification IDs and QR-code behavior remain available.
- Verify an ID at `verify.php`. Only records stored in the database are shown, and administrators can revoke or restore verification status.
- Sign in at `login.php` to search certificate records, manage verification and template availability, and manage account roles.

## Security and operations

The application uses prepared PDO statements, password hashing, session hardening, CSRF tokens, role checks, strict input validation, and image MIME/size checks. There is deliberately no public administrator registration; provision administrators with the CLI script. Back up the MySQL database and all upload directories together.

Apache/PHP error details are written to the server error log. If PDF generation reports missing dependencies, run `composer install` from the project directory and confirm the `vendor` folder was created.
