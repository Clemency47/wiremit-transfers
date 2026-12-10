<?php
declare(strict_types=1);
require __DIR__ . '/../../config/db.php';
header('Content-Type: application/json');

try {
    $pdo = db();
    $customers = $pdo->query('SELECT id, full_name, email FROM customers ORDER BY full_name')
                     ->fetchAll();
    foreach ($customers as &$c) {
        $r = $pdo->prepare('SELECT id, full_name FROM recipients WHERE customer_id = ?');
        $r->execute([$c['id']]);
        $c['recipients'] = $r->fetchAll();
    }
    echo json_encode(['data' => $customers]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}