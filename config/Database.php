<?php
declare(strict_types=1);

$localConfigPath = __DIR__ . '/Database.local.php';
$databaseConfig = [];

if (is_file($localConfigPath)) {
    $databaseConfig = require $localConfigPath;

    if (!is_array($databaseConfig)) {
        http_response_code(500);
        exit('Database.local.php must return a configuration array.');
    }
}

$host = $databaseConfig['host'] ?? getenv('SMS_DB_HOST');
$db = $databaseConfig['database'] ?? getenv('SMS_DB_NAME');
$user = $databaseConfig['username'] ?? getenv('SMS_DB_USER');
$pass = $databaseConfig['password'] ?? getenv('SMS_DB_PASSWORD');
$charset = $databaseConfig['charset'] ?? getenv('SMS_DB_CHARSET');
$port = $databaseConfig['port'] ?? getenv('SMS_DB_PORT');
$sslCa = $databaseConfig['ssl_ca'] ?? getenv('SMS_DB_SSL_CA');

if (
    getenv('VERCEL') === '1' &&
    (
        !is_string($host) || $host === '' ||
        !is_string($db) || $db === '' ||
        !is_string($user) || $user === '' ||
        !is_string($pass) || $pass === ''
    )
) {
    http_response_code(500);
    exit('Configure SMS_DB_HOST, SMS_DB_NAME, SMS_DB_USER, and SMS_DB_PASSWORD in Vercel.');
}

$host = is_string($host) && $host !== '' ? $host : '127.0.0.1';
$db = is_string($db) && $db !== '' ? $db : 'student_management_system';
$user = is_string($user) && $user !== '' ? $user : 'root';
$pass = is_string($pass) ? $pass : '';
$charset = is_string($charset) && $charset !== '' ? $charset : 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
if ($port !== false && $port !== null && $port !== '') {
    $validatedPort = filter_var(
        $port,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 65535]]
    );

    if ($validatedPort === false) {
        http_response_code(500);
        exit('SMS_DB_PORT must be an integer between 1 and 65535.');
    }

    $dsn .= ';port=' . $validatedPort;
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

if (getenv('VERCEL') === '1' || getenv('SMS_DB_SSL') === '1') {
    if (!is_string($sslCa) || $sslCa === '') {
        $sslCa = '/etc/ssl/certs/ca-certificates.crt';
    }

    if (!is_file($sslCa) || !is_readable($sslCa)) {
        http_response_code(500);
        exit('The configured MySQL TLS CA certificate is missing or unreadable.');
    }

    $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check your database settings.');
}
