# Mero Real Estate API

This Laravel 12 application replaces the ASP.NET API. It uses the same layout as [expenseTrackerAPI](https://github.com/Swornim-Group-PVT-LTD/expenseTrackerAPI) for API routes, controllers, Eloquent models, services, and database migrations. The existing client endpoints live in `routes/api.php`.

## Run locally

Install PHP 8.2 or later, Composer, and the PHP `pdo_mysql` extension. Like ExpenseTrackerAPI, the app defaults to MySQL on port 3306, with file-backed sessions and cache.

```sh
composer install
cp .env.example .env
php artisan key:generate
```

Set the database connection and SMTP settings in `.env`. For a local SQLite database, set `DB_CONNECTION=sqlite`, remove the sample `DB_DATABASE` value, and run `touch database/database.sqlite`. Then run:

```sh
php artisan migrate
php artisan real-estate:create-admin admin@example.com admin
php artisan serve
```

Use the administrator command on a new database or when you need a new administrator. With an existing database, administrators can sign in with their existing credentials. Run the test suite with `composer test`.

## Deploy to cPanel with MySQL

1. Create the MySQL database and user in cPanel and grant that user access to the database. Enable `pdo_mysql` for the PHP version used by the web server and the terminal.
2. Deploy the Laravel branch and run `composer install --no-dev --optimize-autoloader` from the application directory. Set the domain document root to Laravel’s `public/` directory. Make `storage/` and `bootstrap/cache/` writable by PHP.
   Deploy `composer.json` and `composer.lock` from the same commit as the app. Before enabling the release, check that the PHP binary used on the host can load the rich-text dependency:

   ```sh
   composer show --locked ezyang/htmlpurifier
   php -r 'require "vendor/autoload.php"; exit(class_exists("HTMLPurifier_Config") ? 0 : 1);'
   ```

   If the class check fails, confirm that Composer installed the dependencies in this application directory using the matching lock file.

3. Update the deployed `.env` in place. Keep the existing `APP_KEY`. Set `APP_ENV=production`, `APP_DEBUG=false`, and the deployed `APP_URL`. If this is the first deployment and the key is empty, run `php artisan key:generate`.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_cpanel_database_name
DB_USERNAME=your_cpanel_database_user
DB_PASSWORD="your_database_password"

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

4. Use the full cPanel database and user names, including their prefixes. Use the hostname supplied by your host if it differs from `127.0.0.1`. Remove any stale `DB_URL` and `DB_SOCKET` overrides, or update them to your MySQL settings. Remove the old SQL Server variables `DB_ENCRYPT` and `DB_TRUST_SERVER_CERTIFICATE`.
5. Clear the old cached configuration before checking the database. For an empty database, either import [the MySQL schema](database/exports/merorealestate-mysql.sql) in phpMyAdmin or let Artisan create the tables. If you import the schema first, Artisan reads its migration records and skips migrations the import already applied.

```sh
php artisan config:clear &&
php -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' &&
php artisan migrate --force &&
php artisan migrate:status &&
php artisan optimize
```

   If Artisan reports `could not find driver`, run `php -v`, `php --ini`, and `php -r 'print_r(PDO::getAvailableDrivers());'` in the same terminal. The driver list should include `mysql`. In cPanel’s **Select PHP Version → Extensions**, enable `pdo_mysql` if that menu is available. If the terminal uses a different PHP version, use the hosting provider’s CLI binary for the site’s PHP version. Ask your host to enable the extension if your plan does not expose that setting.

6. Create an administrator with `php artisan real-estate:create-admin admin@example.com admin` if the database has no suitable account. Configure SMTP and verify password reset delivery.

## Move existing ASP.NET data

1. Back up the SQL Server database and upload directories. Export and load the legacy rows into MySQL using the same table and column names. The phpMyAdmin schema file creates empty application tables. It includes four Laravel migration records and no production data.
2. Preserve row IDs and relationships when loading data. Load categories before subcategories, products before product files, and applications before application files. Keep `AspNetUsers.PasswordHash` to support existing credentials. Verify administrator roles in `usr01users.usr01reg_role`. Set `REAL_ESTATE_ADMIN_ROLES` if your deployment uses different role names.
3. Set `REAL_ESTATE_MEDIA_ROOT` to a directory writable by PHP. Copy the old deployment’s `AgentProfileImages`, `ApplicationFormFiles`, `CaruoselImages`, `CategoryThumbnailImages`, `ProfileImages`, `ProductImages`, `ProductThumbnail`, and `SubCategoryThumbnailImages` directories into it. Keep the `YYYY/MM` layout and filenames.
4. Compare source and destination row counts, then verify login, catalogue reads, product uploads, and application submissions on staging before switching traffic.

## Client compatibility

- Use the existing `/api` endpoint names with the exact path capitalization shown by `php artisan route:list --path=api`. The API accepts existing JSON field names case-insensitively.
- Use the login response's `token` as a bearer token. Laravel issues opaque Sanctum tokens that expire after three hours. Clients must sign in again after cutover and treat the token as an opaque string.
- Administrator operations require a bearer token from an authorized administrator. Public catalogue browsing and lead and application submissions remain public. Application form images require an administrator token for download.
- For multipart collections, use PHP bracket syntax with indexed entries, such as `ProductFiles[ImgFile][0]`, `ApplicationFormFile[ImgFile][0]`, `CaruoselDetailsVM[0][ImgFile]`, `Images[0][ImageId]`, and `NewImgFile[0]`.
- Password reset requires `Email`, `GeneratedOTPCode`, `NewPassword`, and `ConfirmPassword`. The six-digit code expires after 30 minutes and is consumed on success.
- Validation failures return Laravel JSON errors with HTTP 422. User endpoints omit password hashes.
