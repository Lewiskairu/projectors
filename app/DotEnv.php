<?php
// app/DotEnv.php — Environment variable loader
class DotEnv {
    public static function load($path) {
        if (!file_exists($path)) return;

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            // Skip PHP tags, comments, and lines without =
            if ($trimmed === '<?php' || strpos($trimmed, '//') === 0 || strpos($trimmed, '#') === 0) continue;
            if (strpos($trimmed, '=') === false) continue;

            list($name, $value) = explode('=', $trimmed, 2);
            $name  = trim($name);
            $value = trim($value, " \t\n\r\0\x0B\"'");

            // Always write — .env is the source of truth
            putenv("$name=$value");
            $_ENV[$name]    = $value;
            $_SERVER[$name] = $value;
        }
    }
}
