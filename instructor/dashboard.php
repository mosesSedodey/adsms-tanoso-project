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

$stmtLessons = $pdo->prepare("
    SELECT ls.lesson_id, ls.lesson_date, ls.start_time, ls.end_time, ls.status,
           u.full_name AS learner_name, u.phone AS learner_phone, v.model AS vehicle_model, v.plate_number
    FROM lessons ls
    JOIN learners l ON ls.learner_id = l.learner_id
    JOIN users u ON l.user_id = u.user_id
    JOIN vehicles v ON ls.vehicle_id = v.vehicle_id
    WHERE ls.instructor_id = ?
    ORDER BY ls.lesson_date ASC, ls.start_time ASC
");
$stmtLessons->execute([$instructor['instructor_id']]);
$assignedLessons = $stmtLessons->fetchAll();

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
                <h3>Upcoming Sprint Module</h3>
                <span class="badge badge-maroon">Rotation 3</span>
            </div>
            <ul style="padding-left:1.2rem; font-size:0.9rem;">
                <li><strong>Module 4 (Weeks 7–8):</strong> Mobile Driving Skill Checklist &amp; Lesson Feedback</li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Assigned Driving Lessons (Module 2 — UR-08)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Date</th><th>Time</th><th>Learner</th><th>Phone</th><th>Vehicle</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($assignedLessons)): ?>
                        <tr><td colspan="6" style="color:var(--text-muted);">No lessons assigned yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assignedLessons as $ls): ?>
                            <tr>
                                <td><?= e($ls['lesson_date']) ?></td>
                                <td><?= e(substr($ls['start_time'], 0, 5)) ?> – <?= e(substr($ls['end_time'], 0, 5)) ?></td>
                                <td><?= e($ls['learner_name']) ?></td>
                                <td><?= e($ls['learner_phone']) ?></td>
                                <td><?= e($ls['vehicle_model']) ?> (<?= e($ls['plate_number']) ?>)</td>
                                <td><span class="badge badge-green"><?= e($ls['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
