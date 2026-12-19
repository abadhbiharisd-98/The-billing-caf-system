<?php
/**
 * 1-Click Cloud Database Importer & Health Check Tool
 * Supports Cloudflare D1 (SQLite Edge) and MySQL (Aiven / Standard).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_connect.php';

$driver = $database->getDriver();
$sqlFile = ($driver === 'd1')
    ? __DIR__ . '/database/cafe_billing_d1.sql'
    : __DIR__ . '/database/cafe_billing_db.sql';
$expectedTables = ['categories', 'orders', 'order_items', 'products', 'system_settings', 'users'];

/**
 * Cleanly parse a SQL dump into individual executable statements.
 */
function parseSqlStatements(string $sql): array
{
    $sql = str_replace(["\r\n", "\r"], "\n", $sql);
    $len = strlen($sql);
    $statements = [];
    $buffer = '';

    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $char = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($char === "\n") {
                $inLineComment = false;
                $buffer .= "\n";
            }
            continue;
        }

        if ($inBlockComment) {
            if ($char === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
            if ($char === '-' && $next === '-' && ($i + 2 >= $len || $sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\n")) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($char === '#') {
                $inLineComment = true;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($char === '\\' && ($inSingleQuote || $inDoubleQuote)) {
            $buffer .= $char;
            if ($i + 1 < $len) {
                $buffer .= $sql[$i + 1];
                $i++;
            }
            continue;
        }

        if ($char === "'" && !$inDoubleQuote && !$inBacktick) {
            if ($inSingleQuote && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            $inSingleQuote = !$inSingleQuote;
        } elseif ($char === '"' && !$inSingleQuote && !$inBacktick) {
            $inDoubleQuote = !$inDoubleQuote;
        } elseif ($char === '`' && !$inSingleQuote && !$inDoubleQuote) {
            $inBacktick = !$inBacktick;
        }

        if ($char === ';' && !$inSingleQuote && !$inDoubleQuote && !$inBacktick) {
            $stmt = trim($buffer);
            $buffer = '';
            if ($stmt !== '') {
                $upper = strtoupper(preg_replace('/\s+/', ' ', $stmt));
                if ($upper === 'START TRANSACTION' || $upper === 'COMMIT') {
                    continue;
                }
                $statements[] = $stmt;
            }
            continue;
        }

        $buffer .= $char;
    }

    $tail = trim($buffer);
    if ($tail !== '') {
        $upper = strtoupper(preg_replace('/\s+/', ' ', $tail));
        if ($upper !== 'START TRANSACTION' && $upper !== 'COMMIT') {
            $statements[] = $tail;
        }
    }

    return $statements;
}

function collectHealthStatus(Database $database, $conn, array $expectedTables): array
{
    $cfg = $database->getConfigSummary();
    $driver = $cfg['driver'] ?? 'mysql';
    $status = [
        'ok' => false,
        'driver' => $driver,
        'connected' => $cfg['connected'],
        'host' => $cfg['host'],
        'port' => $cfg['port'],
        'database' => $cfg['database'],
        'database_name' => $cfg['database'],
        'username' => $cfg['username'],
        'ssl_enabled' => $cfg['ssl_enabled'],
        'ssl_cipher' => ($driver === 'd1' && $cfg['connected']) ? 'HTTPS / TLS 1.3 (Cloudflare API)' : null,
        'mysql_version' => null,
        'region' => null,
        'tables' => [],
        'all_tables_present' => false,
        'admin_user' => null,
        'cf_env_detected' => [
            'CF_API_TOKEN' => (app_env('CF_API_TOKEN') ?? app_env('CLOUDFLARE_API_TOKEN') ?? app_env('D1_API_TOKEN')) !== null,
            'CF_ACCOUNT_ID' => (app_env('CF_ACCOUNT_ID') ?? app_env('CLOUDFLARE_ACCOUNT_ID') ?? app_env('D1_ACCOUNT_ID')) !== null,
            'CF_D1_DATABASE_ID' => (app_env('CF_D1_DATABASE_ID') ?? app_env('CLOUDFLARE_D1_DATABASE_ID') ?? app_env('D1_DATABASE_ID')) !== null,
        ],
        'error' => $cfg['error'],
    ];

    if (!$cfg['connected'] || !db_is_ready($conn)) {
        return $status;
    }

    if ($driver === 'd1' && $conn instanceof D1Connection) {
        $dbInfo = $conn->getDatabaseInfo();
        if (is_array($dbInfo)) {
            $status['database_name'] = $dbInfo['name'] ?? $cfg['database'];
            $status['region'] = $dbInfo['running_in_region'] ?? null;
            $status['mysql_version'] = 'Cloudflare D1 (SQLite Edge' . (!empty($status['region']) ? ' - ' . $status['region'] : '') . ')';
        } else {
            $status['mysql_version'] = 'Cloudflare D1 (SQLite Edge)';
        }

        $existing = [];
        $tblQry = $conn->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE '_cf_%' AND name NOT LIKE 'sqlite_%'");
        if ($tblQry && db_is_result($tblQry)) {
            while ($row = $tblQry->fetch_assoc()) {
                if (!empty($row['name'])) {
                    $existing[] = $row['name'];
                }
            }
        }
    } else {
        $verQry = $conn->query("SELECT VERSION() AS ver");
        if ($verQry && db_is_result($verQry)) {
            $row = $verQry->fetch_assoc();
            $status['mysql_version'] = $row['ver'] ?? null;
        }

        $sslQry = $conn->query("SHOW STATUS LIKE 'Ssl_cipher'");
        if ($sslQry && db_is_result($sslQry)) {
            $row = $sslQry->fetch_assoc();
            $status['ssl_cipher'] = !empty($row['Value']) ? $row['Value'] : null;
        }

        $existing = [];
        $tblQry = $conn->query("SHOW TABLES");
        if ($tblQry && db_is_result($tblQry)) {
            while ($row = $tblQry->fetch_array(MYSQLI_NUM)) {
                $existing[] = $row[0];
            }
        }
    }

    $allPresent = true;
    foreach ($expectedTables as $tbl) {
        $exists = in_array($tbl, $existing, true);
        $count = null;
        if ($exists) {
            $cntQry = $conn->query("SELECT COUNT(*) AS cnt FROM `{$tbl}`");
            if ($cntQry && db_is_result($cntQry)) {
                $cntRow = $cntQry->fetch_assoc();
                $count = (int) ($cntRow['cnt'] ?? 0);
            }
        } else {
            $allPresent = false;
        }
        $status['tables'][$tbl] = [
            'exists' => $exists,
            'rows' => $count,
        ];
    }
    $status['all_tables_present'] = $allPresent;

    if (!empty($status['tables']['users']['exists'])) {
        $admQry = $conn->query("SELECT id, name, username, type FROM users WHERE username = 'admin' LIMIT 1");
        if ($admQry && db_is_result($admQry) && $admQry->num_rows > 0) {
            $status['admin_user'] = $admQry->fetch_assoc();
        }
    }

    $status['ok'] = $status['connected'] && $status['all_tables_present'] && ($status['admin_user'] !== null);
    return $status;
}

$importResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_db') {
    $dropExisting = !empty($_POST['drop_existing']);
    $executed = 0;
    $errors = [];

    if (!$database->isConnected() || !db_is_ready($conn)) {
        $errors[] = 'Cannot import: Database is not connected (' . ($database->error ?? 'Unknown error') . ').';
    } elseif (!is_file($sqlFile) || !is_readable($sqlFile)) {
        $errors[] = 'SQL dump file not found at ' . basename(dirname($sqlFile)) . '/' . basename($sqlFile) . '.';
    } else {
        $rawSql = file_get_contents($sqlFile);
        $statements = parseSqlStatements((string) $rawSql);

        if ($driver !== 'd1') {
            $conn->query('SET FOREIGN_KEY_CHECKS = 0');
            @$conn->query('SET SESSION sql_require_primary_key = 0');
        }

        if ($dropExisting) {
            foreach (array_reverse($expectedTables) as $tbl) {
                if (!$conn->query("DROP TABLE IF EXISTS `{$tbl}`")) {
                    $errors[] = "Failed dropping table `{$tbl}`: " . $conn->error;
                }
            }
        }

        foreach ($statements as $idx => $stmt) {
            if (!$conn->query($stmt)) {
                $errors[] = 'Statement #' . ($idx + 1) . ' failed: ' . $conn->error;
            } else {
                $executed++;
            }
        }

        if ($driver !== 'd1') {
            $conn->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    $importResult = [
        'success' => empty($errors),
        'executed' => $executed,
        'errors' => $errors,
    ];
}

$health = collectHealthStatus($database, $conn, $expectedTables);

if (isset($_GET['health']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false && $_SERVER['REQUEST_METHOD'] === 'GET')) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($health['connected'] ? 200 : 503);
    echo json_encode($health, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

$backendTitle = ($health['driver'] === 'd1') ? 'Cloudflare D1 Database Setup & Health Check' : 'Cloud MySQL Setup & Health Check';
$sqlDisplayPath = ($driver === 'd1') ? 'database/cafe_billing_d1.sql' : 'database/cafe_billing_db.sql';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($backendTitle, ENT_QUOTES, 'UTF-8'); ?> - Cafe Billing System</title>
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/font-awesome/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #140c08;
            color: #f3e8dd;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 2rem 1rem;
        }
        .setup-card {
            background: #23150e;
            border: 1px solid #4a2e1f;
            border-radius: 14px;
            box-shadow: 0 20px 45px rgba(0,0,0,0.45);
        }
        .card-header {
            background: #1a0f0a;
            border-bottom: 1px solid #4a2e1f;
            border-radius: 14px 14px 0 0 !important;
        }
        .table {
            color: #f3e8dd;
        }
        .table td, .table th {
            border-color: #4a2e1f;
        }
        .badge-pill-custom {
            padding: 0.45em 0.8em;
            font-size: 0.85rem;
        }
        code {
            color: #fbbf24;
        }
    </style>
</head>
<body>
<div class="container" style="max-width: 920px;">
    <div class="setup-card card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
            <div>
                <h4 class="mb-0 text-white"><i class="fas fa-database text-warning mr-2"></i> <?php echo htmlspecialchars($backendTitle, ENT_QUOTES, 'UTF-8'); ?></h4>
                <small class="text-muted">Simple Cafe Billing System &mdash; 1-Click Database Importer</small>
            </div>
            <a href="login.php" class="btn btn-outline-light btn-sm"><i class="fas fa-sign-in-alt mr-1"></i> Go to Login</a>
        </div>
        <div class="card-body p-4">

            <?php if ($importResult !== null): ?>
                <?php if ($importResult['success']): ?>
                    <div class="alert alert-success">
                        <strong><i class="fas fa-check-circle mr-1"></i> Database Import Successful!</strong>
                        Executed <?php echo (int) $importResult['executed']; ?> SQL statements cleanly.
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <strong><i class="fas fa-exclamation-triangle mr-1"></i> Import completed with errors (executed <?php echo (int) $importResult['executed']; ?> statements):</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($importResult['errors'] as $err): ?>
                                <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <h5 class="text-white mb-3"><i class="fas fa-heartbeat text-danger mr-2"></i>Connection Health Status</h5>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered">
                    <tbody>
                        <tr>
                            <th style="width: 30%;">Active Driver</th>
                            <td>
                                <?php if ($health['driver'] === 'd1'): ?>
                                    <span class="badge badge-warning text-dark badge-pill-custom">Cloudflare D1 (SQLite Edge)</span>
                                <?php else: ?>
                                    <span class="badge badge-info badge-pill-custom">MySQL / MariaDB</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Connection Status</th>
                            <td>
                                <?php if ($health['connected']): ?>
                                    <span class="badge badge-success badge-pill-custom">CONNECTED</span>
                                <?php else: ?>
                                    <span class="badge badge-danger badge-pill-custom">DISCONNECTED</span>
                                    <div class="text-warning small mt-1"><?php echo htmlspecialchars((string) $health['error'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Cloudflare D1 Env Vars</th>
                            <td>
                                <?php foreach ($health['cf_env_detected'] as $envKey => $isSet): ?>
                                    <span class="badge <?php echo $isSet ? 'badge-success' : 'badge-secondary'; ?> mr-1">
                                        <?php echo htmlspecialchars($envKey, ENT_QUOTES, 'UTF-8'); ?>: <?php echo $isSet ? 'SET' : 'MISSING'; ?>
                                    </span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Endpoint / Server</th>
                            <td><code><?php echo htmlspecialchars($health['host'] . ':' . $health['port'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        </tr>
                        <tr>
                            <th>Database</th>
                            <td>
                                <code><?php echo htmlspecialchars($health['database_name'], ENT_QUOTES, 'UTF-8'); ?></code>
                                <?php if ($health['database_name'] !== $health['database']): ?>
                                    <small class="text-muted ml-1">(<?php echo htmlspecialchars($health['database'], ENT_QUOTES, 'UTF-8'); ?>)</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Transport Encryption</th>
                            <td>
                                <?php if ($health['ssl_enabled']): ?>
                                    <span class="badge badge-info">SSL / TLS Enabled</span>
                                    <?php if ($health['ssl_cipher']): ?>
                                        <span class="ml-2 text-success small"><code><?php echo htmlspecialchars($health['ssl_cipher'], ENT_QUOTES, 'UTF-8'); ?></code></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-secondary">SSL Disabled</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Engine Version</th>
                            <td><?php echo $health['mysql_version'] ? '<code>' . htmlspecialchars($health['mysql_version'], ENT_QUOTES, 'UTF-8') . '</code>' : '<span class="text-muted">N/A</span>'; ?></td>
                        </tr>
                        <tr>
                            <th>JSON Health Endpoint</th>
                            <td><a href="db_setup.php?health=1" class="text-warning"><code>db_setup.php?health=1</code></a></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h5 class="text-white mb-3"><i class="fas fa-table text-warning mr-2"></i>Tables &amp; Admin Verification</h5>
            <div class="table-responsive mb-4">
                <table class="table table-sm table-bordered">
                    <thead>
                        <tr>
                            <th>Table Name</th>
                            <th>Status</th>
                            <th>Row Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($health['tables'] as $tblName => $tblInfo): ?>
                            <tr>
                                <td><code><?php echo htmlspecialchars($tblName, ENT_QUOTES, 'UTF-8'); ?></code></td>
                                <td>
                                    <?php if ($tblInfo['exists']): ?>
                                        <span class="badge badge-success">Exists</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Missing</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $tblInfo['rows'] !== null ? (int) $tblInfo['rows'] : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($health['tables'])): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">Connect to database to inspect tables.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="alert <?php echo $health['admin_user'] ? 'alert-success' : 'alert-secondary'; ?> d-flex justify-content-between align-items-center">
                <div>
                    <?php if ($health['admin_user']): ?>
                        <i class="fas fa-user-shield mr-2"></i>
                        <strong>Admin User Verified:</strong>
                        Username <code><?php echo htmlspecialchars($health['admin_user']['username'], ENT_QUOTES, 'UTF-8'); ?></code>
                        (ID #<?php echo (int) $health['admin_user']['id']; ?>) is ready!
                    <?php else: ?>
                        <i class="fas fa-user-times mr-2"></i>
                        <strong>Admin User Not Found:</strong> Import <code><?php echo htmlspecialchars($sqlDisplayPath, ENT_QUOTES, 'UTF-8'); ?></code> below to create tables &amp; default admin user.
                    <?php endif; ?>
                </div>
                <?php if ($health['ok']): ?>
                    <a href="login.php" class="btn btn-success font-weight-bold">
                        <i class="fas fa-sign-in-alt mr-1"></i> Login Now
                    </a>
                <?php endif; ?>
            </div>

            <hr style="border-color: #4a2e1f;">

            <h5 class="text-white mb-2"><i class="fas fa-cloud-upload-alt text-success mr-2"></i>1-Click Database Import</h5>
            <p class="text-muted small mb-3">
                Imports <code><?php echo htmlspecialchars($sqlDisplayPath, ENT_QUOTES, 'UTF-8'); ?></code> into <code><?php echo htmlspecialchars($health['database_name'], ENT_QUOTES, 'UTF-8'); ?></code>.
            </p>

            <form method="POST" onsubmit="return confirm('Import <?php echo htmlspecialchars($sqlDisplayPath, ENT_QUOTES, 'UTF-8'); ?> into <?php echo htmlspecialchars($health['database_name'], ENT_QUOTES, 'UTF-8'); ?>?');">
                <input type="hidden" name="action" value="import_db">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="drop_existing" name="drop_existing" value="1" <?php echo $health['all_tables_present'] ? '' : 'checked'; ?>>
                    <label class="form-check-label" for="drop_existing">
                        Clean Re-import (Drop existing tables before importing)
                    </label>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary mr-2" <?php echo $health['connected'] ? '' : 'disabled'; ?>>
                        <i class="fas fa-bolt mr-1"></i> 1-Click Import SQL to Database
                    </button>
                    <?php if ($health['ok']): ?>
                        <a href="login.php" class="btn btn-success">
                            <i class="fas fa-arrow-right mr-1"></i> Proceed to Admin Login
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
