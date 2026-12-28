# Authentication service setup

Email/password sign-in uses the `users` table. Password reset and Google sign-in need the following one-time setup before they can send email or authenticate through Google.

## Database migration

For an existing database, select `del_carmen_auto_assist` in phpMyAdmin and import `authentication_migration.sql` once. The migration adds the Google account identifier and the hashed, expiring password-reset-token table.

New database installations can use the updated `del_carmen_auto_assist.sql` dump instead.
The local database used for this workspace has already had this migration applied; do not run it a second time there.

## Application URL and reset email

Configure these values in Apache's environment (for XAMPP, the Apache configuration loaded by `httpd.conf`):

```apache
SetEnv APP_BASE_URL "http://localhost/Del%20Carmen%20Poblacion%20Auto%20Assist"
SetEnv MAIL_FROM "no-reply@example.com"
```

Set `APP_BASE_URL` to the public base URL of the application in production, using HTTPS. Configure the PHP mail transport through your host's supported SMTP relay (XAMPP commonly uses `sendmail.ini` plus `sendmail_path` in `php.ini`). Use a sender address authorized by that relay. Restart Apache after changing its configuration.

Reset links are random, stored only as SHA-256 hashes, expire after one hour, and are limited to one send per account every ten minutes. The server returns a generic success message whether or not an account matches the submitted email.

## Google OAuth

1. Create a **Web application** OAuth client in Google Cloud Console and configure the consent screen.
2. Add this exact callback URL to the OAuth client's authorized redirect URIs:

   `http://localhost/Del%20Carmen%20Poblacion%20Auto%20Assist/php/google_auth.php`

   Use the corresponding HTTPS URL for production.
3. Add the client values to Apache's environment. Keep the secret out of the web root and source files:

```apache
SetEnv GOOGLE_CLIENT_ID "your-client-id"
SetEnv GOOGLE_CLIENT_SECRET "your-client-secret"
SetEnv GOOGLE_REDIRECT_URI "http://localhost/Del%20Carmen%20Poblacion%20Auto%20Assist/php/google_auth.php"
```

The flow uses Google's authorization-code endpoint, state validation, and PKCE. Google collects the user's credentials on Google's site; this application never asks for or stores a Google password. Only verified Google email addresses can be linked to or create customer accounts.
