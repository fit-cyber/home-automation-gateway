# 🏠 Home Automation Gateway

Lightweight home automation gateway for Raspberry Pi — REST API + web dashboard for device control.

## Features

- 📱 **Web Dashboard** — Monitor and control devices from any browser
- 🔌 **REST API** — Full CRUD API for device management
- 🏠 **Room Organization** — Group devices by room
- 📋 **Activity Logging** — Track all device state changes
- ⚡ **Toggle Control** — Simple ON/OFF switch for each device
- 🔄 **Auto-Refresh** — Dashboard updates every 5 seconds
- 📱 **Responsive** — Works on desktop and mobile

## Quick Start

```bash
# 1. Setup (initialize database + sample devices)
php setup.php

# 2. Start server
php -S 0.0.0.0:8080 -t public/

# 3. Open dashboard
# http://localhost:8080
```

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/devices` | List all devices |
| GET | `/api/devices/:id` | Get single device |
| POST | `/api/devices` | Add new device |
| PUT | `/api/devices/:id` | Update device (control on/off) |
| DELETE | `/api/devices/:id` | Remove device |
| GET | `/api/logs` | Activity log |
| GET | `/api/stats` | Dashboard statistics |

### Control Device

```bash
# Turn ON
curl -X PUT http://localhost:8080/api/devices/1 \
  -H "Content-Type: application/json" \
  -d '{"action": "on"}'

# Turn OFF
curl -X PUT http://localhost:8080/api/devices/1 \
  -H "Content-Type: application/json" \
  -d '{"action": "off"}'

# Toggle
curl -X PUT http://localhost:8080/api/devices/1 \
  -H "Content-Type: application/json" \
  -d '{"action": "toggle"}'
```

### Add Device

```bash
curl -X POST http://localhost:8080/api/devices \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Lampu Teras",
    "type": "light",
    "room": "teras",
    "endpoint": "http://192.168.1.100/control"
  }'
```

### Filter Devices

```bash
# By room
curl http://localhost:8080/api/devices?room=ruang_tamu

# By type
curl http://localhost:8080/api/devices?type=light
```

## Device Types

| Type | Icon | Description |
|------|------|-------------|
| `light` | 💡 | Light / Lamp |
| `ac` | ❄️ | Air Conditioner |
| `fan` | 🌀 | Fan |
| `pump` | 💧 | Water Pump |
| `generic` | ⚡ | Generic device |

## Authentication

API supports key-based authentication via `X-API-Key` header:

```bash
curl http://localhost:8080/api/devices -H "X-API-Key: your-api-key"
```

Local requests (127.0.0.1) bypass authentication.

Change the API key in `config.php`:
```php
define('API_KEY', 'your-secret-key-here');
```

## Configuration

Edit `config.php`:

```php
define('DB_PATH', __DIR__ . '/database/automation.sqlite');
define('API_KEY', 'hag-default-key-change-me');
define('TIMEZONE', 'Asia/Jakarta');
```

## Architecture

```
home-automation-gateway/
├── api/
│   └── index.php          # REST API handler
├── database/
│   └── init.php            # DB schema + sample data
├── public/
│   ├── index.php           # Dashboard UI
│   └── css/
│       └── style.css       # Dashboard styles
├── config.php              # Configuration
├── setup.php               # Setup script
└── README.md
```

## Tech Stack

- **Backend:** PHP 8.0+
- **Database:** SQLite3
- **Frontend:** Vanilla HTML/CSS/JS
- **No frameworks** — zero dependencies

## Future Plans

- [ ] MQTT integration (direct device control)
- [ ] Schedule/automation rules
- [ ] Telegram bot notifications
- [ ] Multi-user support
- [ ] Device grouping / scenes
- [ ] Usage statistics & charts

## License

MIT
