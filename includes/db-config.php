<?php
/**
 * Database connection configuration.
 * Production values come from the QFT_DB_* environment variables.
 * The XAMPP defaults below are for local development only.
 */
$production = strtolower((string) (getenv('QFT_ENV') ?: 'development')) === 'production';
$host = getenv('QFT_DB_HOST');
$port = getenv('QFT_DB_PORT');
$name = getenv('QFT_DB_NAME');
$user = getenv('QFT_DB_USER');
$pass = getenv('QFT_DB_PASS');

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
