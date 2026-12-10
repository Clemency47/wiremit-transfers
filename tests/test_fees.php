<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/fees.php';

echo "Running Fee Calculation Tests...\n\n";

$testCases = [
    ['amount' => 10.00, 'expected' => 2.00],
    ['amount' => 50.00, 'expected' => 2.00],
    ['amount' => 66.67, 'expected' => 2.00],
    ['amount' => 100.00, 'expected' => 3.00],
    ['amount' => 1000.00, 'expected' => 30.00],
    // Additional edge cases
    ['amount' => 66.66, 'expected' => 2.00],
    ['amount' => 100.01, 'expected' => 3.00]
];

$passed = 0;
$failed = 0;

foreach ($testCases as $test) {
    $amount = $test['amount'];
    $expected = $test['expected'];
    
    $actual = calculate_fee($amount);
    
    if ($actual === $expected) {
        echo "✅ PASS: Amount $amount -> Fee $actual\n";
        $passed++;
    } else {
        echo "❌ FAIL: Amount $amount -> Expected $expected, Got $actual\n";
        $failed++;
    }
}

echo "\n-------------------------\n";
echo "Results: $passed passed, $failed failed.\n";