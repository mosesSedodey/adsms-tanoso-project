# Project Risk Register — ADSMS

| Risk ID | Risk Description | Likelihood | Impact | Mitigation & Contingency Plan | Owner |
|---|---|---|---|---|---|
| **RSK-01** | Paystack Sandbox API downtime or webhook verification delays during testing. | Medium | High | Implement a mock callback endpoint for local offline testing alongside live Paystack test keys. | Lead Dev |
| **RSK-02** | Double-booking race conditions when two learners submit the same slot simultaneously. | Medium | High | Enforce database-level `UNIQUE` composite constraints on `(vehicle_id, lesson_date, start_time)` and `(instructor_id, lesson_date, start_time)`. | Lead Dev |
| **RSK-03** | Scope creep from adding complex analytics or extra DVLA workflows. | High | Medium | Strictly freeze scope at the 4 SRS modules and dashboard summary cards; defer extras to future versions. | Project Mgr |
| **RSK-04** | Uneven GitHub commit history or missed deadlines due to exam/coursework clashes. | Medium | High | Enforce weekly Sunday pull requests per member and track tasks on a shared GitHub Projects board. | Project Mgr |
| **RSK-05** | Slow mobile page loads on 3G connections in Tanoso. | Low | Medium | Optimize images, minimize external JS bundles, and use server-side pagination for lesson/payment tables. | QA Lead |
