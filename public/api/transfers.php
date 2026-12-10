<?php
declare(strict_types=1);

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../config/fees.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? null;

try {
    $pdo = db();

    // GET /api/transfers (List all)
    if ($method === 'GET' && !$id) {
        $stmt = $pdo->query(
            "SELECT t.*, c.full_name AS customer_name, r.full_name AS recipient_name
             FROM transfers t
             JOIN customers c  ON c.id = t.customer_id
             JOIN recipients r ON r.id = t.recipient_id
             ORDER BY t.created_at DESC LIMIT 50"
        );
        echo json_encode(['data' => $stmt->fetchAll()]);
        exit;
    }

    // GET /api/transfers/{id} (Get one)
    if ($method === 'GET' && $id) {
        $stmt = $pdo->prepare(
            "SELECT t.*, c.full_name AS customer_name, r.full_name AS recipient_name
             FROM transfers t
             JOIN customers c ON c.id = t.customer_id
             JOIN recipients r ON r.id = t.recipient_id
             WHERE t.id = ?"
        );
        $stmt->execute([$id]);
        $transfer = $stmt->fetch();
        
        if (!$transfer) {
            http_response_code(404);
            echo json_encode(['error' => 'Transfer not found']);
            exit;
        }
        echo json_encode($transfer);
        exit;
    }

    // POST /api/transfers (Create)
    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $customerId  = (int)($body['customerId'] ?? 0);
        $recipientId = (int)($body['recipientId'] ?? 0);
        $amount      = (float)($body['amount'] ?? 0);

        if ($err = validate_amount($amount)) {
            http_response_code(400); // Brief requires 400 for invalid input
            echo json_encode(['error' => $err]);
            exit;
        }

        // Check customer exists
        $chkC = $pdo->prepare('SELECT 1 FROM customers WHERE id = ?');
        $chkC->execute([$customerId]);
        if (!$chkC->fetchColumn()) {
            http_response_code(400);
            echo json_encode(['error' => 'Customer does not exist']);
            exit;
        }

        // Check recipient belongs to customer
        $chkR = $pdo->prepare('SELECT 1 FROM recipients WHERE id = ? AND customer_id = ?');
        $chkR->execute([$recipientId, $customerId]);
        if (!$chkR->fetchColumn()) {
            http_response_code(400);
            echo json_encode(['error' => 'Recipient does not exist or does not belong to customer']);
            exit;
        }

        $fee   = calculate_fee($amount);
        $total = round($amount + $fee, 2);

        $ins = $pdo->prepare(
            "INSERT INTO transfers (customer_id, recipient_id, amount, fee, total, status)
             VALUES (?, ?, ?, ?, ?, 'PENDING') RETURNING id, created_at"
        );
        $ins->execute([$customerId, $recipientId, $amount, $fee, $total]);
        $row = $ins->fetch();

        http_response_code(201);
        echo json_encode([
            'id'         => (int)$row['id'],
            'customerId' => $customerId,
            'recipientId'=> $recipientId,
            'amount'     => $amount,
            'fee'        => $fee,
            'total'      => $total,
            'status'     => 'PENDING',
            'created_at' => $row['created_at'],
        ]);
        exit;
    }

    // PATCH /api/transfers/{id}/cancel
    if ($method === 'PATCH' && $id && $action === 'cancel') {
        // Check current status
        $chk = $pdo->prepare('SELECT status FROM transfers WHERE id = ?');
        $chk->execute([$id]);
        $status = $chk->fetchColumn();

        if ($status === false) {
            http_response_code(404);
            echo json_encode(['error' => 'Transfer not found']);
            exit;
        }

        if ($status !== 'PENDING') {
            http_response_code(409); // Conflict
            echo json_encode(['error' => 'Only PENDING transfers can be cancelled']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE transfers SET status = 'CANCELLED' WHERE id = ?");
        $upd->execute([$id]);

        echo json_encode(['message' => 'Transfer cancelled successfully']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}