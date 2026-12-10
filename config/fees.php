<?php
declare(strict_types=1);

function calc_fee(float $amount): float {
    // 3% with USD 2.00 minimum
    return max(2.00, round($amount * 0.03, 2));
}

function validate_amount(float $amount): ?string {
    if ($amount < 10)  return 'Amount must be at least USD 10.00';
    if ($amount > 1000) return 'Amount must be at most USD 1000.00';
    return null;
}