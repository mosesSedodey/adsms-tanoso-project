# Sprint Plan 2 — Rotation 2 (Weeks 4–6: Core Implementation)

**Project Manager:** Boateng Eric (`5240100485`)  
**Lead Developer:** Owusu Emmanuel (`5240100482`)  
**Co-Developer (Paystack & API):** Iddi Abdul-Somed (`5240100486`)  
**QA / Test Lead:** Sedodey Moses (`5240100483`)  
**Documentation Lead:** Arthur Peter Amoah (`5240100484`)  

---

## Sprint Goal
Implement **Module 2 (Smart Lesson Scheduling with Double-Booking Prevention)** and **Module 3 (Paystack MoMo & Cash Fee Tracking)**, document the new REST/JSON API endpoints, and verify all Module 2 & 3 test cases with automated PHP tests.

## Sprint Backlog & Ownership
| Task | Owner (Role) | Branch | Status |
|---|---|---|---|
| Create `/docs/sprint-plan-2.md` and coordinate PR merges into `main` | Boateng Eric (Project Manager) | `docs/pm-sprint2-plan` | In Progress |
| Build Module 2: `api/book_lesson.php` + Learner/Instructor/Manager schedule UI | Owusu Emmanuel (Lead Developer) | `feat/module2-lesson-booking` | Pending |
| Build Module 3: `api/verify_paystack.php`, cash payment logging & `receipt.php` | Iddi Abdul-Somed (Co-Dev / Paystack) | `feat/module3-paystack-fees` | Pending |
| Document new PHP endpoints and payloads in `/docs/api-docs.md` | Arthur Peter Amoah (Documentation Lead) | `docs/api-endpoints` | Pending |
| Execute automated tests for Modules 2 & 3 and log results in `/tests/results.md` | Sedodey Moses (QA / Test Lead) | `test/rotation2-results` | Pending |

## Definition of Done (Rotation 2)
- `api/book_lesson.php` enforces DR-01 (transmission match) and FR-04 (HTTP 409 Conflict on vehicle or instructor clash).
- `api/verify_paystack.php` verifies Paystack MoMo references (with RSK-01 local sandbox fallback), prevents duplicate `paystack_ref`, and updates `learners.total_paid`.
- Automated tests pass and `/tests/results.md` records the verified outputs.
