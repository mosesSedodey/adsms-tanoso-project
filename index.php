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
        <div class="auth-hero">
            <h2>Sign in</h2>
        </div>
        <div class="auth-body">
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
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required placeholder="name@example.com" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" required placeholder="Enter your password">
                        <button type="button" class="toggle-pw" aria-label="Show or hide password" onclick="const p=document.getElementById('password'); p.type=p.type==='password'?'text':'password';">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
            </form>

            <p style="text-align:center; margin-top:1.1rem; font-size:0.88rem; color:var(--text-muted);">
                Don't have an account? <a href="register.php" style="color:var(--aamusted-maroon); font-weight:600; text-decoration:none;">Sign Up</a>
            </p>

            <details style="margin-top:1.25rem; border-top:1px solid var(--border); padding-top:0.85rem; font-size:0.8rem; color:var(--text-muted);">
                <summary style="cursor:pointer; font-weight:600; color:var(--aamusted-maroon);">Demo Accounts (Password: Password123!)</summary>
                <div style="margin-top:0.5rem; line-height:1.65; overflow-wrap:anywhere;">
                    <div><strong>Manager:</strong> <code>manager@adsms.edu.gh</code></div>
                    <div><strong>Instructor:</strong> <code>kwame.mensah@adsms.edu.gh</code></div>
                    <div><strong>Learner:</strong> <code>kofi.adjei@gmail.com</code></div>
                </div>
            </details>
        </div>
    </div>
</div>
</body>
</html>
