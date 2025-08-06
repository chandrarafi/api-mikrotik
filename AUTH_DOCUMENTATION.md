# 🔐 Authentication Documentation - MikroTik DHCP API

Sistem authentication menggunakan Laravel Sanctum dengan Bearer Token untuk melindungi semua endpoint MikroTik API.

## 🛡️ Security Overview

### **Token-Based Authentication**

-   **Type**: Bearer Token (Laravel Sanctum)
-   **Abilities**: `mikrotik:read`, `mikrotik:write`
-   **Expiration**: No expiration (configurable)
-   **Scope**: All MikroTik API endpoints protected

### **Permission Levels**

-   **mikrotik:read**: Access GET endpoints (view data)
-   **mikrotik:write**: Access POST/PUT/DELETE endpoints (modify data)

## 🚀 Getting Started

### **1. Create Demo User**

```bash
POST /api/auth/demo-user
```

**Response:**

```json
{
    "success": true,
    "message": "Demo user created successfully",
    "data": {
        "user": {
            "id": 1,
            "name": "Demo User",
            "email": "demo@mikrotik.local"
        },
        "credentials": {
            "email": "demo@mikrotik.local",
            "password": "demo123456"
        },
        "access_token": "1|abc123...",
        "token_type": "Bearer"
    }
}
```

### **2. Login to Get Token**

```bash
POST /api/auth/login
Content-Type: application/json

{
    "email": "demo@mikrotik.local",
    "password": "demo123456"
}
```

**Response:**

```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "Demo User",
            "email": "demo@mikrotik.local"
        },
        "access_token": "1|abc123def456...",
        "token_type": "Bearer",
        "abilities": ["mikrotik:read", "mikrotik:write"]
    }
}
```

## 📡 Using the API with Token

### **Headers Required**

```http
Authorization: Bearer 1|abc123def456...
Content-Type: application/json
```

### **Example: Get DHCP Leases**

```bash
curl -H "Authorization: Bearer 1|abc123def456..." \
     -H "Content-Type: application/json" \
     http://localhost:8000/api/mikrotik/dhcp/leases
```

### **Example: Add DHCP Lease**

```bash
curl -X POST \
     -H "Authorization: Bearer 1|abc123def456..." \
     -H "Content-Type: application/json" \
     -d '{"address":"192.168.1.100","mac_address":"AA:BB:CC:DD:EE:FF","comment":"Test"}' \
     http://localhost:8000/api/mikrotik/dhcp/leases
```

## 🔑 Authentication Endpoints

### **Login**

```http
POST /api/auth/login
```

**Body:**

```json
{
    "email": "user@example.com",
    "password": "password123"
}
```

### **Register**

```http
POST /api/auth/register
```

**Body:**

```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

### **Logout** (Protected)

```http
POST /api/auth/logout
Authorization: Bearer {token}
```

### **Get User Info** (Protected)

```http
GET /api/auth/me
Authorization: Bearer {token}
```

### **Refresh Token** (Protected)

```http
POST /api/auth/refresh
Authorization: Bearer {token}
```

## 🛠️ Protected Endpoints

### **Read Operations** (require `mikrotik:read`)

-   `GET /api/mikrotik/status`
-   `GET /api/mikrotik/dhcp/leases`
-   `GET /api/mikrotik/dhcp/leases/manage`
-   `GET /api/mikrotik/dhcp/leases/active`
-   `GET /api/mikrotik/dhcp/leases/ip/{ip}`
-   `GET /api/mikrotik/dhcp/leases/mac/{mac}`
-   `GET /api/mikrotik/dhcp/leases/id/{id}`

### **Write Operations** (require `mikrotik:write`)

-   `POST /api/mikrotik/dhcp/leases`
-   `PUT /api/mikrotik/dhcp/leases/{id}`
-   `PATCH /api/mikrotik/dhcp/leases/{id}`
-   `DELETE /api/mikrotik/dhcp/leases/{id}`
-   `PUT /api/mikrotik/dhcp/leases/{id}/debug`

## 🚫 Error Responses

### **401 Unauthorized** (No token or invalid token)

```json
{
    "success": false,
    "message": "Unauthorized - Token required",
    "error": "Missing or invalid Bearer token"
}
```

### **403 Forbidden** (Insufficient permissions)

```json
{
    "success": false,
    "message": "Forbidden - Insufficient token permissions",
    "error": "Token does not have 'mikrotik:write' ability",
    "required_ability": "mikrotik:write",
    "token_abilities": ["mikrotik:read"]
}
```

## 🖥️ Dashboard Authentication

### **Login Page**

```
http://localhost:8000/login
```

### **Auto-Authentication**

-   Dashboard checks for token in localStorage
-   Redirects to login if no token
-   Auto-refreshes on token expiry

### **Demo User Quick Start**

1. Open `http://localhost:8000/login`
2. Click **"Create Demo User"**
3. Credentials auto-filled
4. Click **"Sign In"**
5. Redirected to dashboard

## 🔧 Postman Setup

### **Step 1: Get Token**

1. **POST** `http://localhost:8000/api/auth/demo-user`
2. Copy `access_token` from response

### **Step 2: Set Authorization**

1. Go to **Authorization** tab
2. Type: **Bearer Token**
3. Token: `{paste_your_token}`

### **Step 3: Test Protected Endpoint**

1. **GET** `http://localhost:8000/api/mikrotik/dhcp/leases`
2. Should return DHCP leases data

## 💡 Development Tips

### **Token Management**

```javascript
// Store token
localStorage.setItem("mikrotik_token", token);

// Use token in requests
const response = await fetch("/api/mikrotik/dhcp/leases", {
    headers: {
        Authorization: `Bearer ${token}`,
        "Content-Type": "application/json",
    },
});

// Handle 401 errors
if (response.status === 401) {
    localStorage.removeItem("mikrotik_token");
    window.location.href = "/login";
}
```

### **Testing Different Users**

```bash
# Create additional users
curl -X POST http://localhost:8000/api/auth/register \
     -H "Content-Type: application/json" \
     -d '{
         "name": "Admin User",
         "email": "admin@example.com",
         "password": "admin123456",
         "password_confirmation": "admin123456"
     }'
```

## 📋 Quick Reference

### **Demo Credentials**

-   **Email**: `demo@mikrotik.local`
-   **Password**: `demo123456`

### **Token Format**

```
1|abc123def456ghi789jkl012mno345pqr678stu901vwx234
```

### **Required Headers**

```http
Authorization: Bearer {token}
Content-Type: application/json
```

## 🛡️ Security Best Practices

1. **Token Storage**: Use httpOnly cookies in production
2. **HTTPS**: Always use HTTPS in production
3. **Token Rotation**: Implement regular token refresh
4. **Ability Scoping**: Use minimal required permissions
5. **Rate Limiting**: Implement API rate limiting
6. **Logging**: Log all authentication attempts

Authentication system sudah fully functional! 🚀
