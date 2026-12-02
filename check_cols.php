<?php
require __DIR__ . '/db.php';
$pdo = db();
$cols = $pdo->query('SHOW COLUMNS FROM kokurikuler')->fetchAll(PDO::FETCH_COLUMN);
echo implode(', ', $cols) . PHP_EOL;
