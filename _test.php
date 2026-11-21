<?php
echo "OK: " . date('Y-m-d H:i:s') . "\n";
echo "PHP: " . PHP_VERSION . "\n";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=xindapay', 'root', 'root');
    $stmt = $pdo->query('SELECT COUNT(*) FROM pay_order');
    echo "Orders: " . $stmt->fetchColumn() . "\n";
} catch (Exception $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
}