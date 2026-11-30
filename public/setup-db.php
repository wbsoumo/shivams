<?php

declare(strict_types=1);

/**
 * One-Click Database Importer & .env Setup for Shivam's Mobile Accessories.
 * Works standalone (no Composer vendor/ or existing DB tables required).
 */
$rootDir = is_dir(dirname(__DIR__).'/deploys/current')
    ? dirname(__DIR__).'/deploys/current'
    : dirname(__DIR__);
$envPath = $rootDir.'/.env';
$envExamplePath = $rootDir.'/.env.example';
$sqlPath = $rootDir.'/database/shivams_db.sql';
$lockPath = $rootDir.'/storage/app/db_installed.lock';

if (file_exists($lockPath)) {
    http_response_code(403);
    exit('<!DOCTYPE html><html><body style="font-family:sans-serif;padding:40px;text-align:center;">
        <h2 style="color:#D91E2A;">Setup Already Completed</h2>
        <p>Database has already been imported and locked (<code>storage/app/db_installed.lock</code>).</p>
        <p><a href="/" style="color:#D91E2A;font-weight:bold;">Go to Website</a> &bull; <a href="/admin" style="color:#5B21B6;font-weight:bold;">Admin Panel</a></p>
    </body></html>');
}

function parseEnvFile(string $path): array
{
    if (! is_file($path)) {
        return [];
    }
    $vars = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $trimmed, 2);
        $vars[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }

    return $vars;
}

function writeEnvConfig(string $envPath, string $envExamplePath, array $updates): void
{
    $content = is_file($envPath)
        ? file_get_contents($envPath)
        : (is_file($envExamplePath) ? file_get_contents($envExamplePath) : '');

    if ($content === false) {
        $content = '';
    }

    foreach ($updates as $key => $val) {
        $escaped = preg_match('/[\s#"\'=]/', $val) ? '"'.str_replace('"', '\"', $val).'"' : $val;
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
        if (preg_match($pattern, $content)) {
            $content = preg_replace($pattern, $key.'='.$escaped, $content);
        } else {
            $content .= "\n".$key.'='.$escaped;
        }
    }

    file_put_contents($envPath, ltrim($content, "\n"));
}

function importSqlDump(PDO $pdo, string $sqlFile): int
{
    $handle = fopen($sqlFile, 'r');
    if ($handle === false) {
        throw new RuntimeException('Could not open SQL file: '.$sqlFile);
    }

    $statement = '';
    $executed = 0;

    while (($line = fgets($handle)) !== false) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*M!')) {
            continue;
        }
        $statement .= $line;
        if (str_ends_with($trimmed, ';')) {
            $pdo->exec($statement);
            $statement = '';
            $executed++;
        }
    }

    fclose($handle);

    return $executed;
}

$existingEnv = parseEnvFile($envPath);
$defaults = [
    'app_url' => $existingEnv['APP_URL'] ?? 'https://shivamsglobe.com',
    'db_host' => $existingEnv['DB_HOST'] ?? 'localhost',
    'db_port' => $existingEnv['DB_PORT'] ?? '3306',
    'db_database' => $existingEnv['DB_DATABASE'] ?? 'shivamsg1_shivam',
    'db_username' => $existingEnv['DB_USERNAME'] ?? 'shivamsg1_shivam',
    'db_password' => $existingEnv['DB_PASSWORD'] ?? '',
];

$error = null;
$success = null;
$vendorExists = file_exists($rootDir.'/vendor/autoload.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appUrl = rtrim(trim((string) ($_POST['app_url'] ?? $defaults['app_url'])), '/');
    $dbHost = trim((string) ($_POST['db_host'] ?? $defaults['db_host']));
    $dbPort = trim((string) ($_POST['db_port'] ?? $defaults['db_port']));
    $dbName = trim((string) ($_POST['db_database'] ?? $defaults['db_database']));
    $dbUser = trim((string) ($_POST['db_username'] ?? $defaults['db_username']));
    $dbPass = (string) ($_POST['db_password'] ?? $defaults['db_password']);

    $defaults = [
        'app_url' => $appUrl,
        'db_host' => $dbHost,
        'db_port' => $dbPort,
        'db_database' => $dbName,
        'db_username' => $dbUser,
        'db_password' => $dbPass,
    ];

    try {
        if (! is_file($sqlPath)) {
            throw new RuntimeException('SQL dump not found at database/shivams_db.sql');
        }

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $count = importSqlDump($pdo, $sqlPath);

        $appKey = $existingEnv['APP_KEY'] ?? '';
        if ($appKey === '') {
            $appKey = 'base64:'.base64_encode(random_bytes(32));
        }

        writeEnvConfig($envPath, $envExamplePath, [
            'APP_NAME' => "Shivam's",
            'APP_ENV' => 'production',
            'APP_KEY' => $appKey,
            'APP_DEBUG' => 'false',
            'APP_URL' => $appUrl,
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $dbHost,
            'DB_PORT' => $dbPort,
            'DB_DATABASE' => $dbName,
            'DB_USERNAME' => $dbUser,
            'DB_PASSWORD' => $dbPass,
            'SESSION_DRIVER' => 'file',
            'CACHE_STORE' => 'file',
        ]);

        $storageAppDir = dirname($lockPath);
        if (! is_dir($storageAppDir)) {
            mkdir($storageAppDir, 0775, true);
        }
        file_put_contents($lockPath, 'Installed at '.date('c'));

        $success = "Database imported successfully ({$count} SQL statements executed), .env configured, and installer locked!";
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shivam's — One-Click Database Import</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #FDF1F2; color: #111827; margin: 0; padding: 32px 16px; }
        .card { max-width: 540px; margin: 0 auto; background: #fff; border-radius: 18px; border-top: 4px solid #D91E2A; box-shadow: 0 10px 30px rgba(0,0,0,0.08); padding: 28px; }
        .brand { color: #D91E2A; font-size: 26px; font-weight: 900; font-style: italic; margin-bottom: 4px; }
        label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 5px; margin-top: 12px; }
        input { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #D1D5DB; border-radius: 10px; font-size: 14px; }
        .btn { display: inline-block; width: 100%; margin-top: 20px; padding: 13px; border: 0; border-radius: 999px; background: #D91E2A; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; text-align: center; text-decoration: none; }
        .btn:hover { background: #B51620; }
        .alert { padding: 12px 14px; border-radius: 10px; font-size: 14px; margin-top: 14px; }
        .alert-err { background: #FEE2E2; color: #991B1B; }
        .alert-ok { background: #DCFCE7; color: #166534; }
        .alert-warn { background: #FEF3C7; color: #92400E; }
    </style>
</head>
<body>
    <div class="card">
        <div class="brand">Shivam's</div>
        <div style="font-size:14px;color:#6B7280;margin-bottom:14px;">One-Click Database Import &amp; Environment Setup</div>

        <?php if (! $vendorExists) { ?>
            <div class="alert alert-warn">
                <strong>Note:</strong> <code>vendor/</code> is not present yet. If your host's Git auto-deploy does not run <code>composer install</code>, run <code>composer install --no-dev</code> in hosting Terminal after importing the DB.
            </div>
        <?php } ?>

        <?php if ($error) { ?>
            <div class="alert alert-err"><strong>Import Failed:</strong> <?= htmlspecialchars($error) ?></div>
        <?php } ?>

        <?php if ($success) { ?>
            <div class="alert alert-ok"><strong>Success!</strong> <?= htmlspecialchars($success) ?></div>
            <div style="margin-top:18px;display:flex;gap:10px;">
                <a href="/" class="btn" style="margin-top:0;">Open Storefront</a>
                <a href="/admin" class="btn" style="margin-top:0;background:#5B21B6;">Open Admin Panel</a>
            </div>
            <p style="font-size:12px;color:#6B7280;margin-top:14px;">
                Default Admin: <code>admin@shivams.in</code> / <code>Admin@1234</code> (change password immediately).
            </p>
        <?php } else { ?>
            <form method="POST">
                <label>Website URL</label>
                <input type="url" name="app_url" required value="<?= htmlspecialchars($defaults['app_url']) ?>">

                <label>Database Host</label>
                <input type="text" name="db_host" required value="<?= htmlspecialchars($defaults['db_host']) ?>">

                <label>Database Port</label>
                <input type="text" name="db_port" required value="<?= htmlspecialchars($defaults['db_port']) ?>">

                <label>MySQL Database Name</label>
                <input type="text" name="db_database" required value="<?= htmlspecialchars($defaults['db_database']) ?>">

                <label>MySQL Username</label>
                <input type="text" name="db_username" required value="<?= htmlspecialchars($defaults['db_username']) ?>">

                <label>MySQL Password</label>
                <input type="password" name="db_password" required value="<?= htmlspecialchars($defaults['db_password']) ?>" placeholder="Enter your hosting MySQL password">

                <button type="submit" class="btn">Import Database &amp; Configure in One Click</button>
            </form>
        <?php } ?>
    </div>
</body>
</html>
