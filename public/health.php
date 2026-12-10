<?php
declare(strict_types=1);
require __DIR__ . '/../../config/db.php';
header('Content-Type: application/json');

try {
    // Try a simple query to test the DB connection
    db()->query('SELECT 1');
    echo json_encode(['status' => 'ok']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database unreachable']);
}