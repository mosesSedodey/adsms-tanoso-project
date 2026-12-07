# Sprint Plan 1 — Rotation 1 (Weeks 1–3: Discovery, Design & Foundation)

**Project Manager:** Owusu Emmanuel (`5240100482`)  
**Lead Developer:** Sedodey Moses (`5240100483`)  
**QA / Test Lead:** Arthur Peter Amoah (`5240100484`)  
**Documentation Lead:** Boateng Eric (`5240100485`)  
**Co-Documentation & UI/UX Lead:** Iddi Abdul-Somed (`5240100486`)  

---

## Sprint Goal
Establish the GitHub repository with `main` branch protection, finalize the SRS v2.0 and UML specifications, create the normalized MySQL database (`adsms_db`), set up the automated test foundation, and deliver **Module 1 (User Authentication & Role-Based Access Control)** with AAMUSTED-themed UI/UX.

## Sprint Backlog & Ownership
| Task | Owner (Role) | Branch | Status |
|---|---|---|---|
| Initialize central GitHub repo, `README.md`, `sprint-plan-1.md`, `risk-register.md` | Owusu Emmanuel (Project Manager) | `docs/pm-sprint1-setup` | Done |
| Finalize `/docs/SRS_v2.md` and `/docs/uml/erd.mmd` | Boateng Eric (Documentation Lead) | `docs/srs-and-erd` | Done |
| Build AAMUSTED UI theme (`assets/`, `includes/header.php`) & behavioral UMLs (`use_case.mmd`, `sequence_booking.mmd`) | Iddi Abdul-Somed (Co-Doc & UI/UX Lead) | `feat/aamusted-ui-uml` | Done |
| Implement `schema.sql`, `config/`, and Module 1 (Login/Register/RBAC portals) | Sedodey Moses (Lead Developer) | `feat/module1-auth-db` | Done |
| Create `/docs/test-plan.md` and `/tests/test_booking_clash.php` | Arthur Peter Amoah (QA / Test Lead) | `test/plan-and-clash-script` | Done |

## Definition of Done (Rotation 1)
- All 4 members have pushed feature branches and merged via Pull Requests into `main`.
- `adsms_db` schema imports cleanly with 8 normalized tables and 5 seeded Tanoso vehicles.
- Users can register and log in as Learner, Instructor, or Manager with `password_hash()` security and RBAC route protection.
