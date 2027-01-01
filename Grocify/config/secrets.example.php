<?php
/**
 * Local development secrets template.
 *
 * Copy this file to `config/secrets.php` (gitignored) for local XAMPP setup.
 * In cloud environments like Render, set these values as environment variables
 * in the dashboard instead of creating `config/secrets.php`.
 */
return [
    // Database settings (defaults work with local XAMPP MySQL)
    'DB_HOST'   => 'localhost',
    'DB_PORT'   => '3306',
    'DB_USER'   => 'root',
    'DB_PASS'   => '',
    'DB_NAME'   => 'grocify',
    'DB_SSL'    => 'false',   // Set 'true' for TiDB Cloud Serverless
    'DB_SSL_CA' => '',        // Optional path to CA certificate bundle

    // SMTP settings for PHPMailer OTP verification & password resets
    'SMTP_HOST'       => 'smtp.gmail.com',
    'SMTP_PORT'       => '587',
    'SMTP_USER'       => 'your-email@gmail.com',
    'SMTP_PASS'       => 'your-16-char-app-password',
    'SMTP_FROM_EMAIL' => 'your-email@gmail.com',
    'SMTP_FROM_NAME'  => 'Grocify',

    // App flags
    'APP_DEMO_MODE' => 'false', // Set 'true' on hosts without outbound SMTP (e.g. Render free tier)
    'APP_DEBUG'     => 'false', // Set 'true' only during local debugging
];
