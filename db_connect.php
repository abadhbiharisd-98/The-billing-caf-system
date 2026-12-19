<?php
/**
 * Database Connection & Environment Configuration
 * Compatible with PHP 8.2+, Cloudflare D1 (REST SQL API), and Aiven/MySQL (SSL + Custom Ports).
 */

mysqli_report(MYSQLI_REPORT_OFF);

if (!function_exists('app_env')) {
    function app_env(string $key, ?string $default = null): ?string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return trim((string) $val);
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return trim((string) $_ENV[$key]);
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return trim((string) $_SERVER[$key]);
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
        $host = preg_replace('/:(10000|80|443)$/', '', (string) $host);
        return $proto . '://' . $host;
    }
}

if (!defined('BASE_URL')) {
    define('BASE_URL', app_detect_base_url());
}

if (!class_exists('D1Result')) {
    class D1Result
    {
        public int $num_rows = 0;
        private array $rows;
        private int $cursor = 0;

        public function __construct(array $rows)
        {
            $this->rows = array_values($rows);
            $this->num_rows = count($this->rows);
        }

        public function fetch_assoc(): ?array
        {
            if ($this->cursor >= $this->num_rows) {
                return null;
            }
            $row = $this->rows[$this->cursor++];
            return is_array($row) ? $row : null;
        }

        public function fetch_row(): ?array
        {
            $assoc = $this->fetch_assoc();
            return $assoc !== null ? array_values($assoc) : null;
        }

        public function fetch_array(int $mode = MYSQLI_BOTH): ?array
        {
            $assoc = $this->fetch_assoc();
            if ($assoc === null) {
                return null;
            }
            if ($mode === MYSQLI_ASSOC) {
                return $assoc;
            }
            if ($mode === MYSQLI_NUM) {
                return array_values($assoc);
            }
            return array_values($assoc) + $assoc;
        }

        public function data_seek(int $offset): bool
        {
            if ($offset < 0 || $offset >= $this->num_rows) {
                return false;
            }
            $this->cursor = $offset;
            return true;
        }

        public function free(): void
        {
            $this->rows = [];
            $this->num_rows = 0;
            $this->cursor = 0;
        }
    }
}

if (!class_exists('D1Connection')) {
    class D1Connection
    {
        public int $connect_errno = 0;
        public ?string $connect_error = null;
        public int $errno = 0;
        public string $error = '';
        public int|string $insert_id = 0;
        public int $affected_rows = 0;
        public array $last_meta = [];

        private string $accountId;
        private string $databaseId;
        private string $apiToken;

        public function __construct(string $accountId, string $databaseId, string $apiToken)
        {
            $this->accountId = $accountId;
            $this->databaseId = $databaseId;
            $this->apiToken = $apiToken;

            $ping = $this->executeRaw('SELECT 1 AS ok');
            if ($ping === null) {
                $this->connect_errno = $this->errno !== 0 ? $this->errno : 2002;
                $this->connect_error = $this->error !== '' ? $this->error : 'Unable to connect to Cloudflare D1.';
            }
        }

        public function real_escape_string(string $val): string
        {
            $clean = str_replace("\0", '', $val);
            return str_replace("'", "''", $clean);
        }

        public function set_charset(string $charset): bool
        {
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        private function splitTopLevelCommas(string $input): array
        {
            $parts = [];
            $buf = '';
            $len = strlen($input);
            $inSingle = false;
            $inDouble = false;
            $inBacktick = false;
            $depth = 0;

            for ($i = 0; $i < $len; $i++) {
                $ch = $input[$i];
                $next = ($i + 1 < $len) ? $input[$i + 1] : '';

                if ($ch === "'" && !$inDouble && !$inBacktick) {
                    if ($inSingle && $next === "'") {
                        $buf .= "''";
                        $i++;
                        continue;
                    }
                    $inSingle = !$inSingle;
                } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                    $inDouble = !$inDouble;
                } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                    $inBacktick = !$inBacktick;
                } elseif (!$inSingle && !$inDouble && !$inBacktick) {
                    if ($ch === '(') {
                        $depth++;
                    } elseif ($ch === ')' && $depth > 0) {
                        $depth--;
                    } elseif ($ch === ',' && $depth === 0) {
                        $parts[] = trim($buf);
                        $buf = '';
                        continue;
                    }
                }
                $buf .= $ch;
            }
            if (trim($buf) !== '') {
                $parts[] = trim($buf);
            }
            return $parts;
        }

        private function splitFirstAssignment(string $pair): ?array
        {
            $len = strlen($pair);
            $inSingle = false;
            $inDouble = false;
            $inBacktick = false;

            for ($i = 0; $i < $len; $i++) {
                $ch = $pair[$i];
                if ($ch === "'" && !$inDouble && !$inBacktick) {
                    $inSingle = !$inSingle;
                } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                    $inDouble = !$inDouble;
                } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                    $inBacktick = !$inBacktick;
                } elseif ($ch === '=' && !$inSingle && !$inDouble && !$inBacktick) {
                    $col = trim(substr($pair, 0, $i));
                    $val = trim(substr($pair, $i + 1));
                    if ($col !== '') {
                        return [$col, $val];
                    }
                    return null;
                }
            }
            return null;
        }

        private function translateSql(string $sql): string
        {
            $trimmed = trim($sql);
            $upper = strtoupper(preg_replace('/\s+/', ' ', $trimmed));

            if (strpos($upper, 'SET FOREIGN_KEY_CHECKS') === 0) {
                return (strpos($upper, '0') !== false || strpos($upper, 'OFF') !== false)
                    ? 'PRAGMA foreign_keys = OFF'
                    : 'PRAGMA foreign_keys = ON';
            }
            if (strpos($upper, 'SET SESSION SQL_REQUIRE_PRIMARY_KEY') === 0) {
                return 'SELECT 1';
            }

            // Convert MySQL INSERT [IGNORE] INTO table SET col=val,... to SQLite INSERT INTO table (cols) VALUES (vals)
            if (preg_match('/^\s*INSERT\s+(IGNORE\s+)?INTO\s+(`?[a-zA-Z0-9_]+`?)\s+SET\s+(.+)$/is', $trimmed, $m)) {
                $ignore = !empty($m[1]) ? 'OR IGNORE ' : '';
                $table = $m[2];
                $assignments = $this->splitTopLevelCommas($m[3]);
                $cols = [];
                $vals = [];
                foreach ($assignments as $pair) {
                    $kv = $this->splitFirstAssignment($pair);
                    if ($kv !== null) {
                        $cols[] = $kv[0];
                        $vals[] = $kv[1];
                    }
                }
                if (!empty($cols)) {
                    $trimmed = 'INSERT ' . $ignore . 'INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ')';
                }
            }

            // Translate common MySQL date/time functions to SQLite equivalents
            $trimmed = preg_replace('/\bCURDATE\s*\(\s*\)/i', "DATE('now')", $trimmed);
            $trimmed = preg_replace('/\bNOW\s*\(\s*\)/i', "DATETIME('now')", $trimmed);
            $trimmed = preg_replace('/\bUNIX_TIMESTAMP\s*\(\s*([^)]+)\s*\)/i', "CAST(strftime('%s', $1) AS INTEGER)", $trimmed);
            $trimmed = preg_replace('/\bDATE_FORMAT\s*\(\s*([^,]+)\s*,\s*\'([^\']+)\'\s*\)/i', "strftime('$2', $1)", $trimmed);

            return $trimmed;
        }

        private function request(string $method, string $path, ?array $payload = null): ?array
        {
            $url = 'https://api.cloudflare.com/client/v4/accounts/'
                . rawurlencode($this->accountId)
                . '/d1/database/'
                . rawurlencode($this->databaseId)
                . $path;

            $headers = [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ];
            $body = $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null;

            $raw = false;
            $httpCode = 0;
            $transportError = '';

            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                if ($body !== null) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                }
                $raw = curl_exec($ch);
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                if ($raw === false) {
                    $transportError = curl_error($ch);
                }
                curl_close($ch);
            } else {
                $opts = [
                    'http' => [
                        'method' => $method,
                        'header' => implode("\r\n", $headers),
                        'timeout' => 30,
                        'ignore_errors' => true,
                    ],
                ];
                if ($body !== null) {
                    $opts['http']['content'] = $body;
                }
                $ctx = stream_context_create($opts);
                $raw = @file_get_contents($url, false, $ctx);
                if ($raw === false) {
                    $transportError = 'HTTP request to Cloudflare D1 failed.';
                }
            }

            if ($raw === false) {
                $this->errno = 2002;
                $this->error = $transportError !== '' ? $transportError : 'Cloudflare D1 transport error.';
                return null;
            }

            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)) {
                $this->errno = 500;
                $this->error = 'Invalid JSON response from Cloudflare D1 (HTTP ' . $httpCode . ').';
                return null;
            }

            if (empty($decoded['success'])) {
                $errCode = (int) ($decoded['errors'][0]['code'] ?? ($httpCode ?: 500));
                $errMsg = (string) ($decoded['errors'][0]['message'] ?? 'Cloudflare D1 query error.');
                $this->errno = $errCode;
                $this->error = $errMsg;
                return null;
            }

            $this->errno = 0;
            $this->error = '';
            return $decoded;
        }

        private function executeRaw(string $sql): ?array
        {
            return $this->request('POST', '/query', ['sql' => $sql]);
        }

        public function getDatabaseInfo(): ?array
        {
            $resp = $this->request('GET', '');
            return $resp['result'] ?? null;
        }

        public function query(string $sql)
        {
            $translated = $this->translateSql($sql);
            $resp = $this->executeRaw($translated);
            if ($resp === null) {
                return false;
            }

            $resultsList = $resp['result'] ?? [];
            $first = is_array($resultsList) && isset($resultsList[0]) ? $resultsList[0] : [];

            $meta = isset($first['meta']) && is_array($first['meta']) ? $first['meta'] : [];
            $this->last_meta = $meta;
            $this->insert_id = (int) ($meta['last_row_id'] ?? 0);
            $this->affected_rows = (int) ($meta['changes'] ?? 0);

            $isSelectLike = (bool) preg_match('/^\s*(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $translated);
            if ($isSelectLike) {
                $rows = isset($first['results']) && is_array($first['results']) ? $first['results'] : [];
                return new D1Result($rows);
            }

            return true;
        }
    }
}

if (!function_exists('db_is_ready')) {
    function db_is_ready($conn): bool
    {
        if ($conn instanceof mysqli) {
            return $conn->connect_errno === 0;
        }
        if ($conn instanceof D1Connection) {
            return $conn->connect_errno === 0;
        }
        return false;
    }
}

if (!function_exists('db_is_result')) {
    function db_is_result($res): bool
    {
        return ($res instanceof mysqli_result) || ($res instanceof D1Result);
    }
}

if (!class_exists('Database')) {
    class Database
    {
        private string $driver = 'mysql';
        private string $host = 'localhost';
        private int $port = 3306;
        private string $username = 'root';
        private string $password = '';
        private string $dbname = 'cafe_billing_db';
        private bool $useSsl = false;
        private ?string $sslCa = null;

        private string $cfAccountId = '';
        private string $cfDatabaseId = '';
        private string $cfApiToken = '';

        public mysqli|D1Connection|null $conn = null;
        public ?string $error = null;

        public function __construct()
        {
            $forcedDriver = strtolower((string) app_env('DB_DRIVER', ''));
            $this->cfAccountId = (string) (app_env('CF_ACCOUNT_ID') ?? app_env('CLOUDFLARE_ACCOUNT_ID') ?? app_env('D1_ACCOUNT_ID') ?? '');
            $this->cfDatabaseId = (string) (app_env('CF_D1_DATABASE_ID') ?? app_env('CLOUDFLARE_D1_DATABASE_ID') ?? app_env('D1_DATABASE_ID') ?? '');
            $this->cfApiToken = (string) (app_env('CF_API_TOKEN') ?? app_env('CLOUDFLARE_API_TOKEN') ?? app_env('D1_API_TOKEN') ?? '');

            $hasD1Creds = ($this->cfAccountId !== '' && $this->cfDatabaseId !== '' && $this->cfApiToken !== '');

            if ($forcedDriver === 'd1' || ($forcedDriver === '' && $hasD1Creds)) {
                $this->driver = 'd1';
                $this->connectD1();
                return;
            }

            $this->driver = 'mysql';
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
                $this->useSsl = (stripos($this->host, 'aivencloud.com') !== false);
            }

            $this->sslCa = app_env('DB_SSL_CA');
            $this->connectMysql();
        }

        private function connectD1(): void
        {
            if ($this->cfAccountId === '' || $this->cfDatabaseId === '' || $this->cfApiToken === '') {
                $this->error = 'Missing Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
                return;
            }
            $d1 = new D1Connection($this->cfAccountId, $this->cfDatabaseId, $this->cfApiToken);
            $this->conn = $d1;
            $this->error = $d1->connect_errno === 0 ? null : $d1->connect_error;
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

        private function connectMysql(): void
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

        public function getDriver(): string
        {
            return $this->driver;
        }

        public function isConnected(): bool
        {
            return db_is_ready($this->conn) && $this->error === null;
        }

        public function getConfigSummary(): array
        {
            if ($this->driver === 'd1') {
                return [
                    'driver' => 'd1',
                    'host' => 'api.cloudflare.com (D1 Edge)',
                    'port' => 443,
                    'username' => $this->cfAccountId,
                    'database' => $this->cfDatabaseId,
                    'ssl_enabled' => true,
                    'connected' => $this->isConnected(),
                    'error' => $this->error,
                ];
            }

            return [
                'driver' => 'mysql',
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
