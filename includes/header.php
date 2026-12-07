<?php
// includes/header.php — Shared AAMUSTED-Themed Navigation
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'ADSMS — Almighty Driving School') ?></title>
    <link rel="stylesheet" href="/almighty_driving_school/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <a class="brand" href="/almighty_driving_school/index.php">
        <img src="/almighty_driving_school/assets/img/aamusted-logo.png" alt="AAMUSTED Logo">
        <div>
            <span class="brand-title">Almighty Driving School (ADSMS)</span>
            <span class="brand-sub">AAMUSTED Community Portal — Tanoso, Kumasi</span>
        </div>
    </a>
    <div class="nav-actions">
        <?php if (isLoggedIn()): ?>
            <span><?= e($_SESSION['full_name']) ?></span>
            <span class="role-badge"><?= e($_SESSION['role']) ?></span>
            <a class="btn btn-outline" href="/almighty_driving_school/logout.php">Logout</a>
        <?php else: ?>
            <a class="btn btn-outline" href="/almighty_driving_school/index.php">Login</a>
            <a class="btn btn-outline" href="/almighty_driving_school/register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
