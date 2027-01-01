<?php
/**
 * Shared environment/config loader.
 *
 * Priority order:
 *   1. Process environment variables (Render / Docker / shell)
 *   2. Local gitignored `config/secrets.php` (XAMPP development)
 *   3. Provided default value
 */

$GLOBALS['__grocify_secrets'] = null;

function grocify_env(string $key, $default = null) {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }

    if ($GLOBALS['__grocify_secrets'] === null) {
        $secretsFile = __DIR__ . '/secrets.php';
        $GLOBALS['__grocify_secrets'] = file_exists($secretsFile) ? require $secretsFile : [];
        if (!is_array($GLOBALS['__grocify_secrets'])) {
            $GLOBALS['__grocify_secrets'] = [];
        }
    }

    if (array_key_exists($key, $GLOBALS['__grocify_secrets']) && $GLOBALS['__grocify_secrets'][$key] !== '') {
        return $GLOBALS['__grocify_secrets'][$key];
    }

    return $default;
}

function grocify_bool(string $key, bool $default = false): bool {
    $raw = grocify_env($key, null);
    if ($raw === null) {
        return $default;
    }
    if (is_bool($raw)) {
        return $raw;
    }
    $parsed = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    return $parsed ?? $default;
}

// Configure error visibility from APP_DEBUG (always off by default in production)
if (grocify_bool('APP_DEBUG', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
