<?php
/**
 * Home Automation Gateway - Configuration
 */

// Database
define('DB_PATH', __DIR__ . '/database/automation.sqlite');

// API Authentication
define('API_KEY', 'hag-default-key-change-me');

// Server
define('PORT', 8080);
define('TIMEZONE', 'Asia/Jakarta');

// Setup timezone
date_default_timezone_set(TIMEZONE);
