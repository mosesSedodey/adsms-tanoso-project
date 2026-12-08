# Automated & Integration Test Results — Rotation 2 (Weeks 4–6)

**QA / Test Lead:** Sedodey Moses (`5240100483`)  
**Environment:** PHP 8.2.12 + Apache + MySQL (`adsms_db`) on XAMPP

---

## 1. Automated Test Execution Log
### `php tests/test_booking_clash.php` (FR-03, FR-04, DR-01)
```text
Running Automated Test: FR-04 Double-Booking Prevention...
[PASS] First booking succeeded (HTTP 201).
[PASS] Double-booking blocked successfully (HTTP 409: Booking conflict: Instructor or vehicle is already booked for this time slot.).
All automated assertions passed!
```

### `php tests/test_payment_module.php` (FR-05, FR-06, NFR-04)
```text
Running Automated Test: FR-05/FR-06 Paystack MoMo & Duplicate Reference Guard...
[PASS] Paystack MoMo verified and recorded (Ref: TEST-MOMO-1796708271, GHS 150).
[PASS] Duplicate Paystack reference blocked (NFR-04).
All Module 3 assertions passed!
```

---

## 2. Test Case Matrix Status (Modules 1–3)
| Test ID | Req Ref | Scenario | Outcome |
|---|---|---|---|
| **TC-01** | FR-01 | Role-Based Access Control (403 on unauthorized route) | Pass |
| **TC-02** | FR-02 | Learner Registration (`users` + `learners` + bcrypt hash) | Pass |
| **TC-03** | FR-03 | Valid Lesson Booking (HTTP 201 Created) | Pass |
| **TC-04** | FR-04 | Double-Booking Rejection (HTTP 409 Conflict) | Pass |
| **TC-05** | FR-05, FR-06 | Paystack MoMo Verification, Duplicate Guard & Receipt | Pass |
| **TC-06** | FR-07 | Skill Checklist Update | Pending (Rotation 3) |
| **TC-07** | FR-08, DR-03 | Exam Readiness Check | Pending (Rotation 3) |
