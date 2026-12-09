<?php
/**
 * Database Connection & Environment Configuration
 * Compatible with PHP 8.2+ and Aiven Cloud MySQL (SSL + Custom Ports).
 */

mysqli_report(MYSQLI_REPORT_OFF);

if (!function_exists('app_env')) {
    function app_env(string $key, ?string $default = null): ?string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string) $_SERVER[$key];
        }
        return $default;
    }
}

if (!function_exists('app_detect_base_url')) {
    function app_detect_base_url(): string
    {
        $configured = app_env('BASE_URL');
        if ($configured !== null) {
            return rtrim($configured, '/');
        }
        $proto = 'http';
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO']);
            $proto = strtolower(trim($parts[0])) === 'https' ? 'https' : 'http';
        } elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $proto = 'https';
        }
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
        // Strip Render internal port :10000 if leaked into Host header
        $host = preg_replace('/:(10000|80|443)$/', '', (string) $host);
        return $proto . '://' . $host;
    }
}

if (!defined('BASE_URL')) {
    define('BASE_URL', app_detect_base_url());
}

if (!class_exists('Database')) {
    class Database
    {
        private string $host;
        private int $port;
        private string $username;
        private string $password;
        private string $dbname;
        private bool $useSsl;
        private ?string $sslCa;
        public ?mysqli $conn = null;
        public ?string $error = null;

        public function __construct()
        {
            $this->host = (string) (app_env('DB_SERVER') ?? app_env('DB_HOST') ?? 'localhost');
            $rawPort = app_env('DB_PORT', '3306');
            $this->port = (int) $rawPort > 0 ? (int) $rawPort : 3306;
            $this->username = (string) (app_env('DB_USERNAME') ?? app_env('DB_USER') ?? 'root');
            $this->password = (string) (app_env('DB_PASSWORD') ?? app_env('DB_PASS') ?? '');
            $this->dbname = (string) (app_env('DB_NAME') ?? app_env('DB_DATABASE') ?? 'cafe_billing_db');

            $sslEnv = app_env('DB_SSL');
            if ($sslEnv !== null) {
                $this->useSsl = in_array(strtolower(trim($sslEnv)), ['1', 'true', 'yes', 'on', 'required'], true);
            } else {
                // Auto-enable SSL for Aiven Cloud hosts when DB_SSL is not explicitly disabled
                $this->useSsl = (stripos($this->host, 'aivencloud.com') !== false);
            }

            $this->sslCa = app_env('DB_SSL_CA');
            $this->connect();
        }

        private function resolveCaPath(): ?string
        {
            if ($this->sslCa === null || trim($this->sslCa) === '') {
                return null;
            }
            $trimmed = trim($this->sslCa);
            if (is_file($trimmed) && is_readable($trimmed)) {
                return $trimmed;
            }
            if (strpos($trimmed, 'BEGIN CERTIFICATE') !== false) {
                $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'aiven_ca_cert.pem';
                if (!is_file($tmpPath) || file_get_contents($tmpPath) !== $trimmed) {
                    @file_put_contents($tmpPath, $trimmed);
                }
                if (is_file($tmpPath) && is_readable($tmpPath)) {
                    return $tmpPath;
                }
            }
            return null;
        }

        private function connect(): void
        {
            $mysqli = mysqli_init();
            if (!$mysqli) {
                $this->error = 'mysqli_init() failed.';
                return;
            }

            @$mysqli->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

            $flags = 0;
            if ($this->useSsl) {
                $caPath = $this->resolveCaPath();
                if ($caPath !== null) {
                    @$mysqli->ssl_set(null, null, $caPath, null, null);
                    $flags = MYSQLI_CLIENT_SSL;
                } else {
                    if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                        @$mysqli->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
                    }
                    @$mysqli->ssl_set(null, null, null, null, null);
                    $flags = defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')
                        ? (MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT)
                        : MYSQLI_CLIENT_SSL;
                }
            }

            $connected = @$mysqli->real_connect(
                $this->host,
                $this->username,
                $this->password,
                $this->dbname,
                $this->port,
                null,
                $flags
            );

            if (!$connected || $mysqli->connect_errno) {
                $this->error = $mysqli->connect_error ?: 'Unable to connect to MySQL server.';
                $this->conn = $mysqli;
                return;
            }

            @$mysqli->set_charset('utf8mb4');
            $this->conn = $mysqli;
            $this->error = null;
        }

        public function isConnected(): bool
        {
            return $this->conn instanceof mysqli && $this->conn->connect_errno === 0 && $this->error === null;
        }

        public function getConfigSummary(): array
        {
            return [
                'host' => $this->host,
                'port' => $this->port,
                'username' => $this->username,
                'database' => $this->dbname,
                'ssl_enabled' => $this->useSsl,
                'connected' => $this->isConnected(),
                'error' => $this->error,
            ];
        }
    }
}

$database = new Database();
$conn = $database->conn;
$con = $conn;
$db_error = $database->error;
