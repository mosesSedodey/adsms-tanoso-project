# ADSMS REST/JSON API Documentation

**Documentation Lead (Rotation 2):** Arthur Peter Amoah (`5240100484`)

---

## 1. `POST /api/book_lesson.php` (Module 2 — FR-03, FR-04, DR-01)
Creates a new driving lesson inside an ACID transaction after checking transmission compatibility and resource availability.

**Request JSON:**
```json
{
  "learner_id": 1,
  "instructor_id": 1,
  "vehicle_id": 1,
  "lesson_date": "2026-12-15",
  "start_time": "09:00:00",
  "end_time": "10:00:00"
}
```

**Responses:**
- `201 Created` — Lesson booked (`lesson_id` returned).
- `400 Bad Request` — Missing fields, vehicle under maintenance, or transmission mismatch (DR-01).
- `409 Conflict` — Instructor or vehicle already booked at that date/time (FR-04).

---

## 2. `GET /api/verify_paystack.php` (Module 3 — FR-05, FR-06, NFR-08)
Verifies a Paystack MoMo transaction reference (or local sandbox fallback per RSK-01), prevents duplicate reference entries, logs to `payments`, and increments `learners.total_paid`.

**Query Parameters:**
- `reference` (string, required) — Unique Paystack transaction reference.
- `learner_id` (int, required) — Target learner ID.
- `amount` (float, required in local sandbox mode) — Amount in GHS.

**Responses:**
- `200 OK` — Payment verified and balance updated (or `"Payment already recorded"` if duplicate reference).
- `400 Bad Request` — Missing parameters or failed Paystack verification.
