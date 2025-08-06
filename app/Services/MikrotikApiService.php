<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class MikrotikApiService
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
            Log::info("Attempting to connect to {$this->host}:{$this->port}");
        }

        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);

        if (!$this->socket) {
            throw new Exception("Connection failed to {$this->host}:{$this->port} - $errstr ($errno)");
        }

        if ($this->debug) {
            Log::info("Connected successfully, attempting login...");
        }

        // Login to MikroTik
        $this->login();

        return $this;
    }

    /**
     * Login to MikroTik router with improved protocol handling
     */
    private function login()
    {
        try {
            // Send login command
            $this->write('/login');
            $this->write('=name=' . $this->username);
            $this->write('=password=' . $this->password);
            $this->write('');

            // Read response
            $response = $this->readResponse();

            if ($this->debug) {
                Log::info("Login response: " . json_encode($response));
            }

            // Check if login was successful
            // If we got a response and no error (!trap), login is successful
            $loginSuccess = true;
            foreach ($response as $line) {
                if (is_array($line) && isset($line['=message'])) {
                    // There's an error message
                    throw new Exception('Login failed: ' . $line['=message']);
                }
            }

            if (empty($response)) {
                throw new Exception('Login failed - No response from router');
            }

            if ($this->debug) {
                Log::info("Login successful");
            }
        } catch (Exception $e) {
            throw new Exception('Login failed: ' . $e->getMessage());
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

        if ($this->debug) {
            Log::info("Requesting DHCP leases...");
        }

        $this->write('/ip/dhcp-server/lease/print');
        $this->write('');

        $response = $this->readResponse();

        if ($this->debug) {
            Log::info("DHCP response received: " . json_encode($response));
        }

        $leases = [];
        foreach ($response as $item) {
            if (is_array($item) && isset($item['=address'])) {
                $leases[] = [
                    'address' => $item['=address'] ?? '',
                    'mac_address' => $item['=mac-address'] ?? '',
                    'server' => $item['=server'] ?? '',
                    'status' => $item['=status'] ?? '',
                    'expires_after' => $item['=expires-after'] ?? '',
                    'last_seen' => $item['=last-seen'] ?? '',
                    'host_name' => $item['=host-name'] ?? '',
                    'comment' => $item['=comment'] ?? '',
                ];
            }
        }

        if ($this->debug) {
            Log::info("Found " . count($leases) . " DHCP leases");
        }

        return $leases;
    }

    /**
     * Write data to socket
     */
    private function write($str)
    {
        $len = strlen($str);

        if ($len < 0x80) {
            $len = chr($len);
        } elseif ($len < 0x4000) {
            $len = chr(0x80) . chr($len);
        } elseif ($len < 0x200000) {
            $len = chr(0xC0) . chr($len >> 8) . chr($len);
        } elseif ($len < 0x10000000) {
            $len = chr(0xE0) . chr($len >> 16) . chr($len >> 8) . chr($len);
        } else {
            $len = chr(0xF0) . chr($len >> 24) . chr($len >> 16) . chr($len >> 8) . chr($len);
        }

        fwrite($this->socket, $len . $str);
    }

    /**
     * Read response from socket with improved parsing
     */
    private function readResponse()
    {
        $response = [];
        $currentItem = [];
        $done = false;

        while (!$done) {
            $len = $this->readLen();

            if ($len === false) {
                break;
            }

            if ($len === 0) {
                continue;
            }

            $data = fread($this->socket, $len);

            if ($data === false || $data === '') {
                continue;
            }

            if ($this->debug) {
                Log::info("Received data: " . bin2hex($data) . " -> " . $data);
            }

            // Parse the data line
            if ($data === '!done') {
                if (!empty($currentItem)) {
                    $response[] = $currentItem;
                    $currentItem = [];
                }
                $done = true;
            } elseif ($data === '!re') {
                if (!empty($currentItem)) {
                    $response[] = $currentItem;
                    $currentItem = [];
                }
            } elseif ($data === '!trap') {
                // Error response
                if ($this->debug) {
                    Log::error("MikroTik API returned !trap");
                }
                break;
            } elseif (strpos($data, '=') === 0) {
                $parts = explode('=', substr($data, 1), 2);
                if (count($parts) === 2) {
                    $currentItem['=' . $parts[0]] = $parts[1];
                } else {
                    $currentItem['=' . $parts[0]] = '';
                }
            }
        }

        if (!empty($currentItem)) {
            $response[] = $currentItem;
        }

        if ($this->debug) {
            Log::info("Final parsed response: " . json_encode($response));
        }

        return $response;
    }

    /**
     * Read length from socket
     */
    private function readLen()
    {
        $c = fread($this->socket, 1);

        if ($c === false || $c === '') {
            return false;
        }

        $c = ord($c);

        if ($c & 0x80) {
            if (($c & 0xC0) == 0x80) {
                $c &= ~0xC0;
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
            } elseif (($c & 0xE0) == 0xC0) {
                $c &= ~0xE0;
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
            } elseif (($c & 0xF0) == 0xE0) {
                $c &= ~0xF0;
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
            } elseif (($c & 0xF8) == 0xF0) {
                $c = ord(fread($this->socket, 1));
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
                $c <<= 8;
                $c += ord(fread($this->socket, 1));
            }
        }

        return $c;
    }

    /**
     * Test connection to MikroTik router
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
     * Disconnect from MikroTik router
     */
    public function disconnect()
    {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Destructor to ensure socket is closed
     */
    public function __destruct()
    {
        $this->disconnect();
    }
}
