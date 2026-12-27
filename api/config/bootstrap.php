<?php

declare(strict_types=1);

// Apply safe error handling before loading any private configuration.

/* KIMIA AI bootstrap: secrets must live outside the public web root. */
define('KIMIA_ROOT', dirname(__DIR__));

$environment = getenv('KIMIA_ENV');
if ($environment === false || $environment === '') {
    $isLocal = in_array(
        $_SERVER['SERVER_NAME'] ?? '',
        ['localhost', '127.0.0.1'],
        true
    );

    $environment = $isLocal ? 'development' : 'production';
}
if (!in_array($environment, ['production', 'development'], true)) {
    throw new RuntimeException('Invalid KIMIA_ENV value.');
}
define('KIMIA_ENV', $environment);

if (KIMIA_ENV === 'production') {
    $privateConfig = getenv('KIMIA_PRIVATE_CONFIG') ?: '/home/chemenga/kimia_private/config.php';
    if (!is_file($privateConfig) || !is_readable($privateConfig)) {
        error_log('KIMIA private configuration is unavailable.');
        throw new RuntimeException('Private configuration is unavailable.');
    }
    require_once $privateConfig;
} else {
    $localConfig = __DIR__ . '/config.local.php';
    if (!is_file($localConfig) || !is_readable($localConfig)) {
        throw new RuntimeException('Local configuration is unavailable.');
    }
    require_once $localConfig;
}

if (!isset($pdo) || !$pdo instanceof PDO) {
    throw new RuntimeException('Database connection was not initialized.');
}

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
