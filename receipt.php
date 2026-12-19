<?php
// receipt.php — Printable Digital Payment Receipt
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
$methodLabel = $r['method'] === 'Paystack_MoMo' ? 'Paystack Mobile Money' : 'Office Cash';
$formattedDate = date('d M Y, h:i A', strtotime($r['paid_at']));
$pageTitle = 'Receipt #' . $r['payment_id'] . ' — ADSMS';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container" style="max-width:600px;">
    <div class="card" style="padding:0; overflow:hidden; border-radius:16px;">
        <div class="auth-hero" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
            <div>
                <h2 style="margin-bottom:0.15rem;">Official Payment Receipt</h2>
                <p style="margin:0;">Almighty Driving School — Tanoso, Kumasi</p>
            </div>
            <span class="badge badge-green" style="font-size:0.85rem; padding:0.35rem 0.85rem;"><?= e(strtoupper($r['status'])) ?></span>
        </div>

        <div style="padding:1.5rem 1.75rem;">
            <div style="background:var(--aamusted-green-soft); border:1px solid #86EFAC; border-radius:10px; padding:1rem 1.25rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:1.25rem;">
                <span style="font-weight:600; color:var(--aamusted-green);">Amount Paid</span>
                <span style="font-size:1.6rem; font-weight:700; color:var(--aamusted-green);">GHS <?= number_format((float)$r['amount'], 2) ?></span>
            </div>

            <div class="table-wrap">
                <table style="margin-bottom:1rem;">
                    <tbody>
                        <tr><td style="color:var(--text-muted); width:42%;">Receipt Number</td><td><strong>ADSMS-REC-<?= str_pad((string)$r['payment_id'], 5, '0', STR_PAD_LEFT) ?></strong></td></tr>
                        <tr><td style="color:var(--text-muted);">Date &amp; Time</td><td><?= e($formattedDate) ?></td></tr>
                        <tr><td style="color:var(--text-muted);">Learner Name</td><td><strong><?= e($r['full_name']) ?></strong></td></tr>
                        <tr><td style="color:var(--text-muted);">Phone Number</td><td><?= e($r['phone']) ?></td></tr>
                        <tr><td style="color:var(--text-muted);">Training Category</td><td><?= e($r['transmission_pref']) ?></td></tr>
                        <tr><td style="color:var(--text-muted);">Payment Method</td><td><?= e($methodLabel) ?></td></tr>
                        <?php if ($r['paystack_ref']): ?>
                            <tr><td style="color:var(--text-muted);">Transaction Ref</td><td><code><?= e($r['paystack_ref']) ?></code></td></tr>
                        <?php endif; ?>
                        <tr><td style="color:var(--text-muted);">Total Paid to Date</td><td><strong>GHS <?= number_format((float)$r['total_paid'], 2) ?></strong> of GHS <?= number_format((float)$r['total_fee_due'], 2) ?></td></tr>
                        <tr><td style="color:var(--text-muted);">Remaining Balance</td><td><strong style="color:var(--aamusted-maroon);">GHS <?= number_format($balance, 2) ?></strong></td></tr>
                    </tbody>
                </table>
            </div>

            <p style="font-size:0.8rem; color:var(--text-muted); text-align:center; margin-bottom:1.25rem;">
                Thank you for choosing Almighty Driving School, Tanoso.
            </p>

            <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                <button onclick="window.print()" class="btn btn-primary" style="flex:1;">Print / Save PDF</button>
                <a href="<?= $_SESSION['role'] === 'manager' ? '/almighty_driving_school/manager/dashboard.php' : '/almighty_driving_school/learner/dashboard.php' ?>" class="btn btn-green" style="flex:1;">Back to Dashboard</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
