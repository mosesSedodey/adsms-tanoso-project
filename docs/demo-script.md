# Week 8 Live Demo & 10-Minute Presentation Script — ADSMS

**Prepared by:** Boateng Eric (`5240100485`) — Rotation 3 UI Polish & Demo Lead

---

## Presentation Flow (10 Minutes)
1. **Problem & Stakeholders (1.5 mins — Owusu Emmanuel):**
   - Almighty Driving School (Tanoso, Kumasi): 5 vehicles, 3 instructors, manual whiteboard clashes, paper logbooks, and receipt discrepancies.
2. **SRS, Design & 3-Week Role Rotation (1.5 mins — Boateng Eric):**
   - Show `/docs/SRS_v2.md`, Mermaid UMLs (`/docs/uml/`), and GitHub commit/PR history proving all 5 members contributed across Rotations 1, 2, and 3.
3. **Live Demo — Module 1 & 2 (2.5 mins — Iddi Abdul-Somed):**
   - Log in as Learner (`kofi.adjei@aamusted.edu.gh` / `Password123!`).
   - Show DR-01 (Manual learner only sees Manual vehicles) and book a slot.
   - Attempt to book the same car/time again -> show live HTTP `409 Conflict` double-booking rejection.
4. **Live Demo — Module 3 & 4 (2.5 mins — Arthur Peter Amoah):**
   - Pay GHS 200 via Paystack MoMo Sandbox -> show balance auto-update and printable digital receipt (`receipt.php`).
   - Log in as Instructor (`kwame.mensah@adsms.edu.gh`) -> update `Hill Start` to `Completed` in Module 4 Skill Checklist.
   - Log in as Manager (`manager@adsms.edu.gh`) -> show summary cards, cash payment logging, and DR-03 exam readiness prerequisite warning.
5. **Automated Testing & Reflection Wrap-Up (2 mins — Sedodey Moses):**
   - Run `php tests/test_booking_clash.php`, `php tests/test_payment_module.php`, and `php tests/test_module4_skills.php` live in terminal.
