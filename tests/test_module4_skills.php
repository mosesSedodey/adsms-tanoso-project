<?php
// tests/test_module4_skills.php — Automated CLI Test for Module 4 (FR-07, DR-02, DR-03)
// Run: php tests/test_module4_skills.php

$url = 'http://localhost/almighty_driving_school/api/update_skill.php';

function postSkill($url, $payload) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$status, json_decode($body, true)];
}

echo "Running Automated Test: FR-07 Skill Checklist & DR-03 Exam Readiness...\n";

[$status, $res] = postSkill($url, [
    'learner_id' => 1,
    'instructor_id' => 1,
    'skill_name' => 'Hill Start',
    'status' => 'Completed'
]);

assert($status === 200, "Expected HTTP 200, got $status");
assert(($res['completed_skills'] ?? 0) >= 1, "Expected at least 1 completed skill");
assert($res['exam_ready'] === false, "Expected exam_ready=false when fees/skills incomplete (DR-03)");
echo "[PASS] Skill 'Hill Start' marked Completed (HTTP 200); DR-03 kept exam_ready=false.\n";
echo "All Module 4 assertions passed!\n";
