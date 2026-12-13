<?php
/**
 * Top navigation wrapper for modular pages.
 */
require_once __DIR__ . '/config/config.php';
$currentPage = $currentPage ?? strtolower((string) ($pageName ?? 'home'));
require SHARED_PATH . '/components/navbar.php';
