# VISIORA ICIS: Addressing the Statement of the Problem (Section 1.2)

This document details how the developed VISIORA Intelligent Criminal Identification System (ICIS) prototype directly resolves the challenges outlined in the **Statement of the Problem (Section 1.2)** of the project report.

---

## 1. Core Problem: Inefficient Manual Review of Surveillance Footage

### The Problem:
> *"While cameras often capture criminal activity, subsequent investigations are severely hindered by reliance on manual review of surveillance footage. This inefficient process makes it extremely difficult and time-consuming for law enforcement to identify and apprehend perpetrators after an incident has occurred."*

### The Developed Solution:
The system automates the post-incident investigation process through a **Retrospective Batch Search Engine**:
* **Automated Ingestion and Keyframe Extraction**: Instead of requiring an operator to manually review hours of recorded surveillance footage, the system allows the upload of video files (MP4, AVI, MOV, WebM). The backend programmatically invokes **FFmpeg** via Laravel's Process execution runner, automatically extracting keyframes at an optimized rate of 1 frame per second (FPS), up to a 30-frame limit.
* **Batch Biometric Extraction**: The extracted keyframes are base64-encoded and submitted to the FastAPI Python service's `/analyze` endpoint in parallel. The service employs the **RetinaFace CNN** to locate faces and the **ArcFace CNN** to extract a 512-dimensional facial embedding vector for each detected face.
* **Automated Watchlist Matching**: Once the embeddings are returned, the Laravel application performs in-memory comparisons against the suspect templates stored in the database. Positive matches, along with similarity scores and visual frame previews, are returned to the operator in seconds. This eliminates manual visual review, reducing hours of investigation time to a few seconds of automated lookup.

---

## 2. Core Problem: Absence of Real-Time Suspect Identification

### The Problem:
> *"The core problem is the absence of an automated system capable of recognising and identifying individuals involved in street crime from CCTV footage in real time."*

### The Developed Solution:
The system implements a live biometric matching pipeline using a client-side camera stream as a proxy for real-time CCTV feeds:
* **Webcam Frame Streaming**: The browser-based interface utilizes HTML5 `getUserMedia()` to stream video. A local JavaScript loop periodically draws camera frames onto a hidden `<canvas>`, extracts a base64 Data URL, and posts the payload to the Laravel controller via AJAX.
* **Real-time Feature Analysis**: Laravel routes the frame to the Python microservice's `/analyze` endpoint, which performs face detection and landmark alignment, returning the 512-dimensional face vector.
* **Local In-Memory Comparison**: The Laravel application retrieves candidate templates from the database and performs L2 normalization and cosine similarity calculations locally:
  $$\text{Similarity} = \sum_{i=1}^{512} \hat{a}_i \hat{b}_i$$
* **Passive Alerting and Cooldown**: If the similarity score exceeds the threshold, a database entry is created in `recognition_alerts`. A **30-second cooldown cache** protects the database from duplicate entries, while the frontend instantly presents visual warning ribbons for matches. This enables automated, passive suspect recognition in surveillance areas.

---

## 3. Core Problem: Low Case Clearance Rates and Suspect Impunity

### The Problem:
> *"This critical gap significantly delays investigations, contributes to low case clearance rates — with over 4,000 robbery cases still under inquiry in 2024 — and allows repeat offenders to operate with impunity."*

### The Developed Solution:
The system provides structural database registries and digitized investigator decision workflows to assist law enforcement in building prosecutable cases:
* **Known Persons Registry (Suspect Watchlist)**: Watchlist profiles containing biographical metadata (names, aliases, national ID numbers, risk tiers) and 512-dimensional facial embeddings are persisted in a centralized MySQL database. This registry enables the tracking of repeat offenders across different locations.
* **Investigator Workspace and Decision Logs**: A dedicated workspace (`/investigator/alerts`) digitizes the verification process. When a match is detected, it is logged with a status of `new`. Investigators can compare the probe frame side-by-side with the suspect's reference image, input case notes, and update the alert status to:
  * **Useful**: Confirms a positive identification, validating the lead.
  * **Dismissed**: Registers a false positive.
* **Audit Trail**: Every search query, profile registration, and alert decision is logged in the `audit_logs` table with user IDs, timestamps, and IP addresses. This creates a secure, verifiable audit trail that can be used to support judicial proceedings, increasing the rate of suspect apprehension and case clearance.
