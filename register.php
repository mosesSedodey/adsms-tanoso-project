<?php
// register.php — Module 1: Learner Registration (FR-02, NFR-01, NFR-04)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    redirectByRole($_SESSION['role']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $trans     = ($_POST['transmission_pref'] ?? 'Manual') === 'Automatic' ? 'Automatic' : 'Manual';
    $password  = $_POST['password'] ?? '';

    if ($full_name === '' || $email === '' || $phone === '' || strlen($password) < 6) {
        $error = 'Please fill all fields and use a password of at least 6 characters.';
    } else {
        try {
            $pdo->beginTransaction();

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmtUser = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'learner')");
            $stmtUser->execute([$full_name, $email, $phone, $hash]);
            $userId = (int)$pdo->lastInsertId();

            $feeDue = ($trans === 'Automatic') ? 1700.00 : 1500.00;
            $stmtLearner = $pdo->prepare("INSERT INTO learners (user_id, transmission_pref, total_fee_due) VALUES (?, ?, ?)");
            $stmtLearner->execute([$userId, $trans, $feeDue]);

            $pdo->commit();
            header('Location: index.php?registered=1');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() == 23000) {
                $error = 'An account with this email already exists.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Learner Registration — ADSMS';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card">
        <h2 style="color:var(--aamusted-maroon); margin-bottom:0.25rem;">Learner Registration</h2>
        <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom:1.25rem;">Enroll at Almighty Driving School (Tanoso)</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number (MoMo / Contact)</label>
                <input type="text" id="phone" name="phone" required placeholder="024XXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="transmission_pref">Training Transmission Preference (DR-01)</label>
                <select id="transmission_pref" name="transmission_pref">
                    <option value="Manual">Manual (GHS 1,500.00)</option>
                    <option value="Automatic">Automatic (GHS 1,700.00)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="password">Password (min 6 chars)</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Create Learner Account</button>
        </form>

        <p style="text-align:center; margin-top:1rem; font-size:0.88rem;">
            Already registered? <a href="index.php" style="color:var(--aamusted-maroon); font-weight:600;">Sign in</a>
        </p>
    </div>
</div>
</body>
</html>
