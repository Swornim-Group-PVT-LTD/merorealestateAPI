# Mero Real Estate API

This Laravel 12 application replaces the ASP.NET API. It uses the same layout as [expenseTrackerAPI](https://github.com/Swornim-Group-PVT-LTD/expenseTrackerAPI) for API routes, controllers, Eloquent models, services, and database migrations. The existing client endpoints live in `routes/api.php`.

## Run locally

Install PHP 8.2 or later and Composer. Install the Microsoft ODBC driver and the PHP `pdo_sqlsrv` extension for SQL Server, or `pdo_sqlite` for local development and tests.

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

## Cut over from ASP.NET

1. Back up the SQL Server database and upload directories. Point Laravel at a restored copy for staging. Run `php artisan migrate` to add Laravel and Sanctum tables. The migration detects the existing Identity and real estate tables and leaves their schemas and contents intact. On a fresh database it creates the real estate tables and the Identity user table.
2. Set `REAL_ESTATE_MEDIA_ROOT` to a directory writable by the PHP process. Copy the old deployment's `AgentProfileImages`, `ApplicationFormFiles`, `CaruoselImages`, `CategoryThumbnailImages`, `ProfileImages`, `ProductImages`, `ProductThumbnail`, and `SubCategoryThumbnailImages` directories into it. Keep the `YYYY/MM` layout and filenames. Set the document root to `public/` and route unmatched paths through `public/index.php`.
3. Verify admin roles in `usr01users.usr01reg_role`. The default role names are `Admin`, `SuperAdmin`, `OrgAdmin`, and `SystemAdmin`. Set `REAL_ESTATE_ADMIN_ROLES` to a comma-separated list if your deployment uses different names. Set `APP_TIMEZONE` if new audit dates should follow the .NET host's local timezone.
4. Configure SMTP and verify password reset delivery on staging. Run login, catalogue, product upload, and application submission with the frontend against the restored database before switching traffic.

## Client compatibility

- Use the existing `/api` endpoint names with the exact path capitalization shown by `php artisan route:list --path=api`. The API accepts existing JSON field names case-insensitively.
- Use the login response's `token` as a bearer token. Laravel issues opaque Sanctum tokens that expire after three hours. Clients must sign in again after cutover and treat the token as an opaque string.
- Administrator operations require a bearer token from an authorized administrator. Public catalogue browsing and lead and application submissions remain public. Application form images require an administrator token for download.
- For multipart collections, use PHP bracket syntax with indexed entries, such as `ProductFiles[ImgFile][0]`, `ApplicationFormFile[ImgFile][0]`, `CaruoselDetailsVM[0][ImgFile]`, `Images[0][ImageId]`, and `NewImgFile[0]`.
- Password reset requires `Email`, `GeneratedOTPCode`, `NewPassword`, and `ConfirmPassword`. The six-digit code expires after 30 minutes and is consumed on success.
- Validation failures return Laravel JSON errors with HTTP 422. User endpoints omit password hashes.
