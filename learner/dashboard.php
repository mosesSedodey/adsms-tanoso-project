<?php
// learner/dashboard.php — Module 1: Learner Portal (FR-01, FR-02)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paystack.php';
requireRole('learner');
$psConfig = getPaystackConfig();
$usePaystackInline = ($psConfig['mode'] === 'paystack_test' && str_starts_with($psConfig['public_key'], 'pk_'));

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
<div class="dash-layout">
    <div class="mobile-bar">
        <strong id="mobileSectionLabel" style="color:var(--aamusted-maroon);">Overview &amp; Profile</strong>
        <button type="button" class="menu-toggle" onclick="toggleSidebar()">☰ Menu</button>
    </div>
    <aside class="sidebar" id="dashSidebar">
        <div class="sidebar-label">Learner Portal</div>
        <button type="button" class="nav-item active" onclick="showTab('sec-overview', this)">Overview &amp; Profile</button>
        <button type="button" class="nav-item" onclick="showTab('sec-lessons', this)">Book &amp; View Lessons</button>
        <button type="button" class="nav-item" onclick="showTab('sec-payments', this)">Payments &amp; Receipts</button>
        <button type="button" class="nav-item" onclick="showTab('sec-skills', this)">Skills &amp; Exams</button>
    </aside>
    <main class="dash-main">
        <section id="sec-overview" class="tab-panel active">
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
        </section>
        <section id="sec-lessons" class="tab-panel">
        <div class="grid-2">
        <!-- Module 2: Smart Lesson Booking -->
        <div class="card">
            <div class="card-header">
                <h3>Book a Driving Lesson</h3>
                <span class="badge badge-green">Live Availability</span>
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
                    <label for="vehicle_id">Training Vehicle (<?= e($learner['transmission_pref']) ?>)</label>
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
                <h3>My Learner Profile</h3>
                <span class="badge badge-green">Active</span>
            </div>
            <div class="table-wrap">
                <table style="margin-bottom:0.5rem;">
                    <tbody>
                        <tr><td style="color:var(--text-muted); width:42%;">Full Name</td><td><strong><?= e($learner['full_name']) ?></strong></td></tr>
                        <tr><td style="color:var(--text-muted);">Email Address</td><td><?= e($learner['email']) ?></td></tr>
                        <tr><td style="color:var(--text-muted);">Phone Number</td><td><?= e($learner['phone']) ?></td></tr>
                        <tr><td style="color:var(--text-muted);">Training Category</td><td><strong><?= e($learner['transmission_pref']) ?></strong></td></tr>
                        <tr><td style="color:var(--text-muted);">Exam Readiness</td><td><?= $learner['exam_ready'] ? '<span class="badge badge-green">Ready for DVLA</span>' : '<span class="badge badge-gold">In Training</span>' ?></td></tr>
                    </tbody>
                </table>
            </div>
            <hr style="margin:1rem 0; border:none; border-top:1px solid var(--border);">
            <h4 style="color:var(--aamusted-maroon); margin-bottom:0.5rem;">Pay Tuition via Mobile Money (Paystack)</h4>
            <div id="momoAlert"></div>
                    <form id="momoForm" autocomplete="off">
                        <input type="hidden" name="learner_id" value="<?= (int)$learner['learner_id'] ?>">
                        <div class="form-group">
                            <label for="momo_network">Mobile Money Network</label>
                            <select id="momo_network" name="network" required>
                                <option value="" selected disabled>-- Select Network --</option>
                                <option value="MTN">MTN Mobile Money</option>
                                <option value="Telecel">Telecel Cash</option>
                                <option value="AirtelTigo">AT Money</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="momo_phone">MoMo Phone Number (10 digits)</label>
                            <input type="text" id="momo_phone" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="0241234567">
                        </div>
                        <div class="form-group">
                            <label for="momo_amount">Amount (GHS)</label>
                            <input type="number" id="momo_amount" name="amount" min="10" step="10" placeholder="Enter amount" required>
                        </div>
                        <button type="submit" class="btn btn-green" style="width:100%;">Pay via Paystack MoMo</button>
                    </form>
        </div>
    </div>

    <!-- Payment History & Digital Receipts (FR-06) -->
    </section>
    <section id="sec-payments" class="tab-panel">
    <div class="card">
        <div class="card-header">
            <h3>Payment History &amp; Receipts</h3>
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
            <h3>My Lesson Schedule</h3>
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
    </section>
    <section id="sec-skills" class="tab-panel">
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h3>Practical Driving Skills</h3>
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
                <h3>Mock &amp; DVLA Exam Status</h3>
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
<?php if ($usePaystackInline): ?>
<script src="https://js.paystack.co/v1/inline.js"></script>
<?php endif; ?>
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
    const amountGhs = parseFloat(fd.get('amount') || '0');
    const learnerId = fd.get('learner_id');
    const momoPhone = (fd.get('phone') || '').trim();
    const momoNet   = fd.get('network') || '';
    const ref = 'ADSMS-MOMO-' + Date.now();

    async function verifyAndSave(reference) {
        const url = '/almighty_driving_school/api/verify_paystack.php?reference=' + encodeURIComponent(reference)
            + '&learner_id=' + encodeURIComponent(learnerId)
            + '&amount=' + encodeURIComponent(amountGhs);
        const res = await fetch(url);
        const data = await res.json();
        if (res.ok) {
            alertBox.innerHTML = '<div class="alert alert-success">' + data.message + ' (Ref: ' + data.receipt_ref + ')</div>';
            setTimeout(() => location.reload(), 900);
        } else {
            alertBox.innerHTML = '<div class="alert alert-error">' + (data.error || 'Payment failed') + '</div>';
        }
    }

    <?php if ($usePaystackInline): ?>
    if (typeof PaystackPop !== 'undefined') {
        const handler = PaystackPop.setup({
            key: <?= json_encode($psConfig['public_key']) ?>,
            email: <?= json_encode($learner['email']) ?>,
            amount: Math.round(amountGhs * 100),
            currency: 'GHS',
            ref: ref,
            channels: ['mobile_money', 'card'],
            callback: function(response) {
                verifyAndSave(response.reference);
            },
            onClose: function() {
                alertBox.innerHTML = '<div class="alert alert-info">Payment window closed.</div>';
            }
        });
        handler.openIframe();
        return;
    }
    <?php endif; ?>

    document.getElementById('chkAmount').textContent = 'GHS ' + amountGhs.toFixed(2);
    document.getElementById('chkNetwork').textContent = momoNet + ' Mobile Money';
    document.getElementById('chkPhone').textContent = momoPhone;
    document.getElementById('chkRef').textContent = ref;
    document.getElementById('momoCheckoutModal').style.display = 'flex';

    document.getElementById('chkConfirmBtn').onclick = async function() {
        document.getElementById('momoCheckoutModal').style.display = 'none';
        await verifyAndSave(ref);
    };
    document.getElementById('chkCancelBtn').onclick = function() {
        document.getElementById('momoCheckoutModal').style.display = 'none';
        alertBox.innerHTML = '<div class="alert alert-info">MoMo payment cancelled.</div>';
    };
});
</script>
<div id="momoCheckoutModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:999; align-items:center; justify-content:center; padding:1rem;">
    <div class="auth-card" style="max-width:380px;">
        <div class="auth-hero" style="padding:1.25rem 1.5rem;">
            <h2 style="font-size:1.2rem; margin:0;">Paystack MoMo Checkout</h2>
            <p style="margin:0.2rem 0 0; font-size:0.82rem;">Almighty Driving School (ADSMS)</p>
        </div>
        <div class="auth-body" style="padding:1.25rem 1.5rem;">
            <div style="background:var(--aamusted-green-soft); border:1px solid #86EFAC; border-radius:8px; padding:0.75rem 1rem; display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                <span style="font-size:0.85rem; font-weight:600; color:var(--aamusted-green);">Amount</span>
                <strong id="chkAmount" style="font-size:1.25rem; color:var(--aamusted-green);">GHS 0.00</strong>
            </div>
            <p style="font-size:0.88rem; margin-bottom:0.4rem;"><strong>Network:</strong> <span id="chkNetwork"></span></p>
            <p style="font-size:0.88rem; margin-bottom:0.4rem;"><strong>MoMo Number:</strong> <span id="chkPhone"></span></p>
            <p style="font-size:0.8rem; color:var(--text-muted); margin-bottom:1.1rem;"><strong>Ref:</strong> <code id="chkRef"></code></p>
            <div style="display:flex; gap:0.65rem;">
                <button type="button" id="chkConfirmBtn" class="btn btn-green" style="flex:1;">Confirm &amp; Pay</button>
                <button type="button" id="chkCancelBtn" class="btn btn-primary" style="background:#64748B; flex:1;">Cancel</button>
            </div>
        </div>
    </div>
</div>
</body>
</html>
