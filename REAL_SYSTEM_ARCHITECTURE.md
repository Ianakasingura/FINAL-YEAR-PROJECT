# VISIORA ICIS: Real System Architecture & Technical Report

This document details the actual system architecture, core technologies, developer features, and data-flow math implemented in the VISIORA Intelligent Criminal Identification System (ICIS) prototype.

---

## 1. High-Level Decoupled Architecture

The VISIORA ICIS prototype operates as a decoupled, microservices-style client-server web application. Rather than using an abstract five-layer architecture, the system is split into two specialized runtimes communicating over local HTTP REST interfaces:

1. **Orchestration & Application Layer (Laravel 12.53.0 / PHP 8.2.22 / MySQL)**:
   Manages the user interface, routing, authentication, role-based access control (RBAC), relational database models, audit logs, and alert review workflows. It serves as the orchestrator, receiving images or video feeds and dispatching them to the biometric microservice.
2. **Biometric Inference Microservice (FastAPI / Uvicorn / Python 3)**:
   Exposes a high-performance REST API. It decodes input frames using OpenCV, processes them with NumPy arrays, and runs deep learning models to perform face detection, facial landmark localization, pose estimation, quality filtering, and 512-dimensional embedding extraction.

---

## 2. Core Technologies and Libraries

### Web Application Stack
* **PHP and Laravel**: Provides the MVC core. Session management, database operations (via Eloquent ORM), and view rendering are handled in Laravel.
* **MySQL Database**: Stores records for users, known suspects (`known_persons`), generated detections (`recognition_detections`), alerts (`recognition_alerts`), audit logs (`audit_logs`), and footage metadata.
* **FFmpeg**: Used as a system process runner. When pre-recorded video files are uploaded, Laravel invokes FFmpeg via command-line execution (`Illuminate\Support\Facades\Process`) to extract frames at 1 frame per second (FPS).
* **Vanilla JavaScript & HTML5 Canvas**: Captures live frames from local webcam devices in the browser using the MediaDevices API (`getUserMedia()`) and draws them to a hidden `<canvas>` to extract base64 Data URLs.

### Biometric Microservice Stack
* **FastAPI and Uvicorn**: A high-performance Python ASGI web framework and server for building REST APIs.
* **OpenCV (`cv2`) & NumPy**: OpenCV handles base64 image decoding, format conversion, and image scaling. NumPy is used for array operations and alignment coordinates.
* **InsightFace Framework**: A state-of-the-art open-source 2D and 3D face analysis library.
  * **Face Detection**: Uses **RetinaFace**, a robust CNN-based face detector that provides bounding boxes and 5-point facial landmarks.
  * **Feature Extraction**: Uses **ArcFace**, a deep CNN (typically ResNet backbone) trained to produce highly discriminative 512-dimensional floating-point embeddings.
* **ONNX Runtime**: Used by InsightFace to execute the CNN model weights (`.onnx` files) under CPU execution providers (default config) or GPU execution providers (CUDA).

---

## 3. Core Developer Features and Execution Workflows

```mermaid
graph TD
    subgraph Client Browser
        Webcam[Vanilla JS Webcam Capture]
        UI[Blade Templates & Vanilla CSS]
    end
    subgraph Laravel Application
        Routes[routes/web.php]
        Controller[RecognitionController]
        BioService[BiometricService.php]
        DB[(MySQL Database)]
        FFmpeg[FFmpeg Process Runner]
    end
    subgraph Python Microservice
        FastAPI[FastAPI / Uvicorn]
        OpenCV[OpenCV & NumPy]
        InsightFace[InsightFace / ONNX Runtime]
    end

    Webcam -->|AJAX Base64 Frame| Routes
    UI -->|Image / Video Upload| Routes
    Routes --> Controller
    Controller -->|FFmpeg Ingestion| FFmpeg
    Controller --> BioService
    BioService -->|HTTP POST JSON| FastAPI
    FastAPI -->|RetinaFace Detection| InsightFace
    FastAPI -->|ArcFace 512-D Embedding| InsightFace
    FastAPI -->|Return Embedding Vector| BioService
    BioService -->|Local Cosine Similarity Math| DB
```

### A. Suspect Watchlist Enrollment
1. The operator inputs biography details and uploads reference photographs in the Laravel interface.
2. Laravel encodes the images into base64 format and issues an HTTP POST request to the Python service's `/enroll` endpoint.
3. The Python service decodes the photos and performs quality checks:
   * **Pose Estimation**: Checks yaw, pitch, and roll angles (verifying rotation bounds).
   * **Image Quality**: Filters based on blur/sharpness, bounding-box margins, and inter-pupillary distance.
4. If checks pass, ArcFace extracts the 512-dimensional embedding vector representing the face.
5. FastAPI returns these embeddings as a JSON array. Laravel receives this payload and stores it directly in the `face_template` column of the `known_persons` database table.

### B. Retrospective Batch Search
1. **Still Images**: The operator uploads an image. Laravel saves the file to disk (under `recognition/probes`), base64-encodes the image, and sends it to the FastAPI `/analyze` endpoint (requesting embeddings).
2. **Pre-recorded Videos**: The operator uploads a video file (MP4, AVI, MOV, WebM). Laravel routes the file path to a system process runner executing **FFmpeg**:
   ```bash
   ffmpeg -i [videoPath] -vf fps=1 -frames:v 30 -q:v 2 [tempDir]/frame_%04d.jpg -y
   ```
   This extracts up to 30 keyframes at 1 FPS. Laravel base64-encodes these extracted frames and submits them in batch to the Python service.
3. Once the microservice returns the extracted probe embeddings, Laravel performs matching calculations locally in memory.

### C. Live Webcam Recognition
1. The client browser activates the webcam feed. A JavaScript loop captures a frame, draws it to a hidden HTML canvas, and transmits the base64 string via AJAX to Laravel's `/recognition/live-frame` endpoint.
2. Laravel forwards the frame to the Python microservice's `/analyze` endpoint.
3. The Python service extracts the 512-dimensional embedding from the frame and returns it to Laravel.
4. Laravel queries active suspect templates from the MySQL database and performs in-memory matching.
5. If similarity exceeds the threshold (e.g., 0.45), a detection is recorded.
6. The system checks a **30-second cooldown cache** for the suspect's ID to prevent alert flooding. If the cooldown is expired, it creates entries in the `recognition_detections` and `recognition_alerts` tables, flagging the matching suspect.

### D. Investigator Workspace & Decision Flow
A specialized view (`/investigator/alerts`) is provided for investigators to manage incoming alerts:
* Shows alert cards categorized by risk level.
* Allows investigators to compare the probe capture image side-by-side with the suspect's enrolled watchlist photo.
* Investigators can log decision logs, add comments, and update the alert state to **Useful** (confirming identity) or **Dismissed** (false positive).

### E. Security Controls in Development Mode
* **TOTP MFA**: Multi-factor authentication is enforced. During development, validation keys are verified against a single shared secret file (`MFA_SECRET.txt`) in the root directory.
* **Audit Trail**: Action triggers log user sessions, search queries, failed authentication attempts, profile deletions, and alert decisions in the `audit_logs` table with user IDs, timestamps, and IP addresses.

---

## 4. Biometric Matching: The Cosine Similarity Math

The core comparison between an active watchlist template and an ingested probe frame is performed locally in PHP within [BiometricService.php](file:///c:/xamp/htdocs/final/app/Services/Biometric/BiometricService.php).

### Step 1: L2 Vector Normalization
Before calculation, both vectors must be normalized to unit length so that their Euclidean norm (magnitude) is exactly 1.0. For a 512-dimensional vector $v$, the normalized vector $\hat{v}$ is computed as:

$$\hat{v} = \frac{v}{\|v\|_2} = \frac{v}{\sqrt{\sum_{i=1}^{512} v_i^2}}$$

In PHP, this is implemented as:
```php
$normSum = 0.0;
foreach ($embedding as $value) {
    $normSum += $value * $value;
}
$norm = sqrt($normSum);
foreach ($embedding as $index => $value) {
    $vector[$index] = $value / $norm;
}
```

### Step 2: Cosine Similarity calculation
Since the watchlist template vector ($\hat{a}$) and the probe vector ($\hat{b}$) are L2-normalized, the cosine similarity is the dot product of the two vectors:

$$\text{Similarity} = \cos(\theta) = \frac{\hat{a} \cdot \hat{b}}{\|\hat{a}\|_2 \|\hat{b}\|_2} = \hat{a} \cdot \hat{b} = \sum_{i=1}^{512} \hat{a}_i \hat{b}_i$$

The similarity score is computed in a PHP loop:
```php
$dot = 0.0;
for ($i = 0; $i < 512; $i++) {
    $dot += $vectorA[$i] * $vectorB[$i];
}
```
* **Score Evaluation**: The resulting similarity score falls within the range $[-1.0, 1.0]$. A score of `1.0` represents identical facial structures, while a score above the threshold configuration (default `0.45`) is registered as a positive match, triggering the alerting workflow.
