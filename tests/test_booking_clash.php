<?php
// tests/test_booking_clash.php — Automated CLI Test Script for FR-04 (Double-Booking Prevention)
// Run in terminal after Module 2 (Rotation 2) is implemented: php tests/test_booking_clash.php

$url = 'http://localhost/almighty_driving_school/api/book_lesson.php';

function postBooking($url, $payload) {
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

echo "Running Automated Test: FR-04 Double-Booking Prevention...\n";

// Step 1: First valid booking (expects HTTP 201)
[$status1, $res1] = postBooking($url, [
    'learner_id' => 1, 'instructor_id' => 1, 'vehicle_id' => 1,
    'lesson_date' => '2026-12-15', 'start_time' => '09:00:00', 'end_time' => '10:00:00'
]);
assert($status1 === 201, "Expected 201 on first booking, got $status1");
echo "[PASS] First booking succeeded (HTTP 201).\n";

// Step 2: Conflicting booking on same vehicle & time with another instructor (expects HTTP 409)
[$status2, $res2] = postBooking($url, [
    'learner_id' => 1, 'instructor_id' => 2, 'vehicle_id' => 1,
    'lesson_date' => '2026-12-15', 'start_time' => '09:00:00', 'end_time' => '10:00:00'
]);
assert($status2 === 409, "Expected 409 Conflict on duplicate vehicle slot, got $status2");
echo "[PASS] Double-booking blocked successfully (HTTP 409: {$res2['error']}).\n";
echo "All automated assertions passed!\n";
