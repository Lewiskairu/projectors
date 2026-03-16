<?php
// app/Services/PJLink.php

class PJLink {
    private $ip;
    private $port;
    private $password;
    private $timeout;

    public function __construct($ip, $password = '', $port = 4352, $timeout = 3) {
        $this->ip = $ip;
        $this->password = $password;
        $this->port = $port;
        $this->timeout = $timeout;
    }

    /**
     * Sends a PJLink command and returns the raw response.
     * @param string $command e.g., '%1POWR 1'
     * @return string|false
     * @throws Exception
     */
    public function sendCommand($command) {
        $fp = @fsockopen($this->ip, $this->port, $errno, $errstr, $this->timeout);
        
        if (!$fp) {
            throw new Exception("Connection failed: $errstr ($errno)");
        }
        
        stream_set_timeout($fp, $this->timeout);

        // 1. Wait for projector's initial greeting
        $greeting = fgets($fp, 1024);
        if (!$greeting) {
            fclose($fp);
            throw new Exception("No response from projector.");
        }

        $greeting = trim($greeting);
        $cmdPrefix = "";

        // 2. Handle PJLink Authentication 
        // Example greeting: "PJLINK 1 20275811" (Class 1, Token "20275811")
        // If "PJLINK 0", no auth is required.
        if (preg_match('/^PJLINK 1 (.*)$/', $greeting, $matches)) {
            $token = $matches[1];
            if (empty($this->password)) {
                fclose($fp);
                throw new Exception("Projector requires password but none was provided.");
            }
            // MD5(Token + Password)
            $hash = md5($token . $this->password);
            $cmdPrefix = $hash;
        } elseif ($greeting !== "PJLINK 0") {
            fclose($fp);
            throw new Exception("Unrecognized PJLink greeting: $greeting");
        }

        // 3. Send Command
        // Format: [Hash][Command]\r
        $fullCommand = $cmdPrefix . $command . "\r";
        fwrite($fp, $fullCommand);

        // 4. Read Response
        $response = fgets($fp, 1024);
        fclose($fp);

        if (!$response) {
            throw new Exception("No response received for command.");
        }

        return trim($response);
    }

    /**
     * Helper to parse PJLink error responses.
     */
    public function parseResponse($response) {
        if (strpos($response, 'ERR1') !== false) return "Undefined command.";
        if (strpos($response, 'ERR2') !== false) return "Out of parameter range.";
        if (strpos($response, 'ERR3') !== false) return "Projector is unavailable (e.g. warming up/cooling down).";
        if (strpos($response, 'ERR4') !== false) return "Projector/Display failure.";
        if (strpos($response, 'ERRA') !== false) return "Authentication error. Bad password.";
        if (strpos($response, 'OK') !== false) return true;
        
        return $response; // Return raw if it's data (like "%1POWR=1")
    }
}
