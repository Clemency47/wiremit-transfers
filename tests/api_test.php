<?php
declare(strict_types=1);

// Change this if your local URL is different
$baseUrl = 'http://localhost/wiremit-transfers/public/api';

function test(string $name, string $url, string $method = 'GET', ?array $body = null, int $expectedStatus = 200) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    
    if ($body) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    }

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status === $expectedStatus) {
        echo "✅ PASS: $name (Status $status)\n";
    } else {
        echo "❌ FAIL: $name -> Expected $expectedStatus, got $status\n";
        echo "   Response: $response\n";
    }
}

echo "Running API Tests...\n\n";

// 1. Health Check (Valid)
test('GET /health returns 200', "$baseUrl/health", 'GET', null, 200);

// 2. Valid POST Transfer
test('POST /transfers valid input', "$baseUrl/transfers", 'POST', [
    'customerId' => 1,
    'recipientId' => 1,
    'amount' => 50.00
], 201);

// 3. Invalid Input (Amount too low)
test('POST /transfers amount < 10', "$baseUrl/transfers", 'POST', [
    'customerId' => 1,
    'recipientId' => 1,
    'amount' => 5.00
], 400);

// 4. Invalid Input (Recipient does not belong to customer)
test('POST /transfers wrong recipient', "$baseUrl/transfers", 'POST', [
    'customerId' => 1,
    'recipientId' => 3, // Customer 1 trying to send to Customer 2's recipient
    'amount' => 50.00
], 400);

// 5. GET /transfers/{id} (Not Found)
test('GET /transfers/9999 returns 404', "$baseUrl/transfers/9999", 'GET', null, 404);

// 6. GET /customers/{id}/transfers
test('GET /customers/1/transfers', "$baseUrl/customers/1/transfers", 'GET', null, 200);