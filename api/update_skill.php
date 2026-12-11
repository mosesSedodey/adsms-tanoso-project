<?php
// api/update_skill.php — Module 4: Digital Skill Checklist & DR-03 Exam Readiness (FR-07, DR-02, DR-03)
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    $data = $_POST;
}

$learner_id    = (int)($data['learner_id'] ?? 0);
$instructor_id = (int)($data['instructor_id'] ?? 0);
$skill_name    = trim($data['skill_name'] ?? '');
$status        = trim($data['status'] ?? '');
$allowed       = ['Not_Started', 'In_Progress', 'Completed'];

if (!$learner_id || !$instructor_id || $skill_name === '' || !in_array($status, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid skill update payload']);
    exit;
}

try {
    $pdo->beginTransaction();

    $chk = $pdo->prepare("SELECT progress_id FROM skill_progress WHERE learner_id = ? AND skill_name = ? LIMIT 1");
    $chk->execute([$learner_id, $skill_name]);
    $existing = $chk->fetch();

    if ($existing) {
        $upd = $pdo->prepare("UPDATE skill_progress SET status = ?, instructor_id = ? WHERE progress_id = ?");
        $upd->execute([$status, $instructor_id, $existing['progress_id']]);
    } else {
        $ins = $pdo->prepare("INSERT INTO skill_progress (learner_id, instructor_id, skill_name, status) VALUES (?, ?, ?, ?)");
        $ins->execute([$learner_id, $instructor_id, $skill_name, $status]);
    }

    // DR-03: Re-evaluate Exam Readiness (5 core skills Completed + fees settled)
    $cntStmt = $pdo->prepare("SELECT COUNT(DISTINCT skill_name) FROM skill_progress WHERE learner_id = ? AND status = 'Completed'");
    $cntStmt->execute([$learner_id]);
    $completedSkills = (int)$cntStmt->fetchColumn();

    $feeStmt = $pdo->prepare("SELECT total_fee_due, total_paid FROM learners WHERE learner_id = ?");
    $feeStmt->execute([$learner_id]);
    $feeRow = $feeStmt->fetch();
    $feesSettled = $feeRow && ((float)$feeRow['total_paid'] >= (float)$feeRow['total_fee_due']);

    $examReady = ($completedSkills >= 5 && $feesSettled) ? 1 : 0;
    $pdo->prepare("UPDATE learners SET exam_ready = ? WHERE learner_id = ?")->execute([$examReady, $learner_id]);

    $pdo->commit();
    echo json_encode([
        'message' => "Skill '$skill_name' updated to $status",
        'completed_skills' => $completedSkills,
        'fees_settled' => $feesSettled,
        'exam_ready' => (bool)$examReady
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Failed to update skill progress']);
}
