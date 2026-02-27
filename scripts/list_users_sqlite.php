<?php

function listUsersFromFile($path) {
    echo "\n--- Users in: $path ---\n";
    if (!file_exists($path)) {
        echo "(file missing)\n";
        return;
    }

    try {
        $pdo = new PDO('sqlite:' . $path);
        $stmt = $pdo->query('SELECT id, email, name, is_admin FROM users');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!count($rows)) {
            echo "(no rows)\n";
            return;
        }
        foreach ($rows as $r) {
            echo "id={$r['id']} email={$r['email']} name={$r['name']} is_admin=" . ($r['is_admin'] ? '1' : '0') . "\n";
        }
    } catch (Throwable $e) {
        echo "Error reading $path: " . $e->getMessage() . "\n";
    }
}

$base = __DIR__ . '/../database/';
listUsersFromFile($base . 'database.sqlite');
listUsersFromFile($base . 'nativephp.sqlite');
