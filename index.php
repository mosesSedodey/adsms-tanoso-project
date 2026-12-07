<?php
// index.php — Module 1: Role-Based Login (FR-01, NFR-01)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    redirectByRole($_SESSION['role']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT user_id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            redirectByRole($user['role']);
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login — ADSMS Tanoso';
require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrapper">
    <div class="auth-card">
        <div style="text-align:center; margin-bottom:1.25rem;">
            <img src="/almighty_driving_school/assets/img/aamusted-logo.png" alt="AAMUSTED" style="height:64px; margin-bottom:0.5rem;">
            <h2 style="color:var(--aamusted-maroon);">ADSMS Portal Sign In</h2>
            <p style="font-size:0.85rem; color:var(--text-muted);">Almighty Driving School — Tanoso, Kumasi</p>
        </div>

        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-info">Your session expired due to inactivity. Please log in again.</div>
        <?php endif; ?>
        <?php if (isset($_GET['registered'])): ?>
            <div class="alert alert-success">Registration successful! You can now sign in.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="e.g. kofi.adjei@aamusted.edu.gh" value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
        </form>

        <p style="text-align:center; margin-top:1rem; font-size:0.88rem;">
            New learner? <a href="register.php" style="color:var(--aamusted-maroon); font-weight:600;">Create an account</a>
        </p>

        <div class="alert alert-info" style="margin-top:1.25rem; margin-bottom:0; font-size:0.78rem;">
            <strong>Demo Accounts (Password: <code>Password123!</code>)</strong><br>
            Manager: <code>manager@adsms.edu.gh</code><br>
            Instructor: <code>kwame.mensah@adsms.edu.gh</code><br>
            Learner: <code>kofi.adjei@aamusted.edu.gh</code>
        </div>
    </div>
</div>
</body>
</html>
