<?php
/**
 * Application configuration and path constants.
 */

define('APP_NAME', "Mardi's Bites and Bliss");
define('ROOT_PATH', dirname(__DIR__, 2));
define('SHARED_PATH', ROOT_PATH . '/shared');

// Base URL relative to htdocs (adjust if deployed to web root)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/Mardi-s-Bites-and-Bliss');
}
