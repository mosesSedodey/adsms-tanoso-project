<?php
// manager/dashboard.php — Module 1: Manager/Admin Portal (FR-01, FR-02, FR-09)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('manager');

$msg = '';
$err = '';

// Handle Manager registering a new Learner (FR-02)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_learner') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $trans     = ($_POST['transmission_pref'] ?? 'Manual') === 'Automatic' ? 'Automatic' : 'Manual';
    $password  = $_POST['password'] ?: 'Password123!';

    if ($full_name && $email && $phone) {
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
    } else {
        $err = 'Please fill in all learner details.';
    }
}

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
<div class="container">
    <div class="card-header" style="border:none; margin-bottom:0.5rem;">
        <h2>Manager &amp; Admin Dashboard</h2>
        <span class="badge badge-gold">Module 1: Users &amp; Fleet</span>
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
            <div class="stat-label">Registered Learners / Fleet</div>
            <div class="stat-value"><?= count($learners) ?> Learners · <?= count($vehicles) ?> Cars</div>
        </div>
    </div>

    <div class="grid-2">
        <!-- Register Learner Form -->
        <div class="card">
            <div class="card-header">
                <h3>Register New Learner (FR-02)</h3>
            </div>
            <form method="POST">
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
                    <input type="text" name="phone" required>
                </div>
                <div class="form-group">
                    <label>Transmission Preference</label>
                    <select name="transmission_pref">
                        <option value="Manual">Manual (GHS 1,500)</option>
                        <option value="Automatic">Automatic (GHS 1,700)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Temporary Password (default: Password123!)</label>
                    <input type="text" name="password" value="Password123!">
                </div>
                <button type="submit" class="btn btn-primary">Register Learner</button>
            </form>
        </div>

        <!-- 5-Vehicle Fleet Table -->
        <div class="card">
            <div class="card-header">
                <h3>Tanoso Training Fleet (5 Vehicles)</h3>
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
</div>
</body>
</html>
