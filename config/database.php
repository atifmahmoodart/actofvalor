<?php
/**
 * Database Configuration
 * Loads credentials strictly from environment variables (or local .env file).
 * Never commit real credentials to version control.
 */

if (!function_exists('loadEnv')) {
    function loadEnv(string $path): bool {
        if (!file_exists($path) || !is_readable($path)) {
            return false;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '#') === 0 || strpos($line, '=') === false) {
                continue;
            }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
        return true;
    }
}

if (!function_exists('getEnvValue')) {
    function getEnvValue(string $key, string $default = ''): string {
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') return $_ENV[$key];
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') return $_SERVER[$key];
        $envVal = getenv($key);
        return ($envVal !== false && $envVal !== '') ? $envVal : $default;
    }
}

$envPath = dirname(__DIR__) . '/.env';
if (file_exists($envPath)) {
    loadEnv($envPath);
}

$appEnv = strtolower(getEnvValue('APP_ENV', 'development'));
define('IS_PRODUCTION', $appEnv === 'production');

define('DB_HOST', getEnvValue('DB_HOST', 'localhost'));
define('DB_NAME', getEnvValue('DB_NAME', 'actofvalor_db'));
define('DB_USER', getEnvValue('DB_USER', 'your_db_user'));
define('DB_PASS', getEnvValue('DB_PASS', ''));
define('DB_PORT', getEnvValue('DB_PORT', '3306'));
define('DB_SOCKET', getEnvValue('DB_SOCKET', ''));

/**
 * Get database connection
 */
function getDBConnection() {
    try {
        $errors = [];

        // Prefer UNIX socket if provided and file exists
        if (DB_SOCKET && file_exists(DB_SOCKET)) {
            try {
                $dsn = "mysql:unix_socket=" . DB_SOCKET . ";dbname=" . DB_NAME . ";charset=utf8mb4";
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];
                return new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                $errors[] = "Socket DSN failed: " . $e->getMessage();
            }
        }

        // Fallback to host/port
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if (!empty($errors)) {
            error_log("Database connection failed. Attempts: " . implode(' | ', $errors) . " | Fallback: " . $e->getMessage());
        } else {
            error_log("Database connection failed: " . $e->getMessage());
        }
        throw new Exception("Database connection failed. Please check your configuration.");
    }
}
