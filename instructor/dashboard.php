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

// Fetch learners for Module 4 Skill Checklist (FR-07, DR-02)
$learnersList = $pdo->query("
    SELECT l.learner_id, u.full_name, l.transmission_pref
    FROM learners l JOIN users u ON l.user_id = u.user_id
    ORDER BY u.full_name
")->fetchAll();

$coreSkills = ['Vehicle Controls', 'Hill Start', 'Three-Point Turn', 'Parallel Parking', 'Traffic Navigation'];

$selectedLearnerId = (int)($_GET['learner_id'] ?? ($learnersList[0]['learner_id'] ?? 0));
$skillMap = [];
if ($selectedLearnerId) {
    $skStmt = $pdo->prepare("SELECT skill_name, status, updated_at FROM skill_progress WHERE learner_id = ?");
    $skStmt->execute([$selectedLearnerId]);
    foreach ($skStmt->fetchAll() as $row) {
        $skillMap[$row['skill_name']] = $row;
    }
}

$pageTitle = 'Instructor Dashboard — ADSMS';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="dash-layout">
    <div class="mobile-bar">
        <strong id="mobileSectionLabel" style="color:var(--aamusted-maroon);">Profile</strong>
        <button type="button" class="menu-toggle" onclick="toggleSidebar()">☰ Menu</button>
    </div>
    <aside class="sidebar" id="dashSidebar">
        <div class="sidebar-label">Instructor Portal</div>
        <button type="button" class="nav-item active" onclick="showTab('sec-profile', this)">Instructor Profile</button>
        <button type="button" class="nav-item" onclick="showTab('sec-skills', this)">Skill Checklist</button>
        <button type="button" class="nav-item" onclick="showTab('sec-lessons', this)">Assigned Lessons</button>
    </aside>
    <main class="dash-main">
        <section id="sec-profile" class="tab-panel active">
            <div class="card-header" style="border:none; margin-bottom:0.5rem;">
                <h2>Instructor Portal — <?= e($instructor['full_name']) ?></h2>
                <span class="badge badge-green">Specialty: <?= e($instructor['specialty']) ?></span>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Instructor Profile</h3>
                    <span class="badge badge-green"><?= $instructor['active_status'] ? 'Active' : 'Inactive' ?></span>
                </div>
                <p><strong>DVLA License No:</strong> <?= e($instructor['license_number']) ?></p>
                <p><strong>Email:</strong> <?= e($instructor['email']) ?></p>
                <p><strong>Phone:</strong> <?= e($instructor['phone']) ?></p>
                <p><strong>Transmission Specialty:</strong> <?= e($instructor['specialty']) ?></p>
            </div>
        </section>

        <section id="sec-skills" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3>Practical Skill Checklist</h3>
                    <span class="badge badge-gold">DVLA Standard</span>
                </div>
                <form method="GET" style="margin-bottom:0.75rem;">
                    <label for="learner_select">Select Learner</label>
                    <select id="learner_select" name="learner_id" onchange="this.form.submit()">
                        <?php foreach ($learnersList as $lr): ?>
                            <option value="<?= (int)$lr['learner_id'] ?>" <?= $selectedLearnerId === (int)$lr['learner_id'] ? 'selected' : '' ?>>
                                <?= e($lr['full_name']) ?> (<?= e($lr['transmission_pref']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <div id="skillAlert"></div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Driving Competency</th><th>Status</th><th>Update</th></tr></thead>
                        <tbody>
                            <?php foreach ($coreSkills as $skill):
                                $cur = $skillMap[$skill]['status'] ?? 'Not_Started';
                            ?>
                                <tr>
                                    <td><strong><?= e($skill) ?></strong></td>
                                    <td>
                                        <select class="skill-status" data-skill="<?= e($skill) ?>">
                                            <option value="Not_Started" <?= $cur === 'Not_Started' ? 'selected' : '' ?>>Not Started</option>
                                            <option value="In_Progress" <?= $cur === 'In_Progress' ? 'selected' : '' ?>>In Progress</option>
                                            <option value="Completed" <?= $cur === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                        </select>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-primary btn-save-skill" data-skill="<?= e($skill) ?>" style="padding:0.35rem 0.7rem;font-size:0.8rem;">Save</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="sec-lessons" class="tab-panel">
            <div class="card">
                <div class="card-header">
                    <h3>Assigned Driving Lessons</h3>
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
        </section>
    </main>
</div>
<script>
document.querySelectorAll('.btn-save-skill').forEach(btn => {
    btn.addEventListener('click', async function() {
        const skill = this.dataset.skill;
        const select = document.querySelector(`.skill-status[data-skill="${skill}"]`);
        const alertBox = document.getElementById('skillAlert');
        const res = await fetch('/almighty_driving_school/api/update_skill.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                learner_id: <?= (int)$selectedLearnerId ?>,
                instructor_id: <?= (int)$instructor['instructor_id'] ?>,
                skill_name: skill,
                status: select.value
            })
        });
        const data = await res.json();
        if (res.ok) {
            alertBox.innerHTML = '<div class="alert alert-success">' + data.message + ' (' + data.completed_skills + '/5 completed)</div>';
        } else {
            alertBox.innerHTML = '<div class="alert alert-error">' + (data.error || 'Update failed') + '</div>';
        }
    });
});
</script>
</body>
</html>
