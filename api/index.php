<?php
/**
 * Home Automation Gateway - REST API
 * 
 * Endpoints:
 *   GET  /api/devices         - List all devices
 *   GET  /api/devices/{id}    - Get single device
 *   POST /api/devices         - Add new device
 *   PUT  /api/devices/{id}    - Update device (control on/off)
 *   DELETE /api/devices/{id}  - Remove device
 *   GET  /api/logs            - Activity log
 *   GET  /api/stats           - Dashboard stats
 */

require_once __DIR__ . '/../config.php';

// CORS headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// API Key authentication
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['key'] ?? '';
// Skip auth for local requests
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);
if (!$isLocal && $apiKey !== API_KEY) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

// Open database
if (!file_exists(DB_PATH)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database not found. Run: php database/init.php']);
    exit;
}

$db = new SQLite3(DB_PATH);
$db->busyTimeout(5000);
$db->exec('PRAGMA journal_mode=WAL');

// Parse request
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');
$segments = explode('/', $uri);
array_shift($segments); // remove empty first element

// Route: /api/...
if ($segments[0] !== 'api') {
    http_response_code(404);
    echo json_encode(['error' => 'Not found']);
    exit;
}

$resource = $segments[1] ?? '';
$id = $segments[2] ?? null;

try {
    switch ($resource) {
        case 'devices':
            handleDevices($db, $method, $id);
            break;
        case 'logs':
            handleLogs($db);
            break;
        case 'stats':
            handleStats($db);
            break;
        default:
            http_response_code(404);
            echo json_encode(['error' => 'Unknown endpoint']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

$db->close();

// === HANDLERS ===

function handleDevices($db, $method, $id) {
    switch ($method) {
        case 'GET':
            if ($id) {
                getDevice($db, $id);
            } else {
                listDevices($db);
            }
            break;
        case 'POST':
            addDevice($db);
            break;
        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Device ID required']);
                return;
            }
            updateDevice($db, $id);
            break;
        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'Device ID required']);
                return;
            }
            deleteDevice($db, $id);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
}

function listDevices($db) {
    $room = $_GET['room'] ?? null;
    $type = $_GET['type'] ?? null;
    
    $sql = 'SELECT * FROM devices WHERE 1=1';
    $params = [];
    
    if ($room) {
        $sql .= ' AND room = :room';
        $params[':room'] = $room;
    }
    if ($type) {
        $sql .= ' AND type = :type';
        $params[':type'] = $type;
    }
    
    $sql .= ' ORDER BY room, name';
    
    $stmt = $db->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    
    $result = $stmt->execute();
    $devices = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $devices[] = formatDevice($row);
    }
    
    echo json_encode(['devices' => $devices, 'count' => count($devices)]);
}

function getDevice($db, $id) {
    $stmt = $db->prepare('SELECT * FROM devices WHERE id = :id');
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    
    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'Device not found']);
        return;
    }
    
    echo json_encode(formatDevice($row));
}

function addDevice($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['name'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Device name is required']);
        return;
    }
    
    $stmt = $db->prepare('INSERT INTO devices (name, type, room, protocol, endpoint, mqtt_topic, gpio_pin) 
                          VALUES (:name, :type, :room, :protocol, :endpoint, :mqtt_topic, :gpio_pin)');
    $stmt->bindValue(':name', $input['name']);
    $stmt->bindValue(':type', $input['type'] ?? 'generic');
    $stmt->bindValue(':room', $input['room'] ?? 'general');
    $stmt->bindValue(':protocol', $input['protocol'] ?? 'http');
    $stmt->bindValue(':endpoint', $input['endpoint'] ?? null);
    $stmt->bindValue(':mqtt_topic', $input['mqtt_topic'] ?? null);
    $stmt->bindValue(':gpio_pin', $input['gpio_pin'] ?? null, SQLITE3_INTEGER);
    $stmt->execute();
    
    $id = $db->lastInsertRowID();
    
    echo json_encode(['success' => true, 'id' => $id, 'message' => 'Device added']);
}

function updateDevice($db, $id) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Check device exists
    $stmt = $db->prepare('SELECT * FROM devices WHERE id = :id');
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $device = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    
    if (!$device) {
        http_response_code(404);
        echo json_encode(['error' => 'Device not found']);
        return;
    }
    
    $oldStatus = $device['status'];
    $newStatus = $input['status'] ?? $oldStatus;
    $action = $input['action'] ?? null;
    
    // Toggle or explicit set
    if ($action === 'toggle') {
        $newStatus = $oldStatus ? 0 : 1;
    } elseif ($action === 'on') {
        $newStatus = 1;
    } elseif ($action === 'off') {
        $newStatus = 0;
    }
    
    // Update device
    $stmt = $db->prepare('UPDATE devices SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
    $stmt->bindValue(':status', $newStatus, SQLITE3_INTEGER);
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    
    // Log activity
    $stmt = $db->prepare('INSERT INTO activity_log (device_id, action, old_value, new_value, triggered_by) 
                          VALUES (:device_id, :action, :old_value, :new_value, :triggered_by)');
    $stmt->bindValue(':device_id', $id, SQLITE3_INTEGER);
    $stmt->bindValue(':action', $newStatus ? 'on' : 'off');
    $stmt->bindValue(':old_value', (string)$oldStatus);
    $stmt->bindValue(':new_value', (string)$newStatus);
    $stmt->bindValue(':triggered_by', $input['triggered_by'] ?? 'api');
    $stmt->execute();
    
    echo json_encode([
        'success' => true, 
        'id' => $id,
        'status' => $newStatus,
        'message' => 'Device updated'
    ]);
}

function deleteDevice($db, $id) {
    // Delete logs first
    $stmt = $db->prepare('DELETE FROM activity_log WHERE device_id = :id');
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    
    $stmt = $db->prepare('DELETE FROM devices WHERE id = :id');
    $stmt->bindValue(':id', $id, SQLITE3_INTEGER);
    $stmt->execute();
    
    if ($db->changes() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Device not found']);
        return;
    }
    
    echo json_encode(['success' => true, 'message' => 'Device deleted']);
}

function handleLogs($db) {
    $limit = min((int)($_GET['limit'] ?? 50), 200);
    $deviceId = $_GET['device_id'] ?? null;
    
    $sql = 'SELECT l.*, d.name as device_name FROM activity_log l 
            LEFT JOIN devices d ON l.device_id = d.id WHERE 1=1';
    $params = [];
    
    if ($deviceId) {
        $sql .= ' AND l.device_id = :device_id';
        $params[':device_id'] = $deviceId;
    }
    
    $sql .= ' ORDER BY l.created_at DESC LIMIT :limit';
    
    $stmt = $db->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $limit, SQLITE3_INTEGER);
    
    $result = $stmt->execute();
    $logs = [];
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $logs[] = $row;
    }
    
    echo json_encode(['logs' => $logs, 'count' => count($logs)]);
}

function handleStats($db) {
    $total = $db->querySingle('SELECT COUNT(*) FROM devices');
    $online = $db->querySingle('SELECT COUNT(*) FROM devices WHERE is_online = 1');
    $active = $db->querySingle('SELECT COUNT(*) FROM devices WHERE status = 1');
    $rooms = $db->querySingle('SELECT COUNT(DISTINCT room) FROM devices');
    $todayActions = $db->querySingle("SELECT COUNT(*) FROM activity_log WHERE date(created_at) = date('now')");
    
    echo json_encode([
        'total_devices' => (int)$total,
        'online' => (int)$online,
        'active' => (int)$active,
        'offline' => (int)($total - $online),
        'rooms' => (int)$rooms,
        'actions_today' => (int)$todayActions,
    ]);
}

function formatDevice($row) {
    return [
        'id' => (int)$row['id'],
        'name' => $row['name'],
        'type' => $row['type'],
        'room' => $row['room'],
        'status' => (int)$row['status'],
        'status_label' => (int)$row['status'] ? 'ON' : 'OFF',
        'is_online' => (int)$row['is_online'],
        'protocol' => $row['protocol'],
        'endpoint' => $row['endpoint'],
        'mqtt_topic' => $row['mqtt_topic'],
        'updated_at' => $row['updated_at'],
    ];
}
