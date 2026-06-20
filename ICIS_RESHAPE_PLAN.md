# VISIORA ICIS Implementation Plan

## Product Direction

VISIORA is an Intelligent Criminal Identification System proof-of-concept for consent-based enrollment, simulated CCTV recognition, investigator review, incident case handling, audit logs, and evaluation reporting.

The system must stay inside academic prototype boundaries. It should not connect to national CCTV infrastructure or make automated enforcement decisions. Recognition output is candidate evidence that requires human review.

## Current Architecture

- Laravel owns UI, session authentication, dashboard, watchlist profiles, recognition jobs, alerts, cases, reports, and audit logs.
- `face-service/` owns biometric analysis and embedding comparison.
- Enrollment remains the guided face-capture workflow.
- Live recognition samples browser camera frames at 24 FPS, analyzes the newest frame, and compares detected faces against stored templates.

## Implemented ICIS Modules

1. Watchlist Profiles
   - Reference number, name, aliases, risk level, status, consent reference, notes, face template, and stored enrollment images.

2. Footage Intake
   - Simulated CCTV image-batch upload with source metadata such as location, lighting, distance, and recorded time.

3. Recognition Pipeline
   - Image-batch recognition jobs, live camera recognition, candidate detections, confidence thresholds, and reviewable alerts.

4. Alert Review
   - Human review statuses: new, reviewing, confirmed, rejected, archived.
   - Alerts can now be linked to incident cases with review notes.

5. Incident Cases
   - Case number, title, location, incident date/time, people involved, summary, status, assignee, and linked alerts.

6. Audit And Reports
   - Authentication, enrollment, recognition jobs, alert review, case creation, case closure, and user creation are audit-ready.
   - Reports summarize jobs, alerts, case outcomes, risk distribution, and candidate scores.

7. Access Control
   - Active roles are admin, investigator, analyst, and operator.
   - Migrated legacy accounts can still sign in until they are replaced.

## Remaining Work

- Add richer video upload processing with frame extraction and timestamps.
- Add formal evaluation data entry for precision, recall, F1 score, false matches, and missed matches.
- Add MediaPipe Face Landmarker or an equivalent browser tracker if the local browser tracking fallback needs production-grade multi-face motion.
- Physically remove legacy university-service classes, migrations, views, and tests after existing data is no longer needed.
