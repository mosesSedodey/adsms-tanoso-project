<?php
// learner/dashboard.php — Module 1: Learner Portal (FR-01, FR-02)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('learner');

$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, u.phone, l.learner_id, l.transmission_pref, l.total_fee_due, l.total_paid, l.exam_ready
    FROM users u
    JOIN learners l ON u.user_id = l.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$learner = $stmt->fetch();

$balance = max(0, (float)$learner['total_fee_due'] - (float)$learner['total_paid']);

$pageTitle = 'Learner Dashboard — ADSMS';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="card-header" style="border:none; margin-bottom:0.5rem;">
        <h2>Welcome, <?= e($learner['full_name']) ?></h2>
        <span class="badge badge-gold">Transmission: <?= e($learner['transmission_pref']) ?></span>
    </div>

    <div class="grid-3">
        <div class="stat-card">
            <div class="stat-label">Total Tuition</div>
            <div class="stat-value">GHS <?= number_format((float)$learner['total_fee_due'], 2) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-label">Total Paid</div>
            <div class="stat-value">GHS <?= number_format((float)$learner['total_paid'], 2) ?></div>
        </div>
        <div class="stat-card gold">
            <div class="stat-label">Outstanding Balance</div>
            <div class="stat-value">GHS <?= number_format($balance, 2) ?></div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h3>My Learner Profile (Module 1)</h3>
                <span class="badge badge-green">Active</span>
            </div>
            <p><strong>Email:</strong> <?= e($learner['email']) ?></p>
            <p><strong>Phone:</strong> <?= e($learner['phone']) ?></p>
            <p><strong>Training Category:</strong> <?= e($learner['transmission_pref']) ?> (DR-01)</p>
            <p><strong>Exam Readiness:</strong>
                <?= $learner['exam_ready'] ? '<span class="badge badge-green">Ready for DVLA</span>' : '<span class="badge badge-gold">In Training</span>' ?>
            </p>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Upcoming Sprint Modules</h3>
                <span class="badge badge-maroon">Rotations 2 & 3</span>
            </div>
            <p style="font-size:0.9rem; color:var(--text-muted); margin-bottom:0.5rem;">
                Per the 8-week sprint plan, the following learner features will be added in upcoming rotations:
            </p>
            <ul style="padding-left:1.2rem; font-size:0.9rem;">
                <li><strong>Module 2 (Weeks 4–6):</strong> Online Smart Lesson Booking (<code>book_lesson.php</code>)</li>
                <li><strong>Module 3 (Weeks 4–6):</strong> Paystack MoMo Fee Payments &amp; Digital Receipts</li>
                <li><strong>Module 4 (Weeks 7–8):</strong> Practical Skill Progress &amp; Exam Checklist</li>
            </ul>
        </div>
    </div>
</div>
</body>
</html>
