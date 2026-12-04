<?php

// Ensure writable storage and cache directories exist on Vercel's serverless /tmp filesystem
foreach ([
    '/tmp/storage/app/public',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
] as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Guard against trailing CR/LF in serverless environment secrets
if ($appKey = ($_ENV['APP_KEY'] ?? getenv('APP_KEY') ?: null)) {
    $cleanKey = trim((string) $appKey);
    $_ENV['APP_KEY'] = $cleanKey;
    $_SERVER['APP_KEY'] = $cleanKey;
    putenv('APP_KEY='.$cleanKey);
}

// Automatically wire Vercel Neon Postgres connection when DB_HOST is not set
$dbUrl = $_ENV['POSTGRES_URL'] ?? getenv('POSTGRES_URL') ?: ($_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL') ?: null);
if ($dbUrl && empty($_ENV['DB_HOST']) && ! getenv('DB_HOST')) {
    $cleanUrl = trim((string) $dbUrl);
    $parts = parse_url($cleanUrl);
    $port = (string) ($parts['port'] ?? 5432);

    $overrides = [
        'DB_CONNECTION' => 'pgsql',
        'DB_URL' => $cleanUrl,
        'DB_HOST' => $parts['host'] ?? '',
        'DB_PORT' => $port,
        'DB_DATABASE' => isset($parts['path']) ? ltrim($parts['path'], '/') : 'neondb',
        'DB_USERNAME' => isset($parts['user']) ? urldecode($parts['user']) : '',
        'DB_PASSWORD' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
        'DB_SSLMODE' => 'require',
    ];

    foreach ($overrides as $k => $v) {
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
        putenv("{$k}={$v}");
    }
}

$_ENV['APP_CONFIG_CACHE'] = '/tmp/bootstrap/cache/config.php';
$_ENV['APP_ROUTES_CACHE'] = '/tmp/bootstrap/cache/routes.php';
$_ENV['APP_EVENTS_CACHE'] = '/tmp/bootstrap/cache/events.php';
$_ENV['APP_PACKAGES_CACHE'] = '/tmp/bootstrap/cache/packages.php';
$_ENV['APP_SERVICES_CACHE'] = '/tmp/bootstrap/cache/services.php';
$_ENV['VIEW_COMPILED_PATH'] = '/tmp/storage/framework/views';

require __DIR__.'/../public/index.php';
