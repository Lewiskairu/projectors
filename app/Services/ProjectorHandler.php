<?php
// app/Services/ProjectorHandler.php

class ProjectorHandler {
    private string  $ip;
    private int     $port;
    private ?string $password;
    private int     $timeout;
    private $socket = null;

    public function __construct(string $ip, ?string $password = null, int $port = 4352, int $timeout = 2) {
        $this->ip       = $ip;
        $this->password = $password;
        $this->port     = $port;
        $this->timeout  = $timeout;
    }

    // ── Connection ────────────────────────────────────────────

    private function connect(): ?string {
        $this->socket = @fsockopen($this->ip, $this->port, $errno, $errstr, $this->timeout);

        if (!$this->socket) {
            throw new Exception("Connection failed to {$this->ip}:{$this->port} — $errstr ($errno)");
        }

        stream_set_timeout($this->socket, $this->timeout);

        $greeting = $this->read();

        if (str_starts_with($greeting, 'PJLINK 1')) {
            // Password-protected — compute MD5 challenge response.
            // FIX: PJLink spec requires md5(challenge + password), NOT md5(password + challenge).
            $parts = explode(' ', trim($greeting));
            if (isset($parts[1]) && $this->password) {
                $challenge = $parts[1];
                return md5($challenge . $this->password); // challenge FIRST, then password
            }
        }
        // PJLINK 0 = no auth required, or unrecognised greeting — proceed unauthenticated
        return null;
    }

    private function disconnect(): void {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    // ── Read / Write ──────────────────────────────────────────

    private function read(): string {
        // FIX: Use fgets() instead of a fgetc() loop.
        // fgetc() makes one syscall per byte — fgets() reads an entire line in one call,
        // which is orders of magnitude faster for high-frequency polling.
        $response = fgets($this->socket, 512);
        return $response === false ? '' : trim($response);
    }

    // ── Single command ────────────────────────────────────────

    public function sendCommand(string $command): array {
        try {
            $hash    = $this->connect();
            $payload = ($hash ?? '') . $command . "\r";
            fwrite($this->socket, $payload);
            $response = $this->read();
            $this->disconnect();
            return $this->parseResponse($response, $command);
        } catch (Exception $e) {
            $this->disconnect();
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    // ── Batch commands (one socket, multiple commands) ────────
    //
    // FIX: hardwareInfo() was opening a new TCP connection per command — 4 handshakes
    // for 4 queries. This method opens once, sends all commands, closes once.

    public function sendCommands(array $commands): array {
        $results = [];
        try {
            $hash = $this->connect();
            foreach ($commands as $cmd) {
                $payload = ($hash ?? '') . $cmd . "\r";
                fwrite($this->socket, $payload);
                $results[$cmd] = $this->parseResponse($this->read(), $cmd);
            }
        } catch (Exception $e) {
            foreach ($commands as $cmd) {
                if (!isset($results[$cmd])) {
                    $results[$cmd] = ['status' => 'error', 'message' => $e->getMessage()];
                }
            }
        } finally {
            $this->disconnect();
        }
        return $results;
    }

    // ── Response parser ───────────────────────────────────────

    private function parseResponse(string $response, string $command): array {
        // Extract the command name — everything before the first space, e.g. "%1POWR"
        $spacePos = strpos($command, ' ');
        $cmdName  = $spacePos !== false ? substr($command, 0, $spacePos) : $command;
        $expectedPrefix = $cmdName . '=';

        if (str_starts_with($response, $expectedPrefix)) {
            $value = substr($response, strlen($expectedPrefix));
            if (str_starts_with($value, 'ERR')) {
                return ['status' => 'error', 'message' => "Projector error: $value"];
            }
            return ['status' => 'success', 'data' => $value];
        }

        return ['status' => 'error', 'message' => "Unexpected response: $response"];
    }

    // ── High-level helpers ────────────────────────────────────

    public function getPowerStatus(): string {
        $res = $this->sendCommand('%1POWR ?');
        if ($res['status'] === 'success') {
            return match($res['data']) {
                '0'     => 'off',
                '1'     => 'on',
                '2'     => 'cooling',
                '3'     => 'warming',
                default => 'unknown',
            };
        }
        return 'offline';
    }

    public function getLampHours(): int {
        $res = $this->sendCommand('%1LAMP ?');
        // Response format: "HoursOnOff [HoursOnOff ...]" e.g. "1500 1" or "1500 1 200 1" for dual-lamp
        if ($res['status'] === 'success') {
            $parts = explode(' ', $res['data']);
            return (int) ($parts[0] ?? 0);
        }
        return 0;
    }

    public function getErrors(): ?string {
        $res = $this->sendCommand('%1ERST ?');
        // Returns a 6-char error status string e.g. "000000" (Fan,Lamp,Temp,Cover,Filter,Other)
        return $res['status'] === 'success' ? $res['data'] : null;
    }

    public function getCurrentInput(): ?string {
        $res = $this->sendCommand('%1INPT ?');
        if ($res['status'] === 'success') {
            $val = $res['data'];
            // ERR3 = unavailable time, ERR4 = projector failure — treat as unknown
            if ($val !== 'ERR3' && $val !== 'ERR4') {
                return $val;
            }
        }
        return null;
    }

    public function getAvMute(): int {
        $res = $this->sendCommand('%1AVMT ?');
        if ($res['status'] === 'success') {
            return match($res['data']) {
                '31'    => 1, // Video + Audio muted
                '11',
                '21'    => 1, // Video-only or Audio-only muted
                '30'    => 0, // Unmuted
                default => 0,
            };
        }
        return 0;
    }

    public function getAvMuteCode(): ?string {
        $res = $this->sendCommand('%1AVMT ?');
        if ($res['status'] === 'success') {
            $val = $res['data'];
            // Valid PJLink responses include 10/11/20/21/30/31 (depending on device)
            return preg_match('/^(10|11|20|21|30|31)$/', (string) $val) ? (string) $val : null;
        }
        return null;
    }

    public function setPower(bool $on): array {
        return $this->sendCommand('%1POWR ' . ($on ? '1' : '0'));
    }

    public function setInput(string $inputCode): array {
        return $this->sendCommand("%1INPT $inputCode");
    }

    public function setAvMute(bool $mute): array {
        // 31 = mute video+audio, 30 = unmute video+audio
        return $this->sendCommand('%1AVMT ' . ($mute ? '31' : '30'));
    }

    public function getHardwareInfo(): array {
        // FIX: Uses sendCommands() to open one socket for all 4 queries
        $results = $this->sendCommands(['%1CLSS ?', '%1INF1 ?', '%1INF2 ?', '%1INFO ?']);
        return [
            'class'        => $results['%1CLSS ?']['data']  ?? 'Unknown',
            'manufacturer' => $results['%1INF1 ?']['data']  ?? 'Unknown',
            'product'      => $results['%1INF2 ?']['data']  ?? 'Unknown',
            'other'        => $results['%1INFO ?']['data']  ?? 'None',
        ];
    }
}