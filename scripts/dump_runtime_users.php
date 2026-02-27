<?php

$path = getenv('APPDATA') . '\\randm-loans-system\\storage\\database\\database.sqlite';

if (! file_exists($path)) {
    fwrite(STDERR, "Runtime database missing: {$path}" . PHP_EOL);
    exit(1);
}

$pdo = new PDO('sqlite:' . $path);
$rows = $pdo->query('SELECT id, email, password FROM users')->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    echo implode(' | ', $row) . PHP_EOL;
}
