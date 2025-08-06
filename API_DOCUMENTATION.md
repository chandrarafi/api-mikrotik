# MikroTik DHCP API Documentation

Complete CRUD API untuk mengelola DHCP leases di MikroTik RouterOS.

## 🔗 Base URL

```
http://localhost:8000/api/mikrotik
```

## 📖 Endpoints

### 1. **Connection Status**

```http
GET /status
```

Test koneksi ke MikroTik router.

**Response:**

```json
{
    "success": true,
    "message": "Connection successful",
    "router_info": {
        "host": "192.168.20.1",
        "port": 8728,
        "username": "admin"
    }
}
```

### 2. **Get All DHCP Leases**

```http
GET /dhcp/leases
```

Mendapatkan semua DHCP leases (tanpa ID).

**Response:**

```json
{
    "success": true,
    "message": "DHCP leases retrieved successfully",
    "data": [
        {
            "address": "192.168.20.253",
            "mac_address": "40:C2:BA:82:85:12",
            "server": "dhcp2",
            "status": "bound",
            "expires_after": "5m33s",
            "last_seen": "4m27s",
            "host_name": "DESKTOP-0ALI2I1",
            "comment": "Updated via API"
        }
    ],
    "count": 6
}
```

### 3. **Get DHCP Leases with IDs (Management)**

```http
GET /dhcp/leases/manage
```

Mendapatkan semua DHCP leases dengan ID untuk keperluan edit/delete.

**Response:**

```json
{
    "success": true,
    "message": "DHCP leases with IDs retrieved successfully",
    "data": [
        {
            "id": "*8",
            "address": "192.168.20.253",
            "mac_address": "40:C2:BA:82:85:12",
            "server": "dhcp2",
            "status": "bound",
            "expires_after": "5m33s",
            "last_seen": "4m27s",
            "host_name": "DESKTOP-0ALI2I1",
            "comment": "Updated via API",
            "client_id": "",
            "disabled": false
        }
    ],
    "count": 6
}
```

### 4. **Get Active DHCP Leases**

```http
GET /dhcp/leases/active
```

Mendapatkan hanya DHCP leases yang aktif (status: bound).

### 5. **Get DHCP Lease by IP**

```http
GET /dhcp/leases/ip/{ip}
```

Contoh: `/dhcp/leases/ip/192.168.20.253`

### 6. **Get DHCP Lease by MAC Address**

```http
GET /dhcp/leases/mac/{mac}
```

Contoh: `/dhcp/leases/mac/40:C2:BA:82:85:12`

### 7. **Get DHCP Lease by ID**

```http
GET /dhcp/leases/id/{id}
```

Contoh: `/dhcp/leases/id/*8`

---

## 🛠️ CRUD Operations

### 8. **Add DHCP Lease**

```http
POST /dhcp/leases
Content-Type: application/json
```

**Request Body:**

```json
{
    "address": "192.168.20.100",
    "mac_address": "AA:BB:CC:DD:EE:FF",
    "server": "dhcp1",
    "client_id": "",
    "comment": "Test lease via API",
    "disabled": false
}
```

**Required Fields:**

-   `address` (IP address)
-   `mac_address` (MAC address format: XX:XX:XX:XX:XX:XX)

**Optional Fields:**

-   `server` (DHCP server name)
-   `client_id` (Client ID)
-   `comment` (Comment)
-   `disabled` (boolean, default: false)

**Response:**

```json
{
    "success": true,
    "message": "DHCP lease added successfully",
    "data": {
        "address": "192.168.20.100",
        "mac_address": "AA:BB:CC:DD:EE:FF",
        "server": "dhcp1",
        "comment": "Test lease via API"
    }
}
```

### 9. **Update DHCP Lease**

```http
PUT /dhcp/leases/{id}
PATCH /dhcp/leases/{id}
Content-Type: application/json
```

**Request Body (semua field optional):**

```json
{
    "address": "192.168.20.101",
    "mac_address": "BB:CC:DD:EE:FF:AA",
    "server": "dhcp2",
    "client_id": "custom-id",
    "comment": "Updated comment",
    "disabled": false
}
```

**Response:**

```json
{
    "success": true,
    "message": "DHCP lease updated successfully",
    "data": {
        "id": "*8"
    }
}
```

### 10. **Delete DHCP Lease**

```http
DELETE /dhcp/leases/{id}
```

**Response:**

```json
{
    "success": true,
    "message": "DHCP lease deleted successfully",
    "data": {
        "id": "*1C"
    }
}
```

---

## 📝 Validation Rules

### IP Address

-   Format: Valid IPv4 address
-   Example: `192.168.1.100`

### MAC Address

-   Format: `XX:XX:XX:XX:XX:XX` atau `XX-XX-XX-XX-XX-XX`
-   Example: `AA:BB:CC:DD:EE:FF`

### Server

-   Type: String
-   Optional field

### Comment

-   Type: String
-   Optional field

---

## ⚠️ Error Responses

### Validation Error (422)

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "address": ["The address field is required."],
        "mac_address": ["The mac address format is invalid."]
    }
}
```

### Not Found (404)

```json
{
    "success": false,
    "message": "DHCP lease not found"
}
```

### Server Error (500)

```json
{
    "success": false,
    "message": "Failed to add DHCP lease",
    "error": "failure: already have static lease for this client"
}
```

---

## 🧪 Testing Examples

### cURL Examples

**Add DHCP Lease:**

```bash
curl -X POST http://localhost:8000/api/mikrotik/dhcp/leases \
  -H "Content-Type: application/json" \
  -d '{
    "address": "192.168.20.100",
    "mac_address": "AA:BB:CC:DD:EE:FF",
    "server": "dhcp1",
    "comment": "Test lease"
  }'
```

**Update DHCP Lease:**

```bash
curl -X PUT http://localhost:8000/api/mikrotik/dhcp/leases/*8 \
  -H "Content-Type: application/json" \
  -d '{
    "comment": "Updated comment"
  }'
```

**Delete DHCP Lease:**

```bash
curl -X DELETE http://localhost:8000/api/mikrotik/dhcp/leases/*8
```

### PowerShell Examples

**Get All Leases:**

```powershell
Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases" | Select-Object -ExpandProperty Content
```

**Add Lease:**

```powershell
$body = @{
    address = "192.168.20.100"
    mac_address = "AA:BB:CC:DD:EE:FF"
    server = "dhcp1"
    comment = "Test lease"
} | ConvertTo-Json

Invoke-WebRequest -Uri "http://localhost:8000/api/mikrotik/dhcp/leases" -Method POST -Body $body -ContentType "application/json"
```

---

## 🔧 Configuration

MikroTik connection settings di `.env`:

```env
MIKROTIK_HOST=192.168.20.1
MIKROTIK_PORT=8728
MIKROTIK_USERNAME=admin
MIKROTIK_PASSWORD=admin
MIKROTIK_TIMEOUT=30
```

---

## ✅ Features

-   ✅ **CRUD Operations** - Create, Read, Update, Delete
-   ✅ **Connection Testing** - Test koneksi ke MikroTik
-   ✅ **Validation** - Input validation untuk IP dan MAC address
-   ✅ **Error Handling** - Comprehensive error handling
-   ✅ **Logging** - Debug logging untuk troubleshooting
-   ✅ **Multiple Query Methods** - By IP, MAC, ID
-   ✅ **Active Lease Filter** - Filter lease aktif saja
-   ✅ **Management Mode** - List dengan ID untuk edit/delete

---

## 🏁 Status: Production Ready!

API sudah siap untuk production dengan semua operasi CRUD yang berfungsi sempurna.
