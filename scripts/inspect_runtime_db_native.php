<?php

$path = getenv('APPDATA') . DIRECTORY_SEPARATOR . 'randm-loans-system' . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sqlite';

echo "Native connection path: {$path}" . PHP_EOL;

if (! file_exists($path)) {
    echo "File missing" . PHP_EOL;
    exit(1);
}

$pdo = new PDO('sqlite:' . $path);
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
echo 'Tables: ' . json_encode($tables) . PHP_EOL;

if (in_array('users', $tables, true)) {
    $users = $pdo->query('SELECT email, password FROM users')->fetchAll(PDO::FETCH_ASSOC);
    print_r($users);

    $admin = $pdo->query("SELECT password FROM users WHERE email = 'felicia@admin.com'")->fetchColumn();

    if ($admin) {
        $password = getenv('ADMIN_DEFAULT_PASSWORD') ?: 'password123';
        echo "Password matches? " . (password_verify($password, $admin) ? 'yes' : 'no') . PHP_EOL;
    } else {
        echo "Admin user not found" . PHP_EOL;
    }
} else {
    echo "Users table missing" . PHP_EOL;
}
