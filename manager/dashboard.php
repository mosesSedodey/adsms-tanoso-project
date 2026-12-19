<?php
// manager/dashboard.php — Module 1: Manager/Admin Portal (FR-01, FR-02, FR-09)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/paystack.php';
requireRole('manager');

$msg = '';
$err = '';

// Handle Manager saving Paystack API keys
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_paystack') {
    $pk = trim($_POST['public_key'] ?? '');
    $sk = trim($_POST['secret_key'] ?? '');
    $cur = getPaystackConfig();
    if ($sk === '' && $cur['secret_key'] !== '') {
        $sk = $cur['secret_key']; // Keep existing secret key if left blank
    }
    $mode = (str_starts_with($pk, 'pk_') && str_starts_with($sk, 'sk_')) ? 'paystack_test' : 'sandbox_mock';
    if (savePaystackConfig($pk, $sk, $mode)) {
        $msg = 'Paystack payment settings saved successfully.';
    } else {
        $err = 'Could not save Paystack settings.';
    }
}
$psConfig = getPaystackConfig();

// Handle Manager registering a new Learner (FR-02)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_learner') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $trans     = ($_POST['transmission_pref'] ?? 'Manual') === 'Automatic' ? 'Automatic' : 'Manual';
    $password  = $_POST['password'] ?? '';

    if (!$full_name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{10}$/', $phone) || strlen($password) < 6) {
        $err = 'Please enter a valid name, email address, 10-digit phone number, and password (min 6 chars).';
    } else {
        try {
            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmtU = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'learner')");
            $stmtU->execute([$full_name, $email, $phone, $hash]);
            $uid = (int)$pdo->lastInsertId();

            $fee = ($trans === 'Automatic') ? 1700.00 : 1500.00;
            $stmtL = $pdo->prepare("INSERT INTO learners (user_id, transmission_pref, total_fee_due) VALUES (?, ?, ?)");
            $stmtL->execute([$uid, $trans, $fee]);
            $pdo->commit();
            $msg = "Learner '$full_name' registered successfully.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = ($e->getCode() == 23000) ? 'Email already exists.' : 'Could not register learner.';
        }
    }
}

// Handle Manager recording an Office Cash Payment (Module 3 — FR-05, FR-06)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_cash_payment') {
    $lid = (int)($_POST['learner_id'] ?? 0);
    $amt = (float)($_POST['amount'] ?? 0);
    if ($lid > 0 && $amt > 0) {
        try {
            $pdo->beginTransaction();
            $insP = $pdo->prepare("INSERT INTO payments (learner_id, amount, method, status) VALUES (?, ?, 'Cash', 'Success')");
            $insP->execute([$lid, $amt]);
            $updL = $pdo->prepare("UPDATE learners SET total_paid = total_paid + ? WHERE learner_id = ?");
            $updL->execute([$amt, $lid]);
            $pdo->commit();
            $msg = "Cash payment of GHS " . number_format($amt, 2) . " recorded.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'Could not record cash payment.';
        }
    } else {
        $err = 'Select a learner and enter a valid amount.';
    }
}

// Handle Manager recording Mock/DVLA Exam & DR-03 Readiness Check (Module 4 — FR-08, DR-03)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_exam') {
    $lid       = (int)($_POST['learner_id'] ?? 0);
    $exam_type = $_POST['exam_type'] ?? 'Mock_Theory';
    $score     = $_POST['score'] !== '' ? (int)$_POST['score'] : null;
    $exam_date = $_POST['exam_date'] ?: date('Y-m-d');
    $outcome   = $_POST['outcome'] ?? 'Pending';

    if ($lid > 0) {
        $chkL = $pdo->prepare("SELECT total_fee_due, total_paid, exam_ready FROM learners WHERE learner_id = ?");
        $chkL->execute([$lid]);
        $lrRow = $chkL->fetch();

        $skCnt = $pdo->prepare("SELECT COUNT(DISTINCT skill_name) FROM skill_progress WHERE learner_id = ? AND status = 'Completed'");
        $skCnt->execute([$lid]);
        $doneSkills = (int)$skCnt->fetchColumn();

        if ($exam_type === 'DVLA_Final' && (!$lrRow || $doneSkills < 5 || (float)$lrRow['total_paid'] < (float)$lrRow['total_fee_due'])) {
            $err = "Prerequisite Not Met: Learner must complete all 5 core skills ($doneSkills/5 done) and settle full tuition before scheduling DVLA Final.";
        } else {
            $insE = $pdo->prepare("INSERT INTO exams (learner_id, exam_type, score, exam_date, outcome) VALUES (?, ?, ?, ?, ?)");
            $insE->execute([$lid, $exam_type, $score, $exam_date, $outcome]);
            $msg = "Exam record ($exam_type) saved.";
        }
    }
}

$recentExams = $pdo->query("
    SELECT e.*, u.full_name AS learner_name
    FROM exams e JOIN learners l ON e.learner_id = l.learner_id JOIN users u ON l.user_id = u.user_id
    ORDER BY e.exam_id DESC LIMIT 10
")->fetchAll();

$recentLessons = $pdo->query("
    SELECT ls.lesson_date, ls.start_time, ls.status, ul.full_name AS learner_name, ui.full_name AS instructor_name, v.plate_number
    FROM lessons ls
    JOIN learners l ON ls.learner_id = l.learner_id
    JOIN users ul ON l.user_id = ul.user_id
    JOIN instructors i ON ls.instructor_id = i.instructor_id
    JOIN users ui ON i.user_id = ui.user_id
    JOIN vehicles v ON ls.vehicle_id = v.vehicle_id
    ORDER BY ls.lesson_date DESC, ls.start_time DESC
    LIMIT 10
")->fetchAll();

$recentPayments = $pdo->query("
    SELECT p.payment_id, p.amount, p.method, p.paystack_ref, p.status, p.paid_at, u.full_name AS learner_name
    FROM payments p
    JOIN learners l ON p.learner_id = l.learner_id
    JOIN users u ON l.user_id = u.user_id
    ORDER BY p.paid_at DESC
    LIMIT 10
")->fetchAll();

$learners = $pdo->query("
    SELECT l.learner_id, u.full_name, u.email, u.phone, l.transmission_pref, l.total_fee_due, l.total_paid
    FROM learners l JOIN users u ON l.user_id = u.user_id
    ORDER BY l.learner_id DESC
")->fetchAll();

$instructors = $pdo->query("
    SELECT i.instructor_id, u.full_name, u.phone, i.license_number, i.specialty, i.active_status
    FROM instructors i JOIN users u ON i.user_id = u.user_id
")->fetchAll();

$vehicles = $pdo->query("SELECT * FROM vehicles ORDER BY vehicle_id")->fetchAll();

$totalCollected = array_sum(array_column($learners, 'total_paid'));
$totalDue       = array_sum(array_column($learners, 'total_fee_due'));
$totalPending   = max(0, $totalDue - $totalCollected);

$pageTitle = 'Manager Dashboard — ADSMS';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="dash-layout">
    <div class="mobile-bar">
        <strong id="mobileSectionLabel" style="color:var(--aamusted-maroon);">Overview</strong>
        <button type="button" class="menu-toggle" onclick="toggleSidebar()">☰ Menu</button>
    </div>
    <aside class="sidebar" id="dashSidebar">
        <div class="sidebar-label">Manager Portal</div>
        <button type="button" class="nav-item active" onclick="showTab('sec-overview', this)">Overview</button>
        <button type="button" class="nav-item" onclick="showTab('sec-learners', this)">Learners &amp; Fleet</button>
        <button type="button" class="nav-item" onclick="showTab('sec-payments', this)">Payments &amp; Cash</button>
        <button type="button" class="nav-item" onclick="showTab('sec-lessons', this)">Scheduled Lessons</button>
        <button type="button" class="nav-item" onclick="showTab('sec-exams', this)">Exams</button>
        <button type="button" class="nav-item" onclick="showTab('sec-paystack', this)">Paystack Settings</button>
    </aside>
    <main class="dash-main">
        <section id="sec-overview" class="tab-panel active">
    <div class="card-header" style="border:none; margin-bottom:0.5rem;">
        <h2>Manager &amp; Admin Dashboard</h2>
        <span class="badge badge-gold">Operations Overview</span>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

    <!-- Summary Cards (FR-09) -->
    <div class="grid-3">
        <div class="stat-card green">
            <div class="stat-label">Total Fees Collected</div>
            <div class="stat-value">GHS <?= number_format($totalCollected, 2) ?></div>
        </div>
        <div class="stat-card gold">
            <div class="stat-label">Outstanding Balances</div>
            <div class="stat-value">GHS <?= number_format($totalPending, 2) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Registered Learners</div>
            <div class="stat-value"><?= count($learners) ?> Learners</div>
        </div>
    </div>

    <div class="grid-2">
        </section>
        <section id="sec-learners" class="tab-panel">
        <div class="grid-2">
        <!-- Register Learner Form -->
        <div class="card">
            <div class="card-header">
                <h3>Register New Learner</h3>
            </div>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="action" value="add_learner">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" required pattern="[0-9]{10}" maxlength="10" placeholder="0241234567">
                </div>
                <div class="form-group">
                    <label>Transmission Preference</label>
                    <select name="transmission_pref" required>
                        <option value="" selected disabled>-- Select Transmission --</option>
                        <option value="Manual">Manual (GHS 1,500)</option>
                        <option value="Automatic">Automatic (GHS 1,700)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="mgr_temp_pw">Temporary Password</label>
                    <div class="password-wrap">
                        <input type="password" id="mgr_temp_pw" name="password" required minlength="6" autocomplete="new-password" placeholder="Minimum 6 characters">
                        <button type="button" class="toggle-pw" aria-label="Show or hide password" onclick="const p=document.getElementById('mgr_temp_pw'); p.type=p.type==='password'?'text':'password';">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Register Learner</button>
            </form>
        </div>

        <!-- 5-Vehicle Fleet Table -->
        <div class="card">
            <div class="card-header">
                <h3>Tanoso Training Fleet</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Plate</th><th>Model</th><th>Type</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicles as $v): ?>
                            <tr>
                                <td><strong><?= e($v['plate_number']) ?></strong></td>
                                <td><?= e($v['model']) ?></td>
                                <td><?= e($v['transmission']) ?></td>
                                <td><span class="badge badge-green"><?= e($v['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Learners Directory -->
    <div class="card">
        <div class="card-header">
            <h3>Registered Learners</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Phone</th><th>Category</th><th>Paid / Due (GHS)</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($learners as $l): ?>
                        <tr>
                            <td><?= e($l['full_name']) ?></td>
                            <td><?= e($l['email']) ?></td>
                            <td><?= e($l['phone']) ?></td>
                            <td><?= e($l['transmission_pref']) ?></td>
                            <td><?= number_format((float)$l['total_paid'], 2) ?> / <?= number_format((float)$l['total_fee_due'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid-2">
        <!-- Module 3: Record Office Cash Payment -->
        </section>
        <section id="sec-payments" class="tab-panel">
        <div class="card">
            <div class="card-header">
                <h3>Record Office Cash Payment</h3>
            </div>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="action" value="add_cash_payment">
                <div class="form-group">
                    <label>Select Learner</label>
                    <select name="learner_id" required>
                        <option value="" selected disabled>-- Select Learner --</option>
                        <?php foreach ($learners as $l): ?>
                            <option value="<?= (int)$l['learner_id'] ?>"><?= e($l['full_name']) ?> (Due: GHS <?= number_format(max(0, (float)$l['total_fee_due'] - (float)$l['total_paid']), 2) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount Paid (GHS)</label>
                    <input type="number" name="amount" min="10" step="10" required placeholder="Enter amount">
                </div>
                <button type="submit" class="btn btn-green">Record Cash Payment</button>
            </form>
        </div>

    <!-- Module 3: Recent Payments Ledger -->
    <div class="card">
        <div class="card-header">
            <h3>Recent Payments</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Learner</th><th>Method</th><th>Reference</th><th>Amount (GHS)</th><th>Date</th><th>Receipt</th></tr></thead>
                <tbody>
                    <?php if (empty($recentPayments)): ?>
                        <tr><td colspan="6" style="color:var(--text-muted);">No payments recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentPayments as $rp): ?>
                            <tr>
                                <td><?= e($rp['learner_name']) ?></td>
                                <td><?= e($rp['method']) ?></td>
                                <td><code><?= e($rp['paystack_ref'] ?: 'CASH') ?></code></td>
                                <td><strong><?= number_format((float)$rp['amount'], 2) ?></strong></td>
                                <td><?= e($rp['paid_at']) ?></td>
                                <td><a class="btn btn-primary" style="padding:0.25rem 0.6rem;font-size:0.8rem;" href="/almighty_driving_school/receipt.php?payment_id=<?= (int)$rp['payment_id'] ?>">Receipt</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

        <!-- Module 2: Recent Scheduled Lessons -->
        </section>
        <section id="sec-lessons" class="tab-panel">
        <div class="card">
            <div class="card-header">
                <h3>Recent Scheduled Lessons</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date &amp; Time</th><th>Learner</th><th>Instructor</th><th>Car</th></tr></thead>
                    <tbody>
                        <?php if (empty($recentLessons)): ?>
                            <tr><td colspan="4" style="color:var(--text-muted);">No lessons scheduled yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentLessons as $rl): ?>
                                <tr>
                                    <td><?= e($rl['lesson_date']) ?> <?= e(substr($rl['start_time'], 0, 5)) ?></td>
                                    <td><?= e($rl['learner_name']) ?></td>
                                    <td><?= e($rl['instructor_name']) ?></td>
                                    <td><?= e($rl['plate_number']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- Module 4: Mock & DVLA Exam Tracking (FR-08, DR-03) -->
    </section>
    <section id="sec-exams" class="tab-panel">
        <div class="card">
            <div class="card-header">
                <h3>Record Mock / DVLA Exam</h3>
                <span class="badge badge-maroon">Eligibility Check</span>
            </div>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="action" value="add_exam">
                <div class="form-group">
                    <label>Learner</label>
                    <select name="learner_id" required>
                        <option value="" selected disabled>-- Select Learner --</option>
                        <?php foreach ($learners as $l): ?>
                            <option value="<?= (int)$l['learner_id'] ?>"><?= e($l['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Exam Type</label>
                    <select name="exam_type" required>
                        <option value="" selected disabled>-- Select Exam Type --</option>
                        <option value="Mock_Theory">Mock Theory</option>
                        <option value="Mock_Practical">Mock Practical</option>
                        <option value="DVLA_Final">DVLA Final (Requires 5/5 Skills &amp; Full Fees)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Score (%) — optional</label>
                    <input type="number" name="score" min="0" max="100" placeholder="e.g. 85">
                </div>
                <div class="form-group">
                    <label>Exam Date</label>
                    <input type="date" name="exam_date" required>
                </div>
                <div class="form-group">
                    <label>Outcome</label>
                    <select name="outcome" required>
                        <option value="" selected disabled>-- Select Outcome --</option>
                        <option value="Pending">Pending</option>
                        <option value="Pass">Pass</option>
                        <option value="Fail">Fail</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Save Exam Record</button>
            </form>
        </div>

        <!-- Paystack Gateway Settings -->
        </section>
        <section id="sec-paystack" class="tab-panel">
        <div class="card">
            <div class="card-header">
                <h3>Paystack Gateway Settings</h3>
                <span class="badge <?= $psConfig['mode'] === 'paystack_test' ? 'badge-green' : 'badge-gold' ?>">
                    <?= $psConfig['mode'] === 'paystack_test' ? 'Paystack Test API' : 'Local Sandbox' ?>
                </span>
            </div>
            <form method="POST" autocomplete="off">
                <input type="hidden" name="action" value="save_paystack">
                <div class="form-group">
                    <label>Paystack Public Key</label>
                    <input type="text" name="public_key" autocomplete="off" placeholder="pk_test_..." value="<?= e($psConfig['public_key']) ?>">
                </div>
                <div class="form-group">
                    <label>Paystack Secret Key <?= $psConfig['secret_key'] ? '(Saved: ••••' . e(substr($psConfig['secret_key'], -4)) . ')' : '' ?></label>
                    <input type="password" name="secret_key" autocomplete="new-password" placeholder="sk_test_... (leave blank to keep current)">
                </div>
                <button type="submit" class="btn btn-green">Save Paystack Settings</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Recent Exam Records</h3>
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Learner</th><th>Type</th><th>Score</th><th>Date</th><th>Outcome</th></tr></thead>
                    <tbody>
                        <?php if (empty($recentExams)): ?>
                            <tr><td colspan="5" style="color:var(--text-muted);">No exams recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentExams as $ex): ?>
                                <tr>
                                    <td><?= e($ex['learner_name']) ?></td>
                                    <td><?= e(str_replace('_', ' ', $ex['exam_type'])) ?></td>
                                    <td><?= $ex['score'] !== null ? e((string)$ex['score']) . '%' : '—' ?></td>
                                    <td><?= e($ex['exam_date']) ?></td>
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
</body>
</html>
