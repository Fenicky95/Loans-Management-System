<?php

$path = getenv('APPDATA') . DIRECTORY_SEPARATOR . 'randm-loans-system' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sqlite';

echo "Storage database path: {$path}" . PHP_EOL;

if (! file_exists($path)) {
    echo "Storage database missing" . PHP_EOL;
    exit(1);
}

$pdo = new PDO('sqlite:' . $path);
$users = $pdo->query('SELECT email, password FROM users')->fetchAll(PDO::FETCH_ASSOC);
print_r($users);
