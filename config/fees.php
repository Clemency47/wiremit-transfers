<?php
declare(strict_types=1);

/**
 * Calculates the transfer fee (3% with a minimum of USD 2.00).
 */
function calculate_fee(float $amount): float {
    $fee = $amount * 0.03;
    if ($fee < 2.00) {
        $fee = 2.00;
    }
    return round($fee, 2);
}

/**
 * Validates that the amount is between 10 and 1000.
 */
function validate_amount(float $amount): ?string {
    if ($amount < 10.0)   return 'Amount must be at least USD 10.00';
    if ($amount > 1000.0) return 'Amount must be at most USD 1000.00';
    return null;
}