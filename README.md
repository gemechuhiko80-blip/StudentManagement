# Arsi University Student Management

PHP and MySQL student-management app for local XAMPP, Apache/PHP/MySQL hosting, or Vercel's Container Runtime (Beta).

## Requirements

- PHP 8.0 or newer with PDO MySQL and mbstring enabled
- MySQL or MariaDB
- Apache with `.htaccess` support for local/shared hosting

## Local XAMPP setup

1. Start Apache and MySQL in XAMPP.
2. Create/import the database using `config/includes/databse/sheme.sql`.
3. Copy the sample configuration files and edit them for your environment:

   ```powershell
   Copy-Item config\Database.example.php config\Database.local.php
   Copy-Item config\AdminContact.example.php config\AdminContact.php
   ```

4. Set the database values in `config\Database.local.php`. Set the admin phone and Telegram username in `config\AdminContact.php`.
5. Open `http://localhost/StudentManagement/`.

`Database.local.php` and `AdminContact.php` are local-only and excluded from Git and the Docker image. Alternatively, use `SMS_DB_HOST`, `SMS_DB_PORT`, `SMS_DB_NAME`, `SMS_DB_USER`, `SMS_DB_PASSWORD`, `SMS_DB_CHARSET`, and `SMS_DB_SSL_CA`. Local XAMPP uses file-based PHP sessions and local profile-photo files by default.

## Existing database

For an existing installation, apply migrations `001` through `006` in order from `config/includes/databse/migrations/`. Do not rerun migrations that have already been applied. Migration `006` adds shared database-backed sessions and profile-photo storage for container deployments.

## Deploying to Vercel

Vercel does not provide a native PHP runtime. This project uses Vercel's **Container Runtime (Beta)**, which builds the root `Dockerfile` and runs Apache on port 80. Vercel assigns a `project-name.vercel.app` address after a successful deployment; the subdomain is not reservable before deployment.

Before deploying:

1. Create a persistent, externally hosted MySQL database and a least-privilege database user. The database must be reachable from Vercel and support MySQL named locks (`GET_LOCK` / `RELEASE_LOCK`) for safe concurrent sessions. Import `config/includes/databse/sheme.sql` into a new database, or apply migration `006` to an existing database already migrated through `005`. If the provider assigns the database name, select that database before importing and adjust or omit the schema's initial `CREATE DATABASE` / `USE student_management_system` statements as needed.
2. Connect this project to a Git repository in Vercel, or deploy it with the Vercel CLI. No local database, local configuration file, uploaded photo, or personal image is included in the Docker image.
3. Add these Vercel environment variables for Production (and Preview if needed):
   - `SMS_DB_HOST`
   - `SMS_DB_PORT` (if the provider uses a non-default port)
   - `SMS_DB_NAME`
   - `SMS_DB_USER`
   - `SMS_DB_PASSWORD`
   - `SMS_DB_CHARSET` (optional; defaults to `utf8mb4`)
   - `SMS_DB_SSL=1` (enables TLS; Vercel also enables TLS automatically)
   - `SMS_DB_SSL_CA` (optional CA certificate path if the provider uses a non-system CA)
   - `SMS_SESSION_STORAGE=database`
   - `SMS_PROFILE_IMAGE_STORAGE=database`
4. Optionally configure `SMS_ADMIN_PHONE` and `SMS_ADMIN_TELEGRAM_USERNAME` for the teacher-to-admin contact page.
5. Deploy the project using Vercel's Container framework preset if it is not detected automatically. After deployment, replace all demo account passwords before sharing the public URL.

Database-backed sessions and profile images are required because Vercel function filesystems are read-only apart from temporary, per-instance `/tmp` storage. Profile photos remain limited to 2 MB and are stored in MySQL. Photos already uploaded to a local XAMPP installation are not included; users can upload them again after deployment.

The included demo accounts use the same weak sample password. Replace these credentials in the database before making the app public. Never commit database credentials, real contact details, or personal images.

## Hosting checklist

- Use HTTPS and a least-privilege database account.
- Configure `Database.local.php` or the `SMS_DB_*` environment variables.
- Configure `AdminContact.php` locally or the `SMS_ADMIN_*` environment variables on a host.
- Replace demo account passwords before exposing the app to the Internet.
- The university logo, admin profile picture, and campus background photo are optional local assets; the interface falls back to text branding and a gradient when absent.
