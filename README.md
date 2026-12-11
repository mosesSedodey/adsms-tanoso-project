# Almighty Driving School Management System (ADSMS)

**Institution:** Akenten Appiah-Menka University of Skills Training and Entrepreneurial Development (AAMUSTED / USTED) — Tanoso, Kumasi  
**Target Community:** Almighty Driving School, Tanoso, Kumasi  
**Tech Stack:** PHP 8.2+, MySQL (PDO + ACID Transactions), HTML5/CSS3 (AAMUSTED Brand Theme), Paystack Sandbox API (MoMo)

---

## Project Overview
ADSMS digitizes learner registration, smart lesson scheduling (with automatic double-booking prevention), Mobile Money (MoMo) and cash fee tracking, and practical driving skill checklists for Almighty Driving School in Tanoso.

## 4 Core Modules
1. **Module 1: User & Role Management** (Learner, Instructor, Manager/Admin RBAC)
2. **Module 2: Smart Lesson Scheduling** (Online booking + vehicle/instructor clash prevention)
3. **Module 3: Paystack MoMo & Fee Tracking** (Paystack Sandbox MoMo + cash ledger + digital receipts)
4. **Module 4: Digital Progress & Exam Checklist** (Mobile skill checklist + mock/DVLA exam readiness)

## Team Members
1. **Owusu Emmanuel** (`5240100482`)
2. **Sedodey Moses** (`5240100483`)
3. **Arthur Peter Amoah** (`5240100484`)
4. **Boateng Eric** (`5240100485`)
5. **Iddi Abdul-Somed** (`5240100486`)

## 3-Week Role Rotation Matrix (5-Member Team)
| Rotation Window | Project Manager | Lead Developer | QA / Test Lead | Documentation Lead | Co-Doc / UI & Integration |
|---|---|---|---|---|---|
| **Weeks 1–3 (Rotation 1)** | Owusu Emmanuel | Sedodey Moses | Arthur Peter Amoah | Boateng Eric | Iddi Abdul-Somed (UI/UX & UML) |
| **Weeks 4–6 (Rotation 2)** | Boateng Eric | Owusu Emmanuel | Sedodey Moses | Arthur Peter Amoah | Iddi Abdul-Somed (Paystack/API) |
| **Weeks 7–8 (Rotation 3)** | Arthur Peter Amoah | Iddi Abdul-Somed | Owusu Emmanuel | Sedodey Moses | Boateng Eric (Polish & Demo) |

## Local Setup (XAMPP)
1. Clone this repository into `C:\xampp\htdocs\almighty_driving_school`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Import `schema.sql` into MySQL (`adsms_db`).
4. Open `http://localhost/almighty_driving_school/` in your browser.

## Demo Accounts (Password: `Password123!`)
- **Manager:** `manager@adsms.edu.gh`
- **Instructor:** `kwame.mensah@adsms.edu.gh`
- **Learner (Manual):** `kofi.adjei@aamusted.edu.gh`
- **Learner (Automatic):** `abena.osei@aamusted.edu.gh`

## Running Automated Tests (Week 8)
```powershell
php tests/test_booking_clash.php
php tests/test_payment_module.php
php tests/test_module4_skills.php
```
