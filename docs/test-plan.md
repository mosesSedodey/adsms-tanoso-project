# System Test Plan — ADSMS (TC-01 to TC-07)

**QA / Test Lead (Rotation 1):** Member 3  
**Scope:** Functional, Integration, and Security Verification mapped to SRS v2.0

---

## Test Cases
| Test ID | Req Ref | Test Scenario | Input / Action | Expected Result | Rotation Target |
|---|---|---|---|---|---|
| **TC-01** | FR-01 | Role-Based Access Control | Log in as Learner and open `/manager/dashboard.php`. | HTTP 403 Access Denied. | Rotation 1 |
| **TC-02** | FR-02 | Learner Registration | Manager registers learner with name, phone, and `Automatic`. | Learner saved in `users` + `learners`; password hashed. | Rotation 1 |
| **TC-03** | FR-03 | Valid Lesson Booking | Learner books Vehicle #1 + Instructor A on Monday 09:00. | HTTP 201 Created; status `Scheduled`. | Rotation 2 |
| **TC-04** | FR-04 | Double-Booking Rejection | Second learner books Vehicle #1 on Monday 09:00. | HTTP 409 Conflict; booking blocked. | Rotation 2 (Automated) |
| **TC-05** | FR-05, FR-06 | Paystack MoMo Payment | Learner pays GHS 200 via Paystack Sandbox test number. | Payment verified; `total_paid` increased by 200. | Rotation 2 |
| **TC-06** | FR-07 | Skill Checklist Update | Instructor marks `Hill Start` as `Completed`. | `skill_progress` updated; visible to learner. | Rotation 3 |
| **TC-07** | FR-08, DR-03 | Exam Readiness Check | Manager checks eligibility before skills/fees complete. | Prerequisite warning displayed. | Rotation 3 |

## Automated Test Script
- `tests/test_booking_clash.php` — Verifies FR-04 double-booking rejection (HTTP 409 Conflict) once Module 2 (`api/book_lesson.php`) is implemented in Rotation 2.
