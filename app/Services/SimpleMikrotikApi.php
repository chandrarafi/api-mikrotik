<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class SimpleMikrotikApi
{
    private $host;
    private $port;
    private $username;
    private $password;
    private $timeout;
    private $socket;
    private $debug = true;

    public function __construct()
    {
        $this->host = config('mikrotik.host');
        $this->port = config('mikrotik.port');
        $this->username = config('mikrotik.username');
        $this->password = config('mikrotik.password');
        $this->timeout = config('mikrotik.timeout');
    }

    /**
     * Connect to MikroTik router
     */
    public function connect()
    {
        if ($this->debug) {
            Log::info("Connecting to {$this->host}:{$this->port}");
        }

        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);

        if (!$this->socket) {
            throw new Exception("Connection failed: $errstr ($errno)");
        }

        $this->login();
        return $this;
    }

    /**
     * Simple login implementation
     */
    private function login()
    {
        // Send login command
        $this->writeCommand('/login');
        $this->writeAttribute('name', $this->username);
        $this->writeAttribute('password', $this->password);
        $this->writeCommand('');

        // Read response
        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("Login response: " . json_encode($response));
        }

        // Check for success
        if (empty($response) || !in_array('!done', $response)) {
            throw new Exception('Login failed');
        }

        if ($this->debug) {
            Log::info("Login successful");
        }
    }

    /**
     * Get DHCP leases
     */
    public function getDhcpLeases()
    {
        if (!$this->socket) {
            $this->connect();
        }

        // Send DHCP leases command
        $this->writeCommand('/ip/dhcp-server/lease/print');
        $this->writeCommand('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("DHCP response: " . json_encode($response));
        }

        return $this->parseDhcpLeases($response);
    }

    /**
     * Parse DHCP leases from response
     */
    private function parseDhcpLeases($response)
    {
        $leases = [];
        $current = [];

        foreach ($response as $line) {
            if ($line === '!re') {
                if (!empty($current)) {
                    $leases[] = $this->formatLease($current);
                    $current = [];
                }
            } elseif ($line === '!done') {
                if (!empty($current)) {
                    $leases[] = $this->formatLease($current);
                }
                break;
            } elseif (strpos($line, '=') === 0) {
                $parts = explode('=', substr($line, 1), 2);
                if (count($parts) === 2) {
                    $current[$parts[0]] = $parts[1];
                }
            }
        }

        if ($this->debug) {
            Log::info("Found " . count($leases) . " DHCP leases");
        }

        return $leases;
    }

    /**
     * Add DHCP lease
     */
    public function addDhcpLease($address, $macAddress, $server = '', $clientId = '', $comment = '', $disabled = false)
    {
        if (!$this->socket) {
            $this->connect();
        }

        // Send add command
        $this->writeCommand('/ip/dhcp-server/lease/add');
        $this->writeAttribute('address', $address);
        $this->writeAttribute('mac-address', $macAddress);

        if (!empty($server)) {
            $this->writeAttribute('server', $server);
        }

        if (!empty($clientId)) {
            $this->writeAttribute('client-id', $clientId);
        }

        if (!empty($comment)) {
            $this->writeAttribute('comment', $comment);
        }

        if ($disabled) {
            $this->writeAttribute('disabled', 'yes');
        }

        $this->writeCommand('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("Add DHCP lease response: " . json_encode($response));
        }

        // Check for success
        $errorMessage = null;
        foreach ($response as $line) {
            if (strpos($line, '!trap') !== false) {
                // Error occurred, look for message in next lines
                continue;
            }
            if (strpos($line, '=message=') !== false) {
                $errorMessage = substr($line, 9); // Remove "=message="
            }
            if (strpos($line, '!done') !== false) {
                if ($errorMessage) {
                    throw new Exception('Failed to add DHCP lease: ' . $errorMessage);
                }
                return true;
            }
        }

        return true;
    }

    /**
     * Update DHCP lease
     */
    public function updateDhcpLease($id, $data)
    {
        if (!$this->socket) {
            $this->connect();
        }

        if ($this->debug) {
            Log::info("Updating DHCP lease ID: $id with data: " . json_encode($data));
        }

        // Send set command
        $this->writeCommand('/ip/dhcp-server/lease/set');
        $this->writeAttribute('.id', $id);

        foreach ($data as $key => $value) {
            // Allow empty strings but not null values
            if ($value !== null && $value !== '') {
                $this->writeAttribute($key, $value);
                if ($this->debug) {
                    Log::info("Setting attribute: $key = $value");
                }
            } elseif ($value === '') {
                // Allow setting empty values for clearing fields
                $this->writeAttribute($key, '');
                if ($this->debug) {
                    Log::info("Clearing attribute: $key (empty value)");
                }
            }
        }

        $this->writeCommand('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("Update DHCP lease response: " . json_encode($response));
        }

        // Check for success - improved error handling
        $errorMessage = null;
        foreach ($response as $line) {
            if (strpos($line, '!trap') !== false) {
                // Look for error message
                continue;
            }
            if (strpos($line, '=message=') !== false) {
                $errorMessage = substr($line, 9); // Remove "=message="
            }
            if (strpos($line, '!done') !== false) {
                if ($errorMessage) {
                    throw new Exception('Failed to update DHCP lease: ' . $errorMessage);
                }
                return true;
            }
        }

        return true;
    }

    /**
     * Delete DHCP lease
     */
    public function deleteDhcpLease($id)
    {
        if (!$this->socket) {
            $this->connect();
        }

        // Send remove command
        $this->writeCommand('/ip/dhcp-server/lease/remove');
        $this->writeAttribute('.id', $id);
        $this->writeCommand('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("Delete DHCP lease response: " . json_encode($response));
        }

        // Check for success
        foreach ($response as $line) {
            if (strpos($line, '!trap') !== false) {
                throw new Exception('Failed to delete DHCP lease');
            }
        }

        return true;
    }

    /**
     * Get DHCP lease by ID
     */
    public function getDhcpLeaseById($id)
    {
        if (!$this->socket) {
            $this->connect();
        }

        // Send print command with specific ID using where clause
        $this->writeCommand('/ip/dhcp-server/lease/print');
        $this->writeAttribute('?#', '*0'); // Use numeric ID format
        $this->writeAttribute('?.id', $id);
        $this->writeCommand('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("Get DHCP lease by ID response: " . json_encode($response));
        }

        $leases = $this->parseDhcpLeasesWithIds($response);

        return !empty($leases) ? $leases[0] : null;
    }

    /**
     * Get DHCP leases with IDs for editing
     */
    public function getDhcpLeasesWithIds()
    {
        if (!$this->socket) {
            $this->connect();
        }

        // Send DHCP leases command
        $this->writeCommand('/ip/dhcp-server/lease/print');
        $this->writeCommand('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("DHCP response with IDs: " . json_encode($response));
        }

        return $this->parseDhcpLeasesWithIds($response);
    }

    /**
     * Parse DHCP leases with IDs from response
     */
    private function parseDhcpLeasesWithIds($response)
    {
        $leases = [];
        $current = [];

        foreach ($response as $line) {
            if ($line === '!re') {
                if (!empty($current)) {
                    $leases[] = $this->formatLeaseWithId($current);
                    $current = [];
                }
            } elseif ($line === '!done') {
                if (!empty($current)) {
                    $leases[] = $this->formatLeaseWithId($current);
                }
                break;
            } elseif (strpos($line, '=') === 0) {
                $parts = explode('=', substr($line, 1), 2);
                if (count($parts) === 2) {
                    $current[$parts[0]] = $parts[1];
                }
            }
        }

        if ($this->debug) {
            Log::info("Found " . count($leases) . " DHCP leases with IDs");
        }

        return $leases;
    }

    /**
     * Format lease data with ID
     */
    private function formatLeaseWithId($data)
    {
        return [
            'id' => $data['.id'] ?? '',
            'address' => $data['address'] ?? '',
            'mac_address' => $data['mac-address'] ?? '',
            'server' => $data['server'] ?? '',
            'status' => $data['status'] ?? '',
            'expires_after' => $data['expires-after'] ?? '',
            'last_seen' => $data['last-seen'] ?? '',
            'host_name' => $data['host-name'] ?? '',
            'comment' => $data['comment'] ?? '',
            'client_id' => $data['client-id'] ?? '',
            'disabled' => ($data['disabled'] ?? 'false') === 'true',
        ];
    }

    /**
     * Format lease data
     */
    private function formatLease($data)
    {
        return [
            'address' => $data['address'] ?? '',
            'mac_address' => $data['mac-address'] ?? '',
            'server' => $data['server'] ?? '',
            'status' => $data['status'] ?? '',
            'expires_after' => $data['expires-after'] ?? '',
            'last_seen' => $data['last-seen'] ?? '',
            'host_name' => $data['host-name'] ?? '',
            'comment' => $data['comment'] ?? '',
        ];
    }

    /**
     * Write command to socket
     */
    private function writeCommand($command)
    {
        $len = strlen($command);
        $this->writeLength($len);
        fwrite($this->socket, $command);
    }

    /**
     * Write attribute to socket
     */
    private function writeAttribute($name, $value)
    {
        $this->writeCommand('=' . $name . '=' . (string)$value);
    }

    /**
     * Write length encoding
     */
    private function writeLength($len)
    {
        if ($len < 0x80) {
            fwrite($this->socket, chr($len));
        } elseif ($len < 0x4000) {
            fwrite($this->socket, chr(0x80 | ($len >> 8)) . chr($len));
        } elseif ($len < 0x200000) {
            fwrite($this->socket, chr(0xC0 | ($len >> 16)) . chr($len >> 8) . chr($len));
        } elseif ($len < 0x10000000) {
            fwrite($this->socket, chr(0xE0 | ($len >> 24)) . chr($len >> 16) . chr($len >> 8) . chr($len));
        } else {
            fwrite($this->socket, chr(0xF0) . pack('N', $len));
        }
    }

    /**
     * Read response from socket
     */
    private function readResponse()
    {
        $response = [];

        while (true) {
            $len = $this->readLength();
            if ($len === false) {
                break;
            }

            if ($len === 0) {
                continue;
            }

            $data = fread($this->socket, $len);
            if ($data === false) {
                break;
            }

            $response[] = $data;

            if ($data === '!done' || $data === '!fatal') {
                break;
            }
        }

        return $response;
    }

    /**
     * Read length from socket
     */
    private function readLength()
    {
        $byte = fread($this->socket, 1);
        if ($byte === false || $byte === '') {
            return false;
        }

        $len = ord($byte);

        if ($len & 0x80) {
            if (($len & 0xC0) === 0x80) {
                $byte2 = fread($this->socket, 1);
                $len = (($len & 0x3F) << 8) + ord($byte2);
            } elseif (($len & 0xE0) === 0xC0) {
                $bytes = fread($this->socket, 2);
                $len = (($len & 0x1F) << 16) + (ord($bytes[0]) << 8) + ord($bytes[1]);
            } elseif (($len & 0xF0) === 0xE0) {
                $bytes = fread($this->socket, 3);
                $len = (($len & 0x0F) << 24) + (ord($bytes[0]) << 16) + (ord($bytes[1]) << 8) + ord($bytes[2]);
            } elseif (($len & 0xF8) === 0xF0) {
                $bytes = fread($this->socket, 4);
                $len = (ord($bytes[0]) << 24) + (ord($bytes[1]) << 16) + (ord($bytes[2]) << 8) + ord($bytes[3]);
            }
        }

        return $len;
    }

    /**
     * Test connection
     */
    public function testConnection()
    {
        try {
            $this->connect();
            $this->disconnect();
            return [
                'success' => true,
                'message' => 'Connection successful',
                'host' => $this->host,
                'port' => $this->port
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection failed',
                'error' => $e->getMessage(),
                'host' => $this->host,
                'port' => $this->port
            ];
        }
    }

    /**
     * Disconnect from router
     */
    public function disconnect()
    {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Destructor
     */
    public function __destruct()
    {
        $this->disconnect();
    }
}
