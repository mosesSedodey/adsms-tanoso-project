<?php
// receipt.php — Module 3: Printable Digital Payment Receipt (FR-06)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
requireRole(['learner', 'manager']);

$payment_id = (int)($_GET['payment_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name, u.email, u.phone, l.user_id, l.total_fee_due, l.total_paid, l.transmission_pref
    FROM payments p
    JOIN learners l ON p.learner_id = l.learner_id
    JOIN users u ON l.user_id = u.user_id
    WHERE p.payment_id = ?
");
$stmt->execute([$payment_id]);
$r = $stmt->fetch();

if (!$r || ($_SESSION['role'] === 'learner' && (int)$r['user_id'] !== (int)$_SESSION['user_id'])) {
    http_response_code(404);
    die('Receipt not found or access denied.');
}

$balance = max(0, (float)$r['total_fee_due'] - (float)$r['total_paid']);
$pageTitle = 'Receipt #' . $r['payment_id'] . ' — ADSMS';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width:640px;">
    <div class="card" style="border-top:5px solid var(--aamusted-maroon);">
        <div class="card-header">
            <h3>Official Digital Receipt</h3>
            <span class="badge badge-green"><?= e($r['status']) ?></span>
        </div>
        <p><strong>Receipt No:</strong> ADSMS-REC-<?= str_pad((string)$r['payment_id'], 5, '0', STR_PAD_LEFT) ?></p>
        <p><strong>Date:</strong> <?= e($r['paid_at']) ?></p>
        <p><strong>Learner:</strong> <?= e($r['full_name']) ?> (<?= e($r['phone']) ?>)</p>
        <p><strong>Training Category:</strong> <?= e($r['transmission_pref']) ?></p>
        <p><strong>Payment Method:</strong> <?= e($r['method']) ?></p>
        <?php if ($r['paystack_ref']): ?>
            <p><strong>Paystack Reference:</strong> <code><?= e($r['paystack_ref']) ?></code></p>
        <?php endif; ?>
        <hr style="margin:1rem 0; border:none; border-top:1px solid var(--border);">
        <p style="font-size:1.15rem;"><strong>Amount Paid:</strong> <span style="color:var(--aamusted-green);">GHS <?= number_format((float)$r['amount'], 2) ?></span></p>
        <p><strong>Total Paid to Date:</strong> GHS <?= number_format((float)$r['total_paid'], 2) ?> / GHS <?= number_format((float)$r['total_fee_due'], 2) ?></p>
        <p><strong>Remaining Balance:</strong> GHS <?= number_format($balance, 2) ?></p>
        <div style="margin-top:1.25rem; display:flex; gap:0.75rem;">
            <button onclick="window.print()" class="btn btn-primary">Print / Save PDF</button>
            <a href="<?= $_SESSION['role'] === 'manager' ? '/almighty_driving_school/manager/dashboard.php' : '/almighty_driving_school/learner/dashboard.php' ?>" class="btn btn-green">Back to Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
