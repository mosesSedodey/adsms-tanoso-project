<?php
// api/book_lesson.php — Module 2: Smart Lesson Booking (FR-03, FR-04, DR-01, DR-04)
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST;
}

$learner_id    = (int)($data['learner_id'] ?? 0);
$instructor_id = (int)($data['instructor_id'] ?? 0);
$vehicle_id    = (int)($data['vehicle_id'] ?? 0);
$lesson_date   = trim($data['lesson_date'] ?? '');
$start_time    = trim($data['start_time'] ?? '');
$end_time      = trim($data['end_time'] ?? '');

if ($start_time && !$end_time) {
    $end_time = date('H:i:s', strtotime($start_time . ' +1 hour'));
}
if (strlen($start_time) === 5) {
    $start_time .= ':00';
}
if (strlen($end_time) === 5) {
    $end_time .= ':00';
}

if (!$learner_id || !$instructor_id || !$vehicle_id || !$lesson_date || !$start_time) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required booking fields']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Domain Rule DR-01: Verify vehicle availability & transmission match
    $stmtPref = $pdo->prepare("
        SELECT l.transmission_pref, v.transmission, v.status
        FROM learners l
        JOIN vehicles v ON v.vehicle_id = ?
        WHERE l.learner_id = ?
    ");
    $stmtPref->execute([$vehicle_id, $learner_id]);
    $match = $stmtPref->fetch();

    if (!$match || $match['status'] !== 'Available') {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['error' => 'Selected vehicle is unavailable or under maintenance.']);
        exit;
    }

    if ($match['transmission_pref'] !== $match['transmission']) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['error' => "Transmission mismatch: Learner is registered for {$match['transmission_pref']}."]);
        exit;
    }

    // 2. Functional Requirement FR-04 & DR-04: Check overlapping instructor OR vehicle schedule
    $stmtClash = $pdo->prepare("
        SELECT COUNT(*) FROM lessons
        WHERE lesson_date = ?
          AND status = 'Scheduled'
          AND (instructor_id = ? OR vehicle_id = ?)
          AND (start_time < ? AND end_time > ?)
    ");
    $stmtClash->execute([$lesson_date, $instructor_id, $vehicle_id, $end_time, $start_time]);

    if ((int)$stmtClash->fetchColumn() > 0) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode(['error' => 'Booking conflict: Instructor or vehicle is already booked for this time slot.']);
        exit;
    }

    // 3. Insert confirmed booking
    $stmtInsert = $pdo->prepare("
        INSERT INTO lessons (learner_id, instructor_id, vehicle_id, lesson_date, start_time, end_time, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Scheduled')
    ");
    $stmtInsert->execute([$learner_id, $instructor_id, $vehicle_id, $lesson_date, $start_time, $end_time]);
    $lesson_id = (int)$pdo->lastInsertId();

    $pdo->commit();
    http_response_code(201);
    echo json_encode([
        'message' => 'Lesson booked successfully',
        'lesson_id' => $lesson_id,
        'lesson_date' => $lesson_date,
        'start_time' => $start_time,
        'end_time' => $end_time
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e->getCode() == 23000) {
        http_response_code(409);
        echo json_encode(['error' => 'Booking conflict detected by database constraint (already booked).']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Server error while booking lesson']);
    }
}
