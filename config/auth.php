<?php
// config/auth.php — Session & Role-Based Access Control (FR-01, NFR-01)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enforce 30-minute inactivity timeout (NFR-01)
const SESSION_TIMEOUT_SECONDS = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS)) {
    session_unset();
    session_destroy();
    header('Location: /almighty_driving_school/index.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function redirectByRole(string $role): void {
    switch ($role) {
        case 'manager':
            header('Location: /almighty_driving_school/manager/dashboard.php');
            break;
        case 'instructor':
            header('Location: /almighty_driving_school/instructor/dashboard.php');
            break;
        default:
            header('Location: /almighty_driving_school/learner/dashboard.php');
            break;
    }
    exit;
}

function requireRole(string|array $allowedRoles): void {
    if (!isLoggedIn()) {
        header('Location: /almighty_driving_school/index.php');
        exit;
    }
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><head><title>403 Forbidden</title><link rel="stylesheet" href="/almighty_driving_school/assets/css/style.css"></head><body><div class="auth-wrapper"><div class="card" style="max-width:460px;text-align:center;"><h2 style="color:var(--aamusted-maroon);">403 — Access Denied</h2><p>Your role (' . htmlspecialchars($_SESSION['role']) . ') does not have permission to view this page.</p><a class="btn btn-primary" href="/almighty_driving_school/index.php">Return to Portal</a></div></div></body></html>';
        exit;
    }
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
