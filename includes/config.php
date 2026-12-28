<?php
declare(strict_types=1);

if (defined('SHAHJI_CONFIG_LOADED')) {
    return;
}
define('SHAHJI_CONFIG_LOADED', true);
define('SHAHJI_ROOT', dirname(__DIR__));

/**
 * Load key=value pairs from .env file into environment (does not override existing env vars).
 */
function load_env_file(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));

        // Strip surrounding quotes if present
        $len = strlen($val);
        if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
            $val = substr($val, 1, -1);
        }

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

load_env_file(SHAHJI_ROOT . '/.env');

function env(string $key, $default = null)
{
    $val = $_ENV[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    return $val;
}

function app_config(string $key, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = [
            'app_name'                => (string)env('APP_NAME', 'Shahji Jewellers'),
            'app_env'                 => (string)env('APP_ENV', 'local'),
            'app_debug'               => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
            'app_url'                 => rtrim((string)env('APP_URL', 'http://localhost/Shahji-Jewellers-main'), '/'),
            'timezone'                => (string)env('APP_TIMEZONE', 'Asia/Kolkata'),
            'db_host'                 => (string)env('DB_HOST', '127.0.0.1'),
            'db_port'                 => (int)env('DB_PORT', 3306),
            'db_name'                 => (string)env('DB_NAME', 'shahji'),
            'db_user'                 => (string)env('DB_USER', 'root'),
            'db_pass'                 => (string)(getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($_ENV['DB_PASS'] ?? '')),
            'currency_symbol'         => (string)env('CURRENCY_SYMBOL', '₹'),
            'currency_code'           => (string)env('CURRENCY_CODE', 'INR'),
            'gst_rate'                => (float)env('GST_RATE_PERCENT', 3),
            'shipping_flat_fee'       => (float)env('SHIPPING_FLAT_FEE', 199),
            'free_shipping_threshold' => (float)env('FREE_SHIPPING_THRESHOLD', 25000),
            'payment_provider'        => strtolower((string)env('PAYMENT_PROVIDER', 'mock')),
            'razorpay_key_id'         => (string)env('RAZORPAY_KEY_ID', ''),
            'razorpay_key_secret'     => (string)env('RAZORPAY_KEY_SECRET', ''),
            'razorpay_webhook_secret' => (string)env('RAZORPAY_WEBHOOK_SECRET', ''),
            'stripe_publishable_key'  => (string)env('STRIPE_PUBLISHABLE_KEY', ''),
            'stripe_secret_key'       => (string)env('STRIPE_SECRET_KEY', ''),
            'stripe_webhook_secret'   => (string)env('STRIPE_WEBHOOK_SECRET', ''),
            'mail_host'               => (string)env('MAIL_HOST', ''),
            'mail_from_address'       => (string)env('MAIL_FROM_ADDRESS', 'info@shahji.com'),
            'mail_from_name'          => (string)env('MAIL_FROM_NAME', 'Shahji Jewellers'),
        ];
    }
    return $config[$key] ?? $default;
}

date_default_timezone_set(app_config('timezone', 'Asia/Kolkata'));

if (app_config('app_debug', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

function start_secure_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('SHAHJISESSID');
    session_start();
}

start_secure_session();
