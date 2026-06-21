<?php
require __DIR__ . '/config/config.php';
$config = require __DIR__ . '/config/config.php';
try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s', $config['db']['host'], $config['db']['port'], $config['db']['name']);
    new PDO($dsn, $config['db']['user'], $config['db']['password']);
    echo "OK\n";
} catch (PDOException $e) {
    echo "FAIL: " . $e->getMessage() . "\n";
}
