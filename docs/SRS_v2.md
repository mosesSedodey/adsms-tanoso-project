# Software Requirements Specification (SRS) — Version 2.0
**Project:** Almighty Driving School Management System (ADSMS)  
**Institution:** Akenten Appiah-Menka University of Skills Training and Entrepreneurial Development (AAMUSTED / USTED) — Tanoso, Kumasi  
**External Service:** Paystack Payment Gateway (Mobile Money / MoMo Sandbox)  
**Database Engine:** MySQL (PDO + ACID Transactions)

---

## 1. Introduction
### 1.1 Purpose
This SRS defines the functional, non-functional, and domain requirements for the Almighty Driving School Management System (ADSMS) across an 8-week Agile sprint lifecycle, separating User Requirements from System Requirements in accordance with Unit 3 principles.

### 1.2 Problem Statement (Tanoso, Kumasi)
Almighty Driving School operates 5 training vehicles (Manual & Automatic), 3 instructors, 1 administrator, and 1 manager. Current manual workflows suffer from:
- No self-service visibility for learners (schedules, progress, fee balances).
- Whiteboard scheduling conflicts causing double-booking of instructors or vehicles.
- Paper-based progress log sheets prone to loss.
- Cash receipt ledger discrepancies.

### 1.3 System Scope & 4 Core Modules
1. **Module 1: User & Role Management** — RBAC authentication, learner registration, profiles, and fleet/instructor records (`users`, `learners`, `instructors`, `vehicles`).
2. **Module 2: Smart Lesson Scheduling** — Online lesson booking with automated double-booking conflict detection (`lessons`).
3. **Module 3: Paystack MoMo & Fee Tracking** — Paystack Sandbox MoMo payments, office cash logging, real-time balances, and digital receipts (`payments`).
4. **Module 4: Digital Progress & Exam Checklist** — Mobile skill checklist updated by instructors + mock/DVLA exam status tracking (`skill_progress`, `exams`).

---

## 2. User Requirements
- **Learner (UR-01 to UR-06):** Secure login; view upcoming/past schedules; book available lesson slots; view skill progress & exam status; check fee balances & receipts; pay via Paystack MoMo or office cash.
- **Instructor (UR-07 to UR-09):** Secure portal login; view daily/weekly assigned lessons; update completed driving skills and feedback on mobile.
- **Manager / Admin (UR-10 to UR-14):** Register/update learners; assign instructors & vehicles; log cash payments; record mock/final exam scores; view dashboard summary cards.

---

## 3. System Requirements
### 3.1 Functional Requirements
- **FR-01 (Authentication & RBAC):** Authenticate users and enforce role separation across Learner, Instructor, and Manager/Admin interfaces.
- **FR-02 (Learner & Fleet Records):** Store and update learner profiles, instructor records, and training vehicle details.
- **FR-03 (Online Lesson Booking):** Allow learners to select date, time slot, and preferred vehicle transmission.
- **FR-04 (Double-Booking Prevention):** Reject conflicting bookings where the assigned instructor or vehicle is already booked at that date/time (HTTP 409 Conflict).
- **FR-05 (Paystack MoMo & Cash):** Initiate MoMo via Paystack API, verify callbacks, and log office cash payments.
- **FR-06 (Automated Balance & Receipts):** Recalculate `total_paid` balance upon confirmation and generate digital receipts.
- **FR-07 (Digital Skill Checklist):** Interactive checklist marking skills as `Not_Started`, `In_Progress`, or `Completed`.
- **FR-08 (Mock & Final Exam Tracking):** Record mock theory/practical scores and final DVLA exam dates/outcomes.
- **FR-09 (Operational Summary Cards):** Display total revenue collected, pending balances, and lessons per vehicle.

### 3.2 Non-Functional Requirements
- **NFR-01 (Security):** Hash all passwords using bcrypt (`password_hash()`); expire inactive sessions.
- **NFR-02 (Performance):** Mobile-responsive, lightweight pages loading under 3 seconds on 3G/4G in Tanoso.
- **NFR-03 (Availability):** 99% uptime during operating hours (Mon–Sat, 7:00 AM – 6:00 PM).
- **NFR-04 (Data Integrity):** ACID database transactions for bookings and payments.
- **NFR-05 (Development Process):** Git/GitHub version control with weekly commits from every member across 3-week rotating roles.
- **NFR-06 (Tech Stack):** PHP + MySQL relational database.
- **NFR-07 (Data Privacy):** Compliance with Ghana Data Protection Act, 2012 (Act 843).
- **NFR-08 (Paystack Integration):** Store transaction references and statuses only; never store sensitive MoMo PINs.
- **NFR-09 (External Exam Boundary):** Official DVLA exams occur outside ADSMS; ADSMS records schedules and outcomes entered by staff.

---

## 4. Domain Requirements
- **DR-01 (Transmission Matching):** Learners may only book vehicles matching their registered transmission (`Manual` or `Automatic`).
- **DR-02 (Standardized Curriculum):** Track core competencies (cockpit drill, hill start, three-point turn, parallel parking, traffic navigation).
- **DR-03 (Exam Readiness Prerequisite):** Verify completed practical skills and settled tuition thresholds before flagging `exam_ready = TRUE`.
- **DR-04 (Dual-Resource Rule):** Every lesson requires simultaneous availability of 1 certified instructor and 1 available vehicle.
