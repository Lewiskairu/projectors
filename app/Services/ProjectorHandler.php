<?php

// app/Services/ProjectorHandler.php

class ProjectorHandler {
    private $ip;
    private $port;
    private $password;
    private $timeout;
    private $socket;

    public function __construct($ip, $password = null, $port = 4352, $timeout = 2) {
        $this->ip = $ip;
        $this->password = $password;
        $this->port = (int)$port;
        $this->timeout = (int)$timeout;
    }

    private function connect() {
        $this->socket = @fsockopen($this->ip, $this->port, $errno, $errstr, $this->timeout);
        
        if (!$this->socket) {
            throw new Exception("Connection failed: $errstr ($errno)");
        }
        
        stream_set_timeout($this->socket, $this->timeout);
        
        // Read initial greeting/challenge
        $greeting = $this->read();
        
        if (strpos($greeting, 'PJLINK 1') === 0) {
            // PJLink Class 1 with authentication challenge
            $parts = explode(' ', trim($greeting));
            if (count($parts) > 1 && $this->password) {
                $challenge = $parts[1];
                $hash = md5($this->password . $challenge);
                return $hash;
            }
        } elseif (strpos($greeting, 'PJLINK 0') === 0) {
           // No auth required
           return null;
        }

        return null;
    }

    private function disconnect() {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    private function read() {
        $response = '';
        while (!feof($this->socket)) {
            $char = fgetc($this->socket);
            if ($char === "\r" || $char === false) {
                break;
            }
            $response .= $char;
        }
        return trim($response);
    }

    public function sendCommand($command) {
        try {
            $hash = $this->connect();
            
            $payload = ($hash ? $hash : '') . $command . "\r";
            fwrite($this->socket, $payload);
            
            $response = $this->read();
            $this->disconnect();
            
            return $this->parseResponse($response, $command);

        } catch (Exception $e) {
            $this->disconnect();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function parseResponse($response, $command) {
        // Expected format: %1CMD=OK or %1CMD=ERR1 etc
        // Example command: %1POWR ? -> returns %1POWR=1 (On)
        
        $cmdName = substr($command, 0, strpos($command, ' ')); // e.g., %1POWR
        $expectedPrefix = $cmdName . '=';
        
        if (strpos($response, $expectedPrefix) === 0) {
            $value = substr($response, strlen($expectedPrefix));
            
            if (strpos($value, 'ERR') === 0) {
                 return ['status' => 'error', 'message' => "Projector Error: $value"];
            }
            return ['status' => 'success', 'data' => $value];
        }

        return ['status' => 'error', 'message' => "Unexpected response: $response"];
    }

    // High Level Helpers

    public function getPowerStatus() {
        $res = $this->sendCommand('%1POWR ?');
        if ($res['status'] === 'success') {
            // 0=Standby, 1=On, 2=Cooling, 3=Warming
            switch ($res['data']) {
                case '0': return 'off';
                case '1': return 'on';
                case '2': return 'cooling';
                case '3': return 'warming';
                default: return 'unknown';
            }
        }
        return 'offline';
    }

    public function getLampHours() {
        $res = $this->sendCommand('%1LAMP ?');
        // Returns "Hours On/Off" e.g "1500 1" or multiple lamps "1500 1 200 1"
        if ($res['status'] === 'success') {
            $parts = explode(' ', $res['data']);
            return (int)($parts[0] ?? 0);
        }
        return 0;
    }

    public function getErrors() {
        $res = $this->sendCommand('%1ERST ?');
        // Returns Error Status string "000000" (Fan, Lamp, Temp, Cover, Filter, Other)
        if ($res['status'] === 'success') {
            return $res['data'];
        }
        return null;
    }
    
    public function setPower($state) {
        $cmdState = $state ? '1' : '0';
        return $this->sendCommand("%1POWR $cmdState");
    }
}
