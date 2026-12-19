<?php
// includes/header.php — Shared AAMUSTED-Themed Navigation
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'ADSMS — Almighty Driving School') ?></title>
    <link rel="stylesheet" href="/almighty_driving_school/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
<nav class="navbar">
    <a class="brand" href="/almighty_driving_school/index.php">
        <div>
            <span class="brand-title">Almighty Driving School (ADSMS)</span>
            <span class="brand-sub">Tanoso, Kumasi — Driving School Portal</span>
        </div>
    </a>
    <div class="nav-actions">
        <?php if (isLoggedIn()): ?>
            <span><?= e($_SESSION['full_name']) ?></span>
            <span class="role-badge"><?= e($_SESSION['role']) ?></span>
            <a class="btn btn-outline" href="/almighty_driving_school/logout.php">Logout</a>
        <?php endif; ?>
    </div>
</nav>
<script>
function toggleSidebar() {
    const sb = document.getElementById('dashSidebar');
    if (sb) sb.classList.toggle('open');
}
function showTab(id, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(b => b.classList.remove('active'));
    const target = document.getElementById(id);
    if (target) target.classList.add('active');
    if (btn) btn.classList.add('active');
    const lbl = document.getElementById('mobileSectionLabel');
    if (lbl && btn) lbl.textContent = btn.textContent.trim();
    const sb = document.getElementById('dashSidebar');
    if (sb) sb.classList.remove('open');
}
</script>
