<?php
declare(strict_types=1);

require __DIR__ . '/../../config/db.php';
require __DIR__ . '/../../config/fees.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = db();

    if ($method === 'GET') {
        // List transfers with names joined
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

    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $customerId  = (int)($body['customer_id']  ?? 0);
        $recipientId = (int)($body['recipient_id'] ?? 0);
        $amount      = (float)($body['amount']     ?? 0);

        // Validate amount
        if ($err = validate_amount($amount)) {
            http_response_code(422);
            echo json_encode(['error' => $err]);
            exit;
        }

        // Verify recipient belongs to customer
        $chk = $pdo->prepare('SELECT 1 FROM recipients WHERE id = ? AND customer_id = ?');
        $chk->execute([$recipientId, $customerId]);
        if (!$chk->fetchColumn()) {
            http_response_code(422);
            echo json_encode(['error' => 'Recipient does not belong to customer']);
            exit;
        }

        // UPDATED: using calculate_fee instead of calc_fee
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
            'amount'     => $amount,
            'fee'        => $fee,
            'total'      => $total,
            'status'     => 'PENDING',
            'created_at' => $row['created_at'],
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}