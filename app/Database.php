<?php

// Database Connection class
class Database {
    private static $pdo = null;

    public static function getConnection() {
        if (self::$pdo === null) {
            $host = $_ENV['DB_HOST'] ?? 'localhost';
            $db   = $_ENV['DB_NAME'] ?? 'optitrack_pro';
            $user = $_ENV['DB_USER'] ?? 'root';
            $pass = $_ENV['DB_PASS'] ?? '';
            $charset = 'utf8mb4';

            $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$pdo = new PDO($dsn, $user, $pass, $options);
                self::ensureSchema(self::$pdo);
            } catch (\PDOException $e) {
                // Return a simple JSON error instead of crashing the app entirely
               die(json_encode(['error' => 'Database connection failed. Please check setup.']));
            }
        }
        return self::$pdo;
    }

    private static function ensureSchema(PDO $pdo): void {
        // Best-effort lightweight migrations for common missing columns
        try {
            $cols = [];
            $stmt = $pdo->query("SHOW COLUMNS FROM projectors");
            foreach ($stmt->fetchAll() as $row) {
                $cols[strtolower($row['Field'] ?? '')] = true;
            }

            if (!isset($cols['current_input'])) {
                $pdo->exec("ALTER TABLE projectors ADD COLUMN current_input VARCHAR(10) NULL AFTER error_state");
            }
            if (!isset($cols['av_mute'])) {
                $pdo->exec("ALTER TABLE projectors ADD COLUMN av_mute TINYINT(1) NOT NULL DEFAULT 0 AFTER current_input");
            }
            if (!isset($cols['av_mute_code'])) {
                $pdo->exec("ALTER TABLE projectors ADD COLUMN av_mute_code VARCHAR(2) NULL AFTER av_mute");
            }
        } catch (Exception $e) {
            // Ignore: app can still run, but features relying on these columns may be limited
        }
    }
}
