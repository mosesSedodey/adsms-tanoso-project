<?php
// instructor/dashboard.php — Module 1: Instructor Portal (FR-01, FR-02)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('instructor');

$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, u.phone, i.instructor_id, i.license_number, i.specialty, i.active_status
    FROM users u
    JOIN instructors i ON u.user_id = i.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$instructor = $stmt->fetch();

$pageTitle = 'Instructor Dashboard — ADSMS';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="card-header" style="border:none; margin-bottom:0.5rem;">
        <h2>Instructor Portal — <?= e($instructor['full_name']) ?></h2>
        <span class="badge badge-green">Specialty: <?= e($instructor['specialty']) ?></span>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <h3>Instructor Credentials (Module 1)</h3>
                <span class="badge badge-green"><?= $instructor['active_status'] ? 'Active' : 'Inactive' ?></span>
            </div>
            <p><strong>DVLA License No:</strong> <?= e($instructor['license_number']) ?></p>
            <p><strong>Email:</strong> <?= e($instructor['email']) ?></p>
            <p><strong>Phone:</strong> <?= e($instructor['phone']) ?></p>
            <p><strong>Transmission Specialty:</strong> <?= e($instructor['specialty']) ?></p>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Upcoming Sprint Modules</h3>
                <span class="badge badge-maroon">Rotations 2 & 3</span>
            </div>
            <ul style="padding-left:1.2rem; font-size:0.9rem;">
                <li><strong>Module 2 (Weeks 4–6):</strong> Assigned Daily &amp; Weekly Lesson Schedule</li>
                <li><strong>Module 4 (Weeks 7–8):</strong> Mobile Driving Skill Checklist &amp; Lesson Feedback</li>
            </ul>
        </div>
    </div>
</div>
</body>
</html>
