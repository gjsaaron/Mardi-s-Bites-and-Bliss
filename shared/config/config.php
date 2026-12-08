<?php
/**
 * Application configuration, path constants, and brand defaults.
 */

define('APP_NAME', "Mardi's Bites & Bliss");
define('APP_TAGLINE', 'Artisanal Grazing Tables & Curated Spreads');
define('ROOT_PATH', dirname(__DIR__, 2));
define('SHARED_PATH', ROOT_PATH . '/shared');
define('MODULES_PATH', ROOT_PATH . '/modules');
define('PAGES_PATH', ROOT_PATH . '/pages');

// Base URL relative to htdocs (adjust if deployed to web root)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/Mardi-s-Bites-and-Bliss');
}

define('ASSETS_URL', BASE_URL . '/assets');

// Payment & booking business defaults (used across booking flow & owner portal)
define('DOWN_PAYMENT_RATE', 0.50); // 50% down payment, 50% balance on event day
define('CURRENCY_SYMBOL', '₱');
