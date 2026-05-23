<?php
/**
 * Home Automation Gateway - Dashboard
 */
require_once __DIR__ . '/../config.php';

// Check if DB exists
$dbExists = file_exists(DB_PATH);
if (!$dbExists) {
    // Auto-init
    require_once __DIR__ . '/../database/init.php';
}

$db = new SQLite3(DB_PATH);
$db->busyTimeout(5000);

// Get devices
$result = $db->query('SELECT * FROM devices ORDER BY room, name');
$devices = [];
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $devices[] = $row;
}

// Get recent logs
$logs = $db->query('SELECT l.*, d.name as device_name FROM activity_log l 
                    LEFT JOIN devices d ON l.device_id = d.id 
                    ORDER BY l.created_at DESC LIMIT 20');
$recentLogs = [];
while ($row = $logs->fetchArray(SQLITE3_ASSOC)) {
    $recentLogs[] = $row;
}

// Stats
$totalDevices = count($devices);
$activeDevices = count(array_filter($devices, fn($d) => $d['status']));
$rooms = array_unique(array_column($devices, 'room'));

$db->close();

// Icons by type
$typeIcons = [
    'light' => '💡',
    'ac' => '❄️',
    'fan' => '🌀',
    'pump' => '💧',
    'generic' => '⚡',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home Automation Gateway</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏠</text></svg>">
</head>
<body>
    <header>
        <div class="header-content">
            <h1>🏠 Home Automation Gateway</h1>
            <span class="status-badge online">● Online</span>
        </div>
        <p class="subtitle">Smart Home Controller • v0.1</p>
    </header>

    <main class="container">
        <!-- Stats Cards -->
        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📱</div>
                <div class="stat-info">
                    <span class="stat-number"><?= $totalDevices ?></span>
                    <span class="stat-label">Total Devices</span>
                </div>
            </div>
            <div class="stat-card active">
                <div class="stat-icon">🟢</div>
                <div class="stat-info">
                    <span class="stat-number"><?= $activeDevices ?></span>
                    <span class="stat-label">Active</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🔴</div>
                <div class="stat-info">
                    <span class="stat-number"><?= $totalDevices - $activeDevices ?></span>
                    <span class="stat-label">Inactive</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🏠</div>
                <div class="stat-info">
                    <span class="stat-number"><?= count($rooms) ?></span>
                    <span class="stat-label">Rooms</span>
                </div>
            </div>
        </section>

        <!-- Filter by Room -->
        <section class="filter-bar">
            <button class="filter-btn active" data-room="all">All Rooms</button>
            <?php foreach ($rooms as $room): ?>
                <button class="filter-btn" data-room="<?= htmlspecialchars($room) ?>">
                    <?= ucwords(str_replace('_', ' ', $room)) ?>
                </button>
            <?php endforeach; ?>
        </section>

        <!-- Devices Grid -->
        <section class="devices-grid" id="devicesGrid">
            <?php foreach ($devices as $device): ?>
                <?php
                    $icon = $typeIcons[$device['type']] ?? '⚡';
                    $isOn = (int)$device['status'];
                    $roomLabel = ucwords(str_replace('_', ' ', $device['room']));
                ?>
                <div class="device-card <?= $isOn ? 'on' : 'off' ?>" 
                     data-device-id="<?= $device['id'] ?>" 
                     data-room="<?= $device['room'] ?>">
                    <div class="device-header">
                        <span class="device-icon"><?= $icon ?></span>
                        <span class="device-status <?= $isOn ? 'on' : 'off' ?>">
                            <?= $isOn ? 'ON' : 'OFF' ?>
                        </span>
                    </div>
                    <div class="device-info">
                        <h3><?= htmlspecialchars($device['name']) ?></h3>
                        <span class="device-room"><?= $roomLabel ?></span>
                    </div>
                    <div class="device-controls">
                        <button class="toggle-btn <?= $isOn ? 'on' : 'off' ?>" 
                                onclick="toggleDevice(<?= $device['id'] ?>, this)">
                            <span class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>

        <!-- Add Device Button -->
        <div class="add-device-section">
            <button class="add-btn" onclick="showAddModal()">+ Add Device</button>
        </div>

        <!-- Activity Log -->
        <section class="log-section">
            <h2>📋 Recent Activity</h2>
            <div class="log-list" id="logList">
                <?php if (empty($recentLogs)): ?>
                    <div class="log-empty">No activity yet</div>
                <?php else: ?>
                    <?php foreach ($recentLogs as $log): ?>
                        <div class="log-item">
                            <span class="log-action <?= $log['action'] ?>">
                                <?= $log['action'] === 'on' ? '🟢' : '🔴' ?>
                                <?= strtoupper($log['action']) ?>
                            </span>
                            <span class="log-device"><?= htmlspecialchars($log['device_name'] ?? 'Unknown') ?></span>
                            <span class="log-time"><?= $log['created_at'] ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- Add Device Modal -->
    <div class="modal" id="addModal">
        <div class="modal-content">
            <h2>Add New Device</h2>
            <form id="addDeviceForm">
                <div class="form-group">
                    <label>Device Name</label>
                    <input type="text" name="name" placeholder="e.g. Lampu Teras" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="light">💡 Light</option>
                        <option value="ac">❄️ AC</option>
                        <option value="fan">🌀 Fan</option>
                        <option value="pump">💧 Pump</option>
                        <option value="generic">⚡ Generic</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Room</label>
                    <input type="text" name="room" placeholder="e.g. ruang_tamu" value="general">
                </div>
                <div class="form-group">
                    <label>Endpoint (optional)</label>
                    <input type="text" name="endpoint" placeholder="http://192.168.1.100/control">
                </div>
                <div class="form-group">
                    <label>MQTT Topic (optional)</label>
                    <input type="text" name="mqtt_topic" placeholder="home/room/light">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="hideAddModal()">Cancel</button>
                    <button type="submit" class="btn-submit">Add Device</button>
                </div>
            </form>
        </div>
    </div>

    <footer>
        <p>Home Automation Gateway v0.1 • Powered by Raspberry Pi</p>
    </footer>

    <script>
        // Auto-refresh every 5s
        setInterval(() => location.reload(), 5000);

        // Toggle device
        async function toggleDevice(id, btn) {
            btn.disabled = true;
            try {
                const res = await fetch(`/api/devices/${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'toggle', triggered_by: 'dashboard' })
                });
                const data = await res.json();
                if (data.success) {
                    location.reload();
                }
            } catch (e) {
                console.error('Toggle failed:', e);
            }
            btn.disabled = false;
        }

        // Room filter
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                const room = btn.dataset.room;
                document.querySelectorAll('.device-card').forEach(card => {
                    card.style.display = (room === 'all' || card.dataset.room === room) ? '' : 'none';
                });
            });
        });

        // Add device modal
        function showAddModal() { document.getElementById('addModal').classList.add('show'); }
        function hideAddModal() { document.getElementById('addModal').classList.remove('show'); }

        document.getElementById('addDeviceForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const data = {
                name: form.name.value,
                type: form.type.value,
                room: form.room.value,
                endpoint: form.endpoint.value || null,
                mqtt_topic: form.mqtt_topic.value || null,
            };
            try {
                const res = await fetch('/api/devices', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                if (res.ok) {
                    location.reload();
                }
            } catch (e) {
                console.error('Add failed:', e);
            }
        });
    </script>
</body>
</html>
