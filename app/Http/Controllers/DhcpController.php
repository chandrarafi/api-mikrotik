<?php

namespace App\Http\Controllers;

use App\Services\SimpleMikrotikApi;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class DhcpController extends Controller
{
    private $mikrotikService;

    public function __construct(SimpleMikrotikApi $mikrotikService)
    {
        $this->mikrotikService = $mikrotikService;
    }

    /**
     * Get all DHCP leases from MikroTik router
     */
    public function getLeases(): JsonResponse
    {
        try {
            $leases = $this->mikrotikService->getDhcpLeases();

            return response()->json([
                'success' => true,
                'message' => 'DHCP leases retrieved successfully',
                'data' => $leases,
                'count' => count($leases)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve DHCP leases',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get DHCP lease by IP address
     */
    public function getLeaseByIp(Request $request, string $ip): JsonResponse
    {
        try {
            $leases = $this->mikrotikService->getDhcpLeases();

            $lease = collect($leases)->firstWhere('address', $ip);

            if (!$lease) {
                return response()->json([
                    'success' => false,
                    'message' => 'DHCP lease not found for IP: ' . $ip
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'DHCP lease found',
                'data' => $lease
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve DHCP lease',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get DHCP lease by MAC address
     */
    public function getLeaseByMac(Request $request, string $mac): JsonResponse
    {
        try {
            $leases = $this->mikrotikService->getDhcpLeases();

            $lease = collect($leases)->firstWhere('mac_address', $mac);

            if (!$lease) {
                return response()->json([
                    'success' => false,
                    'message' => 'DHCP lease not found for MAC: ' . $mac
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'DHCP lease found',
                'data' => $lease
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve DHCP lease',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get active DHCP leases only
     */
    public function getActiveLeases(): JsonResponse
    {
        try {
            $leases = $this->mikrotikService->getDhcpLeases();

            $activeLeases = collect($leases)->where('status', 'bound')->values()->all();

            return response()->json([
                'success' => true,
                'message' => 'Active DHCP leases retrieved successfully',
                'data' => $activeLeases,
                'count' => count($activeLeases)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve active DHCP leases',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get connection status with MikroTik router
     */
    public function getConnectionStatus(): JsonResponse
    {
        $result = $this->mikrotikService->testConnection();

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'router_info' => [
                    'host' => $result['host'],
                    'port' => $result['port'],
                    'username' => config('mikrotik.username')
                ]
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'error' => $result['error'],
                'router_info' => [
                    'host' => $result['host'],
                    'port' => $result['port'],
                    'username' => config('mikrotik.username')
                ]
            ], 500);
        }
    }

    /**
     * Add new DHCP lease
     */
    public function addLease(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'address' => 'required|ip',
                'mac_address' => 'required|regex:/^([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})$/',
                'server' => 'nullable|string',
                'client_id' => 'nullable|string',
                'comment' => 'nullable|string',
                'disabled' => 'boolean'
            ]);

            $result = $this->mikrotikService->addDhcpLease(
                $request->input('address'),
                $request->input('mac_address'),
                $request->input('server', ''),
                $request->input('client_id', ''),
                $request->input('comment', ''),
                $request->input('disabled', false)
            );

            return response()->json([
                'success' => true,
                'message' => 'DHCP lease added successfully',
                'data' => [
                    'address' => $request->input('address'),
                    'mac_address' => $request->input('mac_address'),
                    'server' => $request->input('server'),
                    'comment' => $request->input('comment')
                ]
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to add DHCP lease',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update DHCP lease
     */
    public function updateLease(Request $request, string $id): JsonResponse
    {
        try {
            $request->validate([
                'address' => 'nullable|ip',
                'mac_address' => 'nullable|regex:/^([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})$/',
                'server' => 'nullable|string',
                'client_id' => 'nullable|string',
                'comment' => 'nullable|string',
                'disabled' => 'nullable|boolean'
            ]);

            // Prepare update data
            $updateData = [];
            if ($request->has('address')) {
                $updateData['address'] = $request->address;
            }
            if ($request->has('mac_address')) {
                $updateData['mac-address'] = $request->mac_address;
            }
            if ($request->has('server')) {
                $updateData['server'] = $request->server;
            }
            if ($request->has('client_id')) {
                $updateData['client-id'] = $request->client_id;
            }
            if ($request->has('comment')) {
                $updateData['comment'] = $request->comment;
            }
            if ($request->has('disabled')) {
                $updateData['disabled'] = $request->disabled ? 'yes' : 'no';
            }

            $result = $this->mikrotikService->updateDhcpLease($id, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'DHCP lease updated successfully',
                'data' => ['id' => $id]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update DHCP lease',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete DHCP lease
     */
    public function deleteLease(string $id): JsonResponse
    {
        try {
            $result = $this->mikrotikService->deleteDhcpLease($id);

            return response()->json([
                'success' => true,
                'message' => 'DHCP lease deleted successfully',
                'data' => ['id' => $id]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete DHCP lease',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get DHCP lease by ID
     */
    public function getLeaseById(string $id): JsonResponse
    {
        try {
            $lease = $this->mikrotikService->getDhcpLeaseById($id);

            if (!$lease) {
                return response()->json([
                    'success' => false,
                    'message' => 'DHCP lease not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'DHCP lease found',
                'data' => $lease
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve DHCP lease',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get DHCP leases with IDs for management
     */
    public function getLeasesWithIds(): JsonResponse
    {
        try {
            $leases = $this->mikrotikService->getDhcpLeasesWithIds();

            return response()->json([
                'success' => true,
                'message' => 'DHCP leases with IDs retrieved successfully',
                'data' => $leases,
                'count' => count($leases)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve DHCP leases',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
