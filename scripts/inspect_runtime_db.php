<?php

$candidates = [
    getenv('APPDATA') . '\\RandMLoans\\storage\\database\\database.sqlite',
    getenv('APPDATA') . '\\randm-loans-system\\storage\\database\\database.sqlite',
];

$path = null;

foreach ($candidates as $candidate) {
    if (file_exists($candidate)) {
        $path = $candidate;
        break;
    }
}

if (! $path) {
    echo "Runtime database file not found in known locations." . PHP_EOL;
    exit(1);
}

echo "Runtime database path: {$path}" . PHP_EOL;

try {
    $pdo = new PDO('sqlite:' . $path);
    $stmt = $pdo->query("SELECT email, password FROM users WHERE email = 'felicia@admin.com'");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (! $row) {
        echo "Admin user not found." . PHP_EOL;
        exit(1);
    }

    echo "Admin record:\n";
    foreach ($row as $key => $value) {
        echo "  {$key}: {$value}" . PHP_EOL;
    }

    require __DIR__ . '/../vendor/autoload.php';
    $password = getenv('ADMIN_DEFAULT_PASSWORD') ?: 'password123';

    $verified = password_verify($password, $row['password']) ? 'yes' : 'no';
    echo "Password '{$password}' matches hash? {$verified}" . PHP_EOL;
} catch (Throwable $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
