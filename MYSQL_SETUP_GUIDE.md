# 🗄️ MySQL Database Setup Guide - MikroTik DHCP API

Complete guide untuk setup MySQL database dengan user authentication untuk MikroTik DHCP API.

## 📋 Overview

Sistem menggunakan:

-   **Database**: MySQL (via Laravel)
-   **Authentication**: Laravel Sanctum
-   **Users**: Pre-seeded dengan 5 user role berbeda
-   **Tokens**: Personal Access Tokens untuk API authentication

## 🚀 Quick Setup

### **1. Run Migrations**

```bash
php artisan migrate
```

### **2. Seed Users**

```bash
php artisan db:seed --class=UserSeeder
```

### **3. Test Authentication**

```bash
# Test login
curl -X POST http://localhost:8000/api/auth/login \
     -H "Content-Type: application/json" \
     -d '{"email":"demo@mikrotik.local","password":"demo123456"}'
```

## 👥 Pre-Created Users

### **Database Seeder** memuat 5 users:

| **Role**             | **Email**                 | **Password**     | **Description**        |
| -------------------- | ------------------------- | ---------------- | ---------------------- |
| **Administrator**    | `admin@mikrotik.local`    | `admin123456`    | Full admin access      |
| **Demo User**        | `demo@mikrotik.local`     | `demo123456`     | For testing/demo       |
| **MikroTik Manager** | `mikrotik@example.com`    | `mikrotik123456` | Network management     |
| **Network Admin**    | `network@admin.local`     | `network123456`  | Network administration |
| **Read Only**        | `readonly@mikrotik.local` | `readonly123`    | View-only access       |

## 🗃️ Database Tables

### **Users Table** (`users`)

```sql
CREATE TABLE `users` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(255) NOT NULL,
    `email` varchar(255) NOT NULL,
    `email_verified_at` timestamp NULL DEFAULT NULL,
    `password` varchar(255) NOT NULL,
    `remember_token` varchar(100) DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`)
);
```

### **Personal Access Tokens Table** (`personal_access_tokens`)

```sql
CREATE TABLE `personal_access_tokens` (
    `id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `tokenable_type` varchar(255) NOT NULL,
    `tokenable_id` bigint unsigned NOT NULL,
    `name` varchar(255) NOT NULL,
    `token` varchar(64) NOT NULL,
    `abilities` text,
    `last_used_at` timestamp NULL DEFAULT NULL,
    `expires_at` timestamp NULL DEFAULT NULL,
    `created_at` timestamp NULL DEFAULT NULL,
    `updated_at` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
    KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
);
```

## 📝 UserSeeder Details

### **File**: `database/seeders/UserSeeder.php`

**Features:**

-   **updateOrCreate()**: Prevents duplicate users
-   **Hash::make()**: Secure password hashing
-   **email_verified_at**: Pre-verified emails
-   **Console output**: Shows created users table

### **Usage:**

```bash
# Run specific seeder
php artisan db:seed --class=UserSeeder

# Run all seeders
php artisan db:seed

# Reset and re-seed
php artisan migrate:fresh --seed
```

## 🔑 Authentication Flow

### **1. User Login**

```http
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
        "access_token": "1|abc123...",
        "token_type": "Bearer",
        "abilities": ["mikrotik:read", "mikrotik:write"]
    }
}
```

### **2. API Access**

```http
GET /api/mikrotik/dhcp/leases
Authorization: Bearer 1|abc123...
```

### **3. Token Storage**

-   **Database**: `personal_access_tokens` table
-   **Abilities**: `mikrotik:read`, `mikrotik:write`
-   **Expiration**: No expiration (configurable)

## 🛠️ Development Commands

### **Check Users in Database**

```bash
php artisan tinker
>>> App\Models\User::all()->pluck('name', 'email');
```

### **Manually Create User**

```bash
php artisan tinker
>>> App\Models\User::create([
    'name' => 'Test User',
    'email' => 'test@example.com',
    'password' => Hash::make('password123'),
    'email_verified_at' => now()
]);
```

### **Create Token for User**

```bash
php artisan tinker
>>> $user = App\Models\User::find(1);
>>> $token = $user->createToken('api-token', ['mikrotik:read', 'mikrotik:write']);
>>> echo $token->plainTextToken;
```

### **Check Active Tokens**

```bash
php artisan tinker
>>> Laravel\Sanctum\PersonalAccessToken::with('tokenable')->get();
```

## 🔧 Configuration

### **Database Config** (`.env`)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### **Sanctum Config** (`config/sanctum.php`)

```php
'expiration' => null,  // No expiration
'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),
```

## 🧪 Testing MySQL Setup

### **1. Quick Test Script**

```php
// Check if users exist
$users = App\Models\User::count();
echo "Total users: " . $users;

// Test password
$user = App\Models\User::where('email', 'demo@mikrotik.local')->first();
$valid = Hash::check('demo123456', $user->password);
echo "Password valid: " . ($valid ? 'YES' : 'NO');
```

### **2. Test Authentication API**

```bash
# Test all users
for email in "admin@mikrotik.local" "demo@mikrotik.local" "mikrotik@example.com"
do
    echo "Testing $email..."
    curl -X POST http://localhost:8000/api/auth/login \
         -H "Content-Type: application/json" \
         -d "{\"email\":\"$email\",\"password\":\"password\"}"
done
```

### **3. Dashboard Test**

1. Open `http://localhost:8000/login`
2. Use any seeded credentials
3. Should redirect to dashboard after login

## 🚨 Troubleshooting

### **Migration Issues**

```bash
# Check migration status
php artisan migrate:status

# Rollback and re-run
php artisan migrate:rollback
php artisan migrate
```

### **Seeder Issues**

```bash
# Clear cache and re-seed
php artisan config:clear
php artisan cache:clear
php artisan db:seed --class=UserSeeder
```

### **Authentication Issues**

```bash
# Check if Sanctum is working
php artisan route:list | grep auth

# Clear all tokens
php artisan tinker
>>> Laravel\Sanctum\PersonalAccessToken::truncate();
```

### **Database Connection Issues**

```bash
# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check database config
php artisan config:show database
```

## 📊 User Management

### **Add New User** (via Seeder)

```php
// In UserSeeder.php
User::updateOrCreate(
    ['email' => 'newuser@example.com'],
    [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => Hash::make('password123'),
        'email_verified_at' => now(),
    ]
);
```

### **User Roles** (Future Enhancement)

```php
// Can be extended with roles/permissions
$user->assignRole('mikrotik-admin');
$user->givePermissionTo('manage-dhcp');
```

## ✅ Verification Checklist

-   [ ] Database connection working
-   [ ] Migrations completed
-   [ ] UserSeeder executed successfully
-   [ ] 5 users created in database
-   [ ] Login API returns valid tokens
-   [ ] Tokens work with protected endpoints
-   [ ] Dashboard authentication working
-   [ ] Password hashing verified

## 🎯 Next Steps

1. **Production Setup**: Configure proper database credentials
2. **Backup Strategy**: Setup database backups
3. **User Management**: Add user registration/management UI
4. **Role-Based Access**: Implement different permission levels
5. **Token Management**: Add token expiration/refresh logic

**🎉 MySQL Database dengan User Authentication sudah fully functional!** 🚀
