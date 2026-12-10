<?php
declare(strict_types=1);

require __DIR__ . '/../../config/db.php';
header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$statusFilter = $_GET['status'] ?? null;

try {
    $pdo = db();

    // GET /api/customers/{id}/transfers
    if ($id) {
        $sql = "SELECT t.*, r.full_name AS recipient_name
                FROM transfers t
                JOIN recipients r ON r.id = t.recipient_id
                WHERE t.customer_id = ?";
        
        $params = [$id];

        if ($statusFilter) {
            $sql .= " AND t.status = ?";
            $params[] = strtoupper($statusFilter);
        }

        $sql .= " ORDER BY t.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['data' => $stmt->fetchAll()]);
        exit;
    }

    // GET /api/customers (List all)
    $res = $pdo->query('SELECT id, full_name, email FROM customers ORDER BY full_name');
    $customers = [];
    while ($c = $res->fetch()) {
        $stmt = $pdo->prepare('SELECT id, full_name FROM recipients WHERE customer_id = ?');
        $stmt->execute([$c['id']]);
        $c['recipients'] = $stmt->fetchAll();
        $customers[] = $c;
    }
    echo json_encode(['data' => $customers]);

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}