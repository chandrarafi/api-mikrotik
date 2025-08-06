<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DhcpController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// MikroTik DHCP API Routes
Route::prefix('mikrotik')->group(function () {
    // Connection status
    Route::get('/status', [DhcpController::class, 'getConnectionStatus']);

    // DHCP Leases
    Route::prefix('dhcp')->group(function () {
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

        // CRUD Operations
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
