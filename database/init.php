<?php
/**
 * Database initialization - run once to create tables
 */
require_once __DIR__ . '/../config.php';

// Create database directory if not exists
$dbDir = dirname(DB_PATH);
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
}

$db = new SQLite3(DB_PATH);
$db->busyTimeout(5000);
$db->exec('PRAGMA journal_mode=WAL');

// Devices table
$db->exec('CREATE TABLE IF NOT EXISTS devices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR NOT NULL,
    type VARCHAR NOT NULL DEFAULT "generic",
    room VARCHAR DEFAULT "general",
    gpio_pin INTEGER,
    mqtt_topic VARCHAR,
    protocol VARCHAR DEFAULT "http",
    endpoint VARCHAR,
    status INTEGER DEFAULT 0,
    is_online INTEGER DEFAULT 1,
    last_seen DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
)');

// Activity log table
$db->exec('CREATE TABLE IF NOT EXISTS activity_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    device_id INTEGER NOT NULL,
    action VARCHAR NOT NULL,
    old_value VARCHAR,
    new_value VARCHAR,
    triggered_by VARCHAR DEFAULT "manual",
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (device_id) REFERENCES devices(id)
)');

// Insert sample devices if empty
$count = $db->querySingle('SELECT COUNT(*) FROM devices');
if ($count == 0) {
    $samples = [
        ['Lampu Ruang Tamu', 'light', 'ruang_tamu'],
        ['Lampu Kamar', 'light', 'kamar'],
        ['AC Ruang Tamu', 'ac', 'ruang_tamu'],
        ['Pompa Air', 'pump', 'dapur'],
        ['Kipas Angin', 'fan', 'kamar'],
    ];
    $stmt = $db->prepare('INSERT INTO devices (name, type, room) VALUES (:name, :type, :room)');
    foreach ($samples as $s) {
        $stmt->bindValue(':name', $s[0]);
        $stmt->bindValue(':type', $s[1]);
        $stmt->bindValue(':room', $s[2]);
        $stmt->execute();
    }
    echo "Inserted 5 sample devices.\n";
}

$db->close();
echo "Database initialized: " . DB_PATH . "\n";
