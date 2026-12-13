<?php
/**
 * Application configuration, path constants, and brand defaults.
 */

require_once __DIR__ . '/env.php';

date_default_timezone_set('Asia/Manila');

define('APP_NAME', "Mardi's Bites & Bliss");
define('APP_TAGLINE', 'Artisanal Grazing Tables & Curated Spreads');
define('ROOT_PATH', dirname(__DIR__, 2));
define('SHARED_PATH', ROOT_PATH . '/shared');
define('MODULES_PATH', ROOT_PATH . '/modules');
define('PAGES_PATH', ROOT_PATH . '/pages');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('RECEIPTS_UPLOAD_PATH', UPLOADS_PATH . '/receipts');

// Base URL relative to web root (loaded from .env, defaulting to /Mardi-s-Bites-and-Bliss)
if (!defined('BASE_URL')) {
    $envBaseUrl = env('BASE_URL', '/Mardi-s-Bites-and-Bliss');
    define('BASE_URL', ($envBaseUrl !== null && $envBaseUrl !== '') ? rtrim($envBaseUrl, '/') : '/Mardi-s-Bites-and-Bliss');
}

define('ASSETS_URL', BASE_URL . '/assets');

// Payment & booking business defaults (used across booking flow & owner portal)
define('DOWN_PAYMENT_RATE', 0.50); // 50% down payment, 50% balance on event day
define('CURRENCY_SYMBOL', '₱');
