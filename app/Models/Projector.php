<?php
// app/Models/Projector.php

class Projector {

    // ── Password encryption helpers ───────────────────────────
    //
    // FIX: PJLink passwords are now encrypted at rest using AES-256-CBC.
    // The encryption key must be a 32-byte random string set in .env as APP_ENCRYPTION_KEY.
    // Generate one with: php -r "echo bin2hex(random_bytes(32));"

    private static function encryptPassword(?string $password): ?string {
        if (!$password) return null;
        $key = $_ENV['APP_ENCRYPTION_KEY'] ?? '';
        if (strlen($key) < 16) {
            throw new Exception('APP_ENCRYPTION_KEY is not set or too short in .env');
        }
        $iv  = random_bytes(16);
        $enc = openssl_encrypt($password, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($iv . $enc);
    }

    private static function decryptPassword(?string $encrypted): ?string {
        if (!$encrypted) return null;
        $key = $_ENV['APP_ENCRYPTION_KEY'] ?? '';
        if (strlen($key) < 16) return null;
        $raw  = base64_decode($encrypted);
        $iv   = substr($raw, 0, 16);
        $data = substr($raw, 16);
        $dec  = openssl_decrypt($data, 'aes-256-cbc', $key, 0, $iv);
        return $dec === false ? null : $dec;
    }

    // ── Queries ───────────────────────────────────────────────

    public static function all(): array {
        $db = Database::getConnection();
        // FIX: Exclude password column from list queries.
        // Passwords are only needed when opening a hardware connection — never for display.
        // This avoids decrypting credentials on every page load / dashboard render.
        $stmt = $db->query(
            "SELECT id, name, room, ip_address, mac_address, model,
                    power_status, lamp_hours, lamp_life_max, error_state, current_input, av_mute, av_mute_code,
                    last_scanned_at, created_at, updated_at
             FROM projectors
             ORDER BY name ASC"
        );
        return $stmt->fetchAll();
    }

    public static function find(int|string $id): array|false {
        $db   = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM projectors WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            // Decrypt password for hardware use — only done here, on single-record fetch
            $row['password'] = self::decryptPassword($row['password']);
        }
        return $row;
    }

    public static function create(array $data): bool {
        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "INSERT INTO projectors (name, room, ip_address, mac_address, model, password, lamp_life_max)
             VALUES (:name, :room, :ip_address, :mac_address, :model, :password, :lamp_life_max)"
        );
        return $stmt->execute([
            'name'          => $data['name'],
            'room'          => $data['room'],
            'ip_address'    => $data['ip_address'],
            'mac_address'   => $data['mac_address']   ?? null,
            'model'         => $data['model']         ?? null,
            'password'      => self::encryptPassword($data['password'] ?? null), // encrypt before storing
            'lamp_life_max' => $data['lamp_life_max'] ?? 2000,
        ]);
    }

    public static function update(int|string $id, array $data): bool {
        $db   = Database::getConnection();

        // If password field is empty on edit, keep the existing encrypted value
        if (!empty($data['password'])) {
            $encryptedPassword = self::encryptPassword($data['password']);
        } else {
            $existing          = $db->prepare("SELECT password FROM projectors WHERE id = ?");
            $existing->execute([$id]);
            $encryptedPassword = $existing->fetchColumn();
        }

        $stmt = $db->prepare(
            "UPDATE projectors
             SET name          = :name,
                 room          = :room,
                 ip_address    = :ip_address,
                 mac_address   = :mac_address,
                 model         = :model,
                 password      = :password,
                 lamp_life_max = :lamp_life_max
             WHERE id = :id"
        );
        return $stmt->execute([
            'id'            => $id,
            'name'          => $data['name'],
            'room'          => $data['room'],
            'ip_address'    => $data['ip_address'],
            'mac_address'   => $data['mac_address']   ?? null,
            'model'         => $data['model']         ?? null,
            'password'      => $encryptedPassword,
            'lamp_life_max' => $data['lamp_life_max'] ?? 2000,
        ]);
    }

    public static function delete(int|string $id): bool {
        $db   = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM projectors WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function updateTelemetry(
        int|string $id,
        string     $status,
        int        $hours,
        ?string    $errors       = null,
        ?string    $currentInput = null,
        int        $avMute       = 0,
        ?string    $avMuteCode   = null
    ): void {
        $db = Database::getConnection();

        $db->prepare(
            "UPDATE projectors
             SET power_status   = ?,
                 lamp_hours     = ?,
                 error_state    = ?,
                 current_input  = ?,
                 av_mute        = ?,
                 av_mute_code   = ?,
                 last_scanned_at = NOW()
             WHERE id = ?"
        )->execute([$status, $hours, $errors, $currentInput, $avMute, $avMuteCode, $id]);

        // Write telemetry history for analytics
        $db->prepare(
            "INSERT INTO telemetry_history (projector_id, power_status, lamp_hours)
             VALUES (?, ?, ?)"
        )->execute([$id, $status, $hours]);
    }
}