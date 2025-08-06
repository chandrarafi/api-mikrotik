<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DhcpController;
use App\Http\Controllers\AuthController;

// Authentication Routes (Public)
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/demo-user', [AuthController::class, 'createDemoUser']);
});

// Protected Authentication Routes
Route::middleware('auth:sanctum')->prefix('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// MikroTik DHCP API Routes (Protected)
Route::middleware('auth:sanctum')->prefix('mikrotik')->group(function () {
    // Connection status (require mikrotik:read ability)
    Route::middleware('ability:mikrotik:read')->get('/status', [DhcpController::class, 'getConnectionStatus']);

    // DHCP Leases - READ Operations (require mikrotik:read ability)
    Route::middleware('ability:mikrotik:read')->prefix('dhcp')->group(function () {
        // Get all DHCP leases
        Route::get('/leases', [DhcpController::class, 'getLeases']);

        // Get DHCP leases with IDs for management
        Route::get('/leases/manage', [DhcpController::class, 'getLeasesWithIds']);

        // Get active DHCP leases only
        Route::get('/leases/active', [DhcpController::class, 'getActiveLeases']);

        // Get DHCP lease by IP address
        Route::get('/leases/ip/{ip}', [DhcpController::class, 'getLeaseByIp']);

        // Get DHCP lease by MAC address
        Route::get('/leases/mac/{mac}', [DhcpController::class, 'getLeaseByMac']);

        // Get DHCP lease by ID
        Route::get('/leases/id/{id}', [DhcpController::class, 'getLeaseById']);
    });

    // DHCP Leases - WRITE Operations (require mikrotik:write ability)
    Route::middleware('ability:mikrotik:write')->prefix('dhcp')->group(function () {
        // Create new DHCP lease
        Route::post('/leases', [DhcpController::class, 'addLease']);

        // Update DHCP lease
        Route::put('/leases/{id}', [DhcpController::class, 'updateLease']);
        Route::patch('/leases/{id}', [DhcpController::class, 'updateLease']);

        // Delete DHCP lease
        Route::delete('/leases/{id}', [DhcpController::class, 'deleteLease']);

        // Debug endpoint for testing update
        Route::put('/leases/{id}/debug', [DhcpController::class, 'debugUpdate']);
    });
});
