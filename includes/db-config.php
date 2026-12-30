<?php
/**
 * Database connection configuration.
 * Production values come from the QFT_DB_* environment variables.
 * The XAMPP defaults below are for local development only.
 */
$host = getenv('QFT_DB_HOST');
$port = getenv('QFT_DB_PORT');
$name = getenv('QFT_DB_NAME');
$user = getenv('QFT_DB_USER');
$pass = getenv('QFT_DB_PASS');
$private = defined('QFT_PRIVATE_CONFIG') ? QFT_PRIVATE_CONFIG : [];
$database = is_array($private['database'] ?? null) ? $private['database'] : [];
$production = strtolower((string) (getenv('QFT_ENV') ?: ($private['env'] ?? 'development'))) === 'production';
$host = ($host !== false && $host !== '') ? $host : ($database['host'] ?? false);
$port = ($port !== false && $port !== '') ? $port : ($database['port'] ?? false);
$name = ($name !== false && $name !== '') ? $name : ($database['name'] ?? false);
$user = ($user !== false && $user !== '') ? $user : ($database['user'] ?? false);
$pass = ($pass !== false && $pass !== '') ? $pass : ($database['pass'] ?? false);

if ($production && (!$host || !$name || !$user || $pass === false || $pass === '')) {
    throw new RuntimeException('Production database environment variables are not configured.');
}

return [
    'host' => ($host !== false && $host !== '') ? $host : '127.0.0.1',
    'port' => ($port !== false && ctype_digit($port)) ? (int) $port : 3306,
    'name' => ($name !== false && $name !== '') ? $name : 'quantumft',
    'user' => ($user !== false && $user !== '') ? $user : 'root',
    'pass' => ($pass !== false) ? $pass : '',
];
