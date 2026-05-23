<?php
/**
 * Home Automation Gateway - Setup Script
 * Run: php setup.php
 */
require_once __DIR__ . '/config.php';

echo "🏠 Home Automation Gateway - Setup\n";
echo "====================================\n\n";

// Check PHP version
echo "PHP Version: " . PHP_VERSION . "\n";
if (PHP_VERSION_ID < 80000) {
    echo "⚠️  Warning: PHP 8.0+ recommended\n";
}

// Check SQLite3 extension
if (!extension_loaded('sqlite3')) {
    echo "❌ SQLite3 extension not found!\n";
    echo "   Install: sudo apt install php8.2-sqlite3\n";
    exit(1);
}
echo "✅ SQLite3 extension loaded\n";

// Check JSON extension
if (!extension_loaded('json')) {
    echo "❌ JSON extension not found!\n";
    exit(1);
}
echo "✅ JSON extension loaded\n";

// Create database directory
$dbDir = dirname(DB_PATH);
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
    echo "✅ Created database directory\n";
}

// Initialize database
require_once __DIR__ . '/database/init.php';
echo "✅ Database initialized\n";

// Set permissions
chmod(DB_PATH, 0666);
echo "✅ Database permissions set\n";

echo "\n====================================\n";
echo "✅ Setup complete!\n";
echo "\nStart the server:\n";
echo "  php -S 0.0.0.0:8080 -t public/\n";
echo "\nOr with PHP built-in server:\n";
echo "  php -S 0.0.0.0:8080 -t public/ api/index.php\n";
echo "\nAccess:\n";
echo "  Dashboard: http://localhost:8080\n";
echo "  API:       http://localhost:8080/api/devices\n";
echo "\n⚠️  Remember to change API_KEY in config.php!\n";
