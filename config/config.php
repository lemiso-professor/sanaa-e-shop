<?php
/**
 * Sana E-Shop - application configuration.
 *
 * APP_URL: leave '' to auto-detect (works on XAMPP and most hosts).
 * On live hosting you may set it, e.g. 'https://yourname.infinityfreeapp.com'
 * (no trailing slash; add the sub-folder if the app is not in the web root).
 */
// Optional per-environment overrides (never committed): see config.local.example.php
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';

define('APP_NAME', 'Sana E-Shop');
define('APP_TAGLINE', 'Discover Kenyan Creativity. Shop Without Borders.');
defined('APP_URL') || define('APP_URL', '');
defined('APP_DEBUG') || define('APP_DEBUG', true);   // live hosting: set false in config/config.local.php
define('CURRENCY', 'KES');
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024);

// Path part of the URL where the app lives, e.g. "/sana-eshop" or "".
if (APP_URL !== '') {
    $base = rtrim((string)parse_url(APP_URL, PHP_URL_PATH), '/');
} else {
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = $doc !== '' ? rtrim(str_ireplace($doc, '', ROOT_PATH), '/') : '';
}
define('BASE_PATH', $base);

date_default_timezone_set('Africa/Nairobi');
if (APP_DEBUG) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); error_reporting(E_ALL); }
