<?php
// tests/test_payment_module.php — Automated CLI Test for Module 3 (FR-05, FR-06, NFR-04)
// Run: php tests/test_payment_module.php

$ref = 'TEST-MOMO-' . time();
$url = "http://localhost/almighty_driving_school/api/verify_paystack.php?reference=" . urlencode($ref) . "&learner_id=1&amount=150";

echo "Running Automated Test: FR-05/FR-06 Paystack MoMo & Duplicate Reference Guard...\n";

// 1. First payment verification
$res1 = json_decode(file_get_contents($url), true);
assert(($res1['amount_paid'] ?? 0) == 150, "Expected amount_paid = 150");
echo "[PASS] Paystack MoMo verified and recorded (Ref: $ref, GHS 150).\n";

// 2. Duplicate reference replay (expects idempotent guard)
$res2 = json_decode(file_get_contents($url), true);
assert(($res2['message'] ?? '') === 'Payment already recorded', "Expected duplicate reference guard");
echo "[PASS] Duplicate Paystack reference blocked (NFR-04).\n";
echo "All Module 3 assertions passed!\n";
