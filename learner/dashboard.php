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

// Fetch matching vehicles (DR-01) and active instructors (FR-03)
$stmtVeh = $pdo->prepare("SELECT vehicle_id, plate_number, model, transmission FROM vehicles WHERE status = 'Available' AND transmission = ? ORDER BY vehicle_id");
$stmtVeh->execute([$learner['transmission_pref']]);
$vehicles = $stmtVeh->fetchAll();

$instructors = $pdo->query("
    SELECT i.instructor_id, u.full_name, i.specialty
    FROM instructors i JOIN users u ON i.user_id = u.user_id
    WHERE i.active_status = TRUE
    ORDER BY u.full_name
")->fetchAll();

$stmtLessons = $pdo->prepare("
    SELECT ls.lesson_id, ls.lesson_date, ls.start_time, ls.end_time, ls.status,
           u.full_name AS instructor_name, v.model AS vehicle_model, v.plate_number
    FROM lessons ls
    JOIN instructors i ON ls.instructor_id = i.instructor_id
    JOIN users u ON i.user_id = u.user_id
    JOIN vehicles v ON ls.vehicle_id = v.vehicle_id
    WHERE ls.learner_id = ?
    ORDER BY ls.lesson_date DESC, ls.start_time DESC
");
$stmtLessons->execute([$learner['learner_id']]);
$lessons = $stmtLessons->fetchAll();

$stmtPays = $pdo->prepare("SELECT * FROM payments WHERE learner_id = ? ORDER BY paid_at DESC");
$stmtPays->execute([$learner['learner_id']]);
$payments = $stmtPays->fetchAll();

// Module 4: Skill Progress & Exams (UR-04, DR-02)
$coreSkills = ['Vehicle Controls', 'Hill Start', 'Three-Point Turn', 'Parallel Parking', 'Traffic Navigation'];
$stmtSkills = $pdo->prepare("SELECT skill_name, status, updated_at FROM skill_progress WHERE learner_id = ?");
$stmtSkills->execute([$learner['learner_id']]);
$skillRows = [];
foreach ($stmtSkills->fetchAll() as $sr) {
    $skillRows[$sr['skill_name']] = $sr;
}
$completedCount = count(array_filter($skillRows, fn($r) => $r['status'] === 'Completed'));
$progressPct = (int)round(($completedCount / count($coreSkills)) * 100);

$stmtExams = $pdo->prepare("SELECT * FROM exams WHERE learner_id = ? ORDER BY exam_date DESC, exam_id DESC");
$stmtExams->execute([$learner['learner_id']]);
$exams = $stmtExams->fetchAll();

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
        <!-- Module 2: Smart Lesson Booking -->
        <div class="card">
            <div class="card-header">
                <h3>Book a Driving Lesson (Module 2)</h3>
                <span class="badge badge-green">FR-03 / FR-04</span>
            </div>
            <div id="bookingAlert"></div>
            <form id="bookLessonForm">
                <input type="hidden" name="learner_id" value="<?= (int)$learner['learner_id'] ?>">
                <div class="form-group">
                    <label for="lesson_date">Lesson Date</label>
                    <input type="date" id="lesson_date" name="lesson_date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                </div>
                <div class="form-group">
                    <label for="start_time">Time Slot (1 Hour)</label>
                    <select id="start_time" name="start_time" required>
                        <option value="07:30:00">07:30 AM – 08:30 AM</option>
                        <option value="09:00:00">09:00 AM – 10:00 AM</option>
                        <option value="10:30:00">10:30 AM – 11:30 AM</option>
                        <option value="13:00:00">01:00 PM – 02:00 PM</option>
                        <option value="14:30:00">02:30 PM – 03:30 PM</option>
                        <option value="16:00:00">04:00 PM – 05:00 PM</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="instructor_id">Instructor</label>
                    <select id="instructor_id" name="instructor_id" required>
                        <?php foreach ($instructors as $inst): ?>
                            <option value="<?= (int)$inst['instructor_id'] ?>"><?= e($inst['full_name']) ?> (<?= e($inst['specialty']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="vehicle_id">Training Vehicle (<?= e($learner['transmission_pref']) ?> Only — DR-01)</label>
                    <select id="vehicle_id" name="vehicle_id" required>
                        <?php foreach ($vehicles as $veh): ?>
                            <option value="<?= (int)$veh['vehicle_id'] ?>"><?= e($veh['model']) ?> [<?= e($veh['plate_number']) ?>]</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Book Lesson Slot</button>
            </form>
        </div>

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
            <hr style="margin:1rem 0; border:none; border-top:1px solid var(--border);">
            <h4 style="color:var(--aamusted-maroon); margin-bottom:0.5rem;">Pay Tuition via Paystack MoMo (Module 3)</h4>
            <div id="momoAlert"></div>
            <form id="momoForm">
                <input type="hidden" name="learner_id" value="<?= (int)$learner['learner_id'] ?>">
                <div class="form-group">
                    <label for="momo_amount">Amount (GHS)</label>
                    <input type="number" id="momo_amount" name="amount" min="10" step="10" value="<?= $balance > 0 ? min(200, $balance) : 100 ?>" required>
                </div>
                <button type="submit" class="btn btn-green" style="width:100%;">Pay via Paystack MoMo (Sandbox)</button>
            </form>
        </div>
    </div>

    <!-- Payment History & Digital Receipts (FR-06) -->
    <div class="card">
        <div class="card-header">
            <h3>My Payment History &amp; Receipts (Module 3)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount (GHS)</th><th>Status</th><th>Receipt</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="6" style="color:var(--text-muted);">No payments recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= e($p['paid_at']) ?></td>
                                <td><?= e($p['method']) ?></td>
                                <td><code><?= e($p['paystack_ref'] ?: 'CASH-OFFICE') ?></code></td>
                                <td><strong><?= number_format((float)$p['amount'], 2) ?></strong></td>
                                <td><span class="badge badge-green"><?= e($p['status']) ?></span></td>
                                <td><a class="btn btn-primary" style="padding:0.25rem 0.6rem;font-size:0.8rem;" href="/almighty_driving_school/receipt.php?payment_id=<?= (int)$p['payment_id'] ?>">View Receipt</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Upcoming & Past Lessons -->
    <div class="card">
        <div class="card-header">
            <h3>My Lesson Schedule (UR-02)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Date</th><th>Time</th><th>Instructor</th><th>Vehicle</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($lessons)): ?>
                        <tr><td colspan="5" style="color:var(--text-muted);">No lessons booked yet. Use the form above to book your first slot!</td></tr>
                    <?php else: ?>
                        <?php foreach ($lessons as $ls): ?>
                            <tr>
                                <td><?= e($ls['lesson_date']) ?></td>
                                <td><?= e(substr($ls['start_time'], 0, 5)) ?> – <?= e(substr($ls['end_time'], 0, 5)) ?></td>
                                <td><?= e($ls['instructor_name']) ?></td>
                                <td><?= e($ls['vehicle_model']) ?> (<?= e($ls['plate_number']) ?>)</td>
                                <td><span class="badge badge-green"><?= e($ls['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Module 4: Practical Skill Progress & Exam Statuses (UR-04, DR-02) -->
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h3>Practical Skill Checklist (Module 4)</h3>
                <span class="badge badge-gold"><?= $completedCount ?>/<?= count($coreSkills) ?> Completed</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" style="width:<?= $progressPct ?>%;"></div>
            </div>
            <div class="table-wrap" style="margin-top:0.75rem;">
                <table>
                    <thead><tr><th>Competency</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($coreSkills as $cs):
                            $st = $skillRows[$cs]['status'] ?? 'Not_Started';
                            $badge = $st === 'Completed' ? 'badge-green' : ($st === 'In_Progress' ? 'badge-gold' : 'badge-maroon');
                        ?>
                            <tr>
                                <td><?= e($cs) ?></td>
                                <td><span class="badge <?= $badge ?>"><?= e(str_replace('_', ' ', $st)) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Mock &amp; DVLA Exam Status (FR-08)</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Exam</th><th>Date</th><th>Score</th><th>Outcome</th></tr></thead>
                    <tbody>
                        <?php if (empty($exams)): ?>
                            <tr><td colspan="4" style="color:var(--text-muted);">No mock or DVLA exams recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($exams as $ex): ?>
                                <tr>
                                    <td><?= e(str_replace('_', ' ', $ex['exam_type'])) ?></td>
                                    <td><?= e($ex['exam_date']) ?></td>
                                    <td><?= $ex['score'] !== null ? e((string)$ex['score']) . '%' : '—' ?></td>
                                    <td><span class="badge <?= $ex['outcome'] === 'Pass' ? 'badge-green' : 'badge-gold' ?>"><?= e($ex['outcome']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('bookLessonForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const alertBox = document.getElementById('bookingAlert');
    const fd = new FormData(this);
    const payload = Object.fromEntries(fd.entries());
    const res = await fetch('/almighty_driving_school/api/book_lesson.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (res.ok) {
        alertBox.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
        setTimeout(() => location.reload(), 900);
    } else {
        alertBox.innerHTML = '<div class="alert alert-error">' + (data.error || 'Booking failed') + '</div>';
    }
});

document.getElementById('momoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const alertBox = document.getElementById('momoAlert');
    const fd = new FormData(this);
    const ref = 'ADSMS-MOMO-' + Date.now();
    const url = '/almighty_driving_school/api/verify_paystack.php?reference=' + encodeURIComponent(ref)
        + '&learner_id=' + encodeURIComponent(fd.get('learner_id'))
        + '&amount=' + encodeURIComponent(fd.get('amount'));
    const res = await fetch(url);
    const data = await res.json();
    if (res.ok) {
        alertBox.innerHTML = '<div class="alert alert-success">' + data.message + ' (Ref: ' + data.receipt_ref + ')</div>';
        setTimeout(() => location.reload(), 900);
    } else {
        alertBox.innerHTML = '<div class="alert alert-error">' + (data.error || 'Payment failed') + '</div>';
    }
});
</script>
</body>
</html>
