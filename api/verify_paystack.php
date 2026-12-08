<?php
// api/verify_paystack.php — Module 3: Paystack MoMo Verification & Auto-Balance Update (FR-05, FR-06, NFR-08, RSK-01)
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

$reference  = trim($_GET['reference'] ?? $_POST['reference'] ?? '');
$learner_id = (int)($_GET['learner_id'] ?? $_POST['learner_id'] ?? 0);
$amount_req = (float)($_GET['amount'] ?? $_POST['amount'] ?? 0);
$secret_key = getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_REPLACE_WITH_YOUR_PAYSTACK_TEST_KEY';

if (!$reference || !$learner_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing Paystack reference or learner_id']);
    exit;
}

$verified = false;
$amount_ghs = 0.0;

// RSK-01 Mitigation: Local Sandbox Mock mode when test key is not yet configured
if ($secret_key === 'sk_test_REPLACE_WITH_YOUR_PAYSTACK_TEST_KEY' && $amount_req > 0) {
    $verified = true;
    $amount_ghs = $amount_req;
} else {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://api.paystack.co/transaction/verify/" . rawurlencode($reference));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $secret_key,
        "Cache-Control: no-cache"
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    if (!empty($result['status']) && ($result['data']['status'] ?? '') === 'success') {
        $verified = true;
        $amount_ghs = ((float)$result['data']['amount']) / 100; // Convert pesewas to GHS
    }
}

if ($verified && $amount_ghs > 0) {
    try {
        $pdo->beginTransaction();

        // Prevent duplicate processing of the same Paystack reference (NFR-04)
        $check = $pdo->prepare("SELECT payment_id FROM payments WHERE paystack_ref = ?");
        $check->execute([$reference]);
        if ($check->fetch()) {
            $pdo->rollBack();
            echo json_encode(['message' => 'Payment already recorded']);
            exit;
        }

        // Insert payment record
        $ins = $pdo->prepare("
            INSERT INTO payments (learner_id, amount, method, paystack_ref, status)
            VALUES (?, ?, 'Paystack_MoMo', ?, 'Success')
        ");
        $ins->execute([$learner_id, $amount_ghs, $reference]);
        $payment_id = (int)$pdo->lastInsertId();

        // Update learner total_paid balance (FR-06)
        $upd = $pdo->prepare("UPDATE learners SET total_paid = total_paid + ? WHERE learner_id = ?");
        $upd->execute([$amount_ghs, $learner_id]);

        $pdo->commit();
        echo json_encode([
            'message' => 'MoMo payment verified and balance updated',
            'payment_id' => $payment_id,
            'amount_paid' => $amount_ghs,
            'receipt_ref' => $reference
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Failed to record verified payment']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Paystack transaction verification failed']);
}
