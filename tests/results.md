# Automated & Integration Test Results — Final Week 8 (Rotation 3)

**QA / Test Lead (Rotation 3):** Owusu Emmanuel (`5240100482`)  
**Previous QA Lead (Rotation 2):** Sedodey Moses (`5240100483`)  
**Environment:** PHP 8.2.12 + Apache + MySQL (`adsms_db`) on XAMPP

---

## 1. Automated Test Execution Log (All 3 Suites Passing)
### 1.1 `php tests/test_booking_clash.php` (FR-03, FR-04, DR-01)
```text
Running Automated Test: FR-04 Double-Booking Prevention...
[PASS] First booking succeeded (HTTP 201).
[PASS] Double-booking blocked successfully (HTTP 409: Booking conflict: Instructor or vehicle is already booked for this time slot.).
All automated assertions passed!
```

### 1.2 `php tests/test_payment_module.php` (FR-05, FR-06, NFR-04)
```text
Running Automated Test: FR-05/FR-06 Paystack MoMo & Duplicate Reference Guard...
[PASS] Paystack MoMo verified and recorded (Ref: TEST-MOMO-1797013992, GHS 150).
[PASS] Duplicate Paystack reference blocked (NFR-04).
All Module 3 assertions passed!
```

### 1.3 `php tests/test_module4_skills.php` (FR-07, DR-02, DR-03)
```text
Running Automated Test: FR-07 Skill Checklist & DR-03 Exam Readiness...
[PASS] Skill 'Hill Start' marked Completed (HTTP 200); DR-03 kept exam_ready=false.
All Module 4 assertions passed!
```

---

## 2. Final System Test Case Matrix (TC-01 to TC-07)
| Test ID | Req Ref | Scenario | Outcome |
|---|---|---|---|
| **TC-01** | FR-01 | Role-Based Access Control (403 on unauthorized route) | Pass |
| **TC-02** | FR-02 | Learner Registration (`users` + `learners` + bcrypt hash) | Pass |
| **TC-03** | FR-03 | Valid Lesson Booking (HTTP 201 Created) | Pass |
| **TC-04** | FR-04 | Double-Booking Rejection (HTTP 409 Conflict) | Pass |
| **TC-05** | FR-05, FR-06 | Paystack MoMo Verification, Duplicate Guard & Receipt | Pass |
| **TC-06** | FR-07, DR-02 | Instructor Skill Checklist Update (`api/update_skill.php`) | Pass |
| **TC-07** | FR-08, DR-03 | Exam Readiness Prerequisite Check & Exam Recording | Pass |
