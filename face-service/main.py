import base64
import hashlib
import json
import os
import threading
from datetime import datetime, timezone
from time import perf_counter, time
from pathlib import Path
from typing import Any

import cv2
import numpy as np
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field, field_validator

FaceAnalysis = None
INSIGHTFACE_IMPORT_ERROR = ""
_insightface_import_attempted = False


app = FastAPI(title="KIU Face Service", version="2.0.0")


def _load_dotenv_defaults() -> None:
    # Allow face-service to pick up FACE_* settings from local/parent .env files
    # without overriding explicitly provided process environment variables.
    env_paths = [
        Path(__file__).resolve().parent / ".env",
        Path(__file__).resolve().parent.parent / ".env",
    ]

    for env_path in env_paths:
        if not env_path.exists():
            continue
        try:
            content = env_path.read_text(encoding="utf-8")
        except Exception:
            continue

        for raw_line in content.splitlines():
            line = raw_line.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue

            key, value = line.split("=", 1)
            key = key.strip()
            if not key or key in os.environ:
                continue

            value = value.strip()
            if len(value) >= 2 and value[0] == value[-1] and value[0] in {"'", '"'}:
                value = value[1:-1]
            os.environ[key] = value


_load_dotenv_defaults()

MODEL_NAME = os.getenv("INSIGHTFACE_MODEL_NAME", "buffalo_l")
DET_SIZE = int(os.getenv("INSIGHTFACE_DET_SIZE", "640"))
FAST_DET_SIZE = int(os.getenv("INSIGHTFACE_FAST_DET_SIZE", "512"))
CTX_ID = int(os.getenv("INSIGHTFACE_CTX_ID", "-1"))  # -1 = CPU
PROVIDERS = [item.strip() for item in os.getenv("INSIGHTFACE_PROVIDERS", "CPUExecutionProvider").split(",") if item.strip()]
DEFAULT_INSIGHTFACE_ROOT = str((Path(__file__).resolve().parent / ".insightface").resolve())
INSIGHTFACE_ROOT = os.getenv("INSIGHTFACE_HOME", os.getenv("INSIGHTFACE_ROOT", DEFAULT_INSIGHTFACE_ROOT))
MATCH_THRESHOLD = float(os.getenv("FACE_MATCH_THRESHOLD", "0.45"))
MIN_ENROLL_IMAGES = int(os.getenv("FACE_MIN_ENROLL_IMAGES", "5"))
MIN_VERIFY_IMAGES = int(os.getenv("FACE_MIN_VERIFY_IMAGES", "2"))
REQUIRED_STRONG_MATCHES = int(os.getenv("FACE_REQUIRED_STRONG_MATCHES", "2"))
REQUIRE_POSE_COVERAGE = os.getenv("FACE_REQUIRE_POSE_COVERAGE", "false").lower() == "true"
PRELOAD_ON_START = os.getenv("INSIGHTFACE_PRELOAD_ON_START", "true").lower() not in {"0", "false", "no"}
PRELOAD_FULL_ON_START = os.getenv("INSIGHTFACE_PRELOAD_FULL_ON_START", "false").lower() in {"1", "true", "yes"}
YAW_LEFT_MAX = float(os.getenv("FACE_YAW_LEFT_MAX", "-15"))
YAW_RIGHT_MIN = float(os.getenv("FACE_YAW_RIGHT_MIN", "15"))
YAW_CENTER_ABS_MAX = float(os.getenv("FACE_YAW_CENTER_ABS_MAX", "12"))
ANALYZE_MAX_EDGE = int(os.getenv("FACE_ANALYZE_MAX_EDGE", "640"))
MATCH_MAX_EDGE = int(os.getenv("FACE_MATCH_MAX_EDGE", "512"))
ANALYZE_CACHE_TTL_SECONDS = float(os.getenv("FACE_ANALYZE_CACHE_TTL_SECONDS", "3"))
ANALYZE_CACHE_MAX_ITEMS = int(os.getenv("FACE_ANALYZE_CACHE_MAX_ITEMS", "64"))
ANALYZE_EDGE_MARGIN_PX = int(os.getenv("FACE_ANALYZE_EDGE_MARGIN_PX", "6"))
ANALYZE_MIN_SHARPNESS = float(os.getenv("FACE_ANALYZE_MIN_SHARPNESS", "32"))
ANALYZE_MIN_EYE_DISTANCE_RATIO = float(os.getenv("FACE_ANALYZE_MIN_EYE_DISTANCE_RATIO", "0.18"))
ANALYZE_MIN_SHARPNESS_VERIFY = float(os.getenv("FACE_ANALYZE_MIN_SHARPNESS_VERIFY", "40"))
ANALYZE_MIN_EYE_DISTANCE_RATIO_VERIFY = float(
    os.getenv("FACE_ANALYZE_MIN_EYE_DISTANCE_RATIO_VERIFY", "0.17")
)
ANALYZE_MIN_EYE_DISTANCE_PX = float(os.getenv("FACE_ANALYZE_MIN_EYE_DISTANCE_PX", "16"))
ANALYZE_MIN_EYE_DISTANCE_PX_VERIFY = float(
    os.getenv("FACE_ANALYZE_MIN_EYE_DISTANCE_PX_VERIFY", "20")
)
ANALYZE_MIN_FACE_AREA_RATIO = float(os.getenv("FACE_ANALYZE_MIN_FACE_AREA_RATIO", "0.10"))
ANALYZE_MIN_FACE_AREA_RATIO_VERIFY = float(os.getenv("FACE_ANALYZE_MIN_FACE_AREA_RATIO_VERIFY", "0.10"))
ANALYZE_MAX_CENTER_OFFSET_RATIO = float(os.getenv("FACE_ANALYZE_MAX_CENTER_OFFSET_RATIO", "0.32"))
ANALYZE_MAX_CENTER_OFFSET_RATIO_VERIFY = float(
    os.getenv("FACE_ANALYZE_MAX_CENTER_OFFSET_RATIO_VERIFY", "0.30")
)
ANALYZE_MAX_ROLL_ABS = float(os.getenv("FACE_ANALYZE_MAX_ROLL_ABS", "24"))
ANALYZE_MAX_ROLL_ABS_VERIFY = float(os.getenv("FACE_ANALYZE_MAX_ROLL_ABS_VERIFY", "20"))
ANALYZE_ENABLE_GLASSES_DETECTION = os.getenv("FACE_ANALYZE_ENABLE_GLASSES_DETECTION", "true").lower() not in {"0", "false", "no"}
FACE_BLOCK_GLASSES = os.getenv("FACE_BLOCK_GLASSES", "true").lower() in {"1", "true", "yes"}
GLASSES_SCORE_THRESHOLD_DEFAULT = float(os.getenv("FACE_GLASSES_SCORE_THRESHOLD", "1.02"))
GLASSES_SCORE_THRESHOLD_ENROLL = float(
    os.getenv("FACE_GLASSES_SCORE_THRESHOLD_ENROLL", str(GLASSES_SCORE_THRESHOLD_DEFAULT))
)
GLASSES_SCORE_THRESHOLD_VERIFY = float(os.getenv("FACE_GLASSES_SCORE_THRESHOLD_VERIFY", "1.00"))
VERIFY_MODE_RAW = os.getenv("FACE_VERIFY_MODE", "fast").strip().lower()
VERIFY_MODE = VERIFY_MODE_RAW if VERIFY_MODE_RAW in {"fast", "strict"} else "fast"
VERIFY_DEFAULT_MIN_DET_SCORE = 0.48 if VERIFY_MODE == "fast" else 0.55
VERIFY_DEFAULT_REQUIRE_READY_CAPTURE = VERIFY_MODE == "strict"
VERIFY_DEFAULT_REQUIRE_POSE_VARIATION = VERIFY_MODE == "strict"
VERIFY_DEFAULT_MIN_YAW_VARIATION = 1.0 if VERIFY_MODE == "fast" else 1.2
VERIFY_GLASSES_REQUIRED_HITS = max(1, int(os.getenv("FACE_VERIFY_GLASSES_REQUIRED_HITS", "1")))
VERIFY_MIN_DET_SCORE = float(os.getenv("FACE_VERIFY_MIN_DET_SCORE", str(VERIFY_DEFAULT_MIN_DET_SCORE)))
VERIFY_REQUIRE_READY_CAPTURE = os.getenv(
    "FACE_VERIFY_REQUIRE_READY_CAPTURE",
    "true" if VERIFY_DEFAULT_REQUIRE_READY_CAPTURE else "false",
).lower() not in {"0", "false", "no"}
VERIFY_REQUIRE_POSE_VARIATION = os.getenv(
    "FACE_VERIFY_REQUIRE_POSE_VARIATION",
    "true" if VERIFY_DEFAULT_REQUIRE_POSE_VARIATION else "false",
).lower() not in {"0", "false", "no"}
VERIFY_MIN_YAW_VARIATION = float(os.getenv("FACE_VERIFY_MIN_YAW_VARIATION", str(VERIFY_DEFAULT_MIN_YAW_VARIATION)))


_analyzer = None
_fast_analyzer = None
_analyzer_error = None
_fast_analyzer_error = None
_analyze_cache: dict[str, tuple[float, dict[str, Any]]] = {}
_analyzer_lock = threading.Lock()
_fast_analyzer_lock = threading.Lock()


class EnrollRequest(BaseModel):
    images: list[str] = Field(..., min_length=1)

    @field_validator("images")
    @classmethod
    def validate_images(cls, images: list[str]) -> list[str]:
        cleaned = [item.strip() for item in images if isinstance(item, str) and item.strip()]
        if not cleaned:
            raise ValueError("At least one image is required.")
        return cleaned


class VerifyRequest(BaseModel):
    template: dict[str, Any] | str
    images: list[str] = Field(..., min_length=1)

    @field_validator("images")
    @classmethod
    def validate_images(cls, images: list[str]) -> list[str]:
        cleaned = [item.strip() for item in images if isinstance(item, str) and item.strip()]
        if not cleaned:
            raise ValueError("At least one image is required.")
        return cleaned


class LegacyTemplateRequest(BaseModel):
    image: str = Field(..., min_length=10)


class LegacyVerifyRequest(BaseModel):
    template: dict[str, Any] | str
    image: str = Field(..., min_length=10)


class AnalyzeRequest(BaseModel):
    image: str = Field(..., min_length=10)
    mode: str | None = Field(default=None)
    include_embedding: bool = False
    max_faces: int = Field(default=1, ge=1, le=12)

    @field_validator("mode")
    @classmethod
    def validate_mode(cls, value: str | None) -> str | None:
        if value is None:
            return None
        normalized = value.strip().lower()
        if normalized == "":
            return None
        if normalized not in {"enroll", "verify"}:
            raise ValueError("mode must be enroll or verify.")
        return normalized


@app.on_event("startup")
def preload_analyzers() -> None:
    if not PRELOAD_ON_START:
        return

    # Warm analyzers asynchronously so the API can become reachable immediately.
    # This avoids startup timeouts causing "service not reachable" on slow machines.
    threading.Thread(target=_preload_worker, daemon=True).start()


def _preload_worker() -> None:
    try:
        # Warm fast analyzer first so live guidance becomes responsive quickly.
        get_fast_analyzer()
        if PRELOAD_FULL_ON_START:
            get_analyzer()
    except Exception as exc:
        global _analyzer_error
        _analyzer_error = str(exc)


def ensure_insightface_imported() -> None:
    global FaceAnalysis, INSIGHTFACE_IMPORT_ERROR, _insightface_import_attempted

    if _insightface_import_attempted:
        if FaceAnalysis is None:
            raise RuntimeError(
                "InsightFace import failed. Install requirements first. "
                f"Error: {INSIGHTFACE_IMPORT_ERROR}"
            )
        return

    try:
        from insightface.app import FaceAnalysis as _FaceAnalysis
    except Exception as exc:  # pragma: no cover - import-time failure handling
        FaceAnalysis = None
        INSIGHTFACE_IMPORT_ERROR = str(exc)
        _insightface_import_attempted = True
        raise RuntimeError(
            "InsightFace import failed. Install requirements first. "
            f"Error: {INSIGHTFACE_IMPORT_ERROR}"
        ) from exc

    FaceAnalysis = _FaceAnalysis
    INSIGHTFACE_IMPORT_ERROR = ""
    _insightface_import_attempted = True


def get_analyzer() -> Any:
    global _analyzer, _analyzer_error

    if _analyzer is not None:
        return _analyzer

    with _analyzer_lock:
        if _analyzer is not None:
            return _analyzer

        ensure_insightface_imported()

        try:
            analyzer = FaceAnalysis(name=MODEL_NAME, root=INSIGHTFACE_ROOT, providers=PROVIDERS)
            analyzer.prepare(ctx_id=CTX_ID, det_size=(DET_SIZE, DET_SIZE))
        except Exception as exc:  # pragma: no cover - runtime init failure
            _analyzer_error = str(exc)
            raise RuntimeError(f"InsightFace initialization failed: {exc}") from exc

        _analyzer = analyzer
        _analyzer_error = None
        return _analyzer


def get_fast_analyzer() -> Any:
    global _fast_analyzer, _fast_analyzer_error

    if _fast_analyzer is not None:
        return _fast_analyzer

    with _fast_analyzer_lock:
        if _fast_analyzer is not None:
            return _fast_analyzer

        ensure_insightface_imported()

        # Fast-path analyzer for live guidance: detection + landmarks/pose only.
        allowed_modules = ["detection", "landmark_3d_68"]
        try:
            analyzer = FaceAnalysis(
                name=MODEL_NAME,
                root=INSIGHTFACE_ROOT,
                providers=PROVIDERS,
                allowed_modules=allowed_modules,
            )
            analyzer.prepare(ctx_id=CTX_ID, det_size=(FAST_DET_SIZE, FAST_DET_SIZE))
            _fast_analyzer = analyzer
            _fast_analyzer_error = None
            return _fast_analyzer
        except Exception as exc:  # pragma: no cover - runtime init failure
            # Fallback to full analyzer if fast module set is unavailable.
            _fast_analyzer_error = str(exc)
            return get_analyzer()


def decode_base64_image(payload: str) -> np.ndarray:
    raw = payload.strip()
    if not raw:
        raise ValueError("Empty image payload")

    if raw.startswith("data:image/"):
        comma_index = raw.find(",")
        if comma_index == -1:
            raise ValueError("Invalid data URL")
        raw = raw[comma_index + 1 :]

    try:
        binary = base64.b64decode(raw, validate=True)
    except Exception as exc:
        raise ValueError("Invalid base64 image payload") from exc

    image = cv2.imdecode(np.frombuffer(binary, dtype=np.uint8), cv2.IMREAD_COLOR)
    if image is None:
        raise ValueError("Could not decode image bytes")

    return image


def normalize_embedding(vector: np.ndarray) -> np.ndarray:
    vec = np.asarray(vector, dtype=np.float32)
    norm = np.linalg.norm(vec)
    if norm == 0:
        raise ValueError("Zero-length embedding vector")
    return vec / norm


def best_face_from_analyzer(analyzer: Any, image: np.ndarray) -> Any:
    faces = analyzer.get(image)
    if not faces:
        raise ValueError("No face detected")

    return sort_faces(faces)[0]


def sort_faces(faces: list[Any]) -> list[Any]:
    def score(face: Any) -> float:
        bbox = getattr(face, "bbox", None)
        det_score = float(getattr(face, "det_score", 0.0))
        if bbox is None or len(bbox) != 4:
            return det_score
        x1, y1, x2, y2 = bbox
        area = max(0.0, float(x2 - x1)) * max(0.0, float(y2 - y1))
        return area * max(0.01, det_score)

    return sorted(faces, key=score, reverse=True)


def best_face(image: np.ndarray) -> Any:
    analyzer = get_analyzer()
    return best_face_from_analyzer(analyzer, image)


def parse_pose(face: Any) -> dict[str, float] | None:
    pose = getattr(face, "pose", None)
    if pose is None:
        return None

    try:
        arr = np.asarray(pose, dtype=np.float32).flatten()
    except Exception:
        return None

    if arr.size < 3:
        return None

    return {
        "pitch": float(arr[0]),
        "yaw": float(arr[1]),
        "roll": float(arr[2]),
    }


def extract_face_data(
    image_payload: str,
    include_quality: bool = False,
    *,
    glasses_threshold: float | None = None,
    block_glasses: bool | None = None,
    quality_context: str = "enroll",
) -> dict[str, Any]:
    image = decode_base64_image(image_payload)
    image = downscale_for_match(image)
    face = best_face(image)

    embedding = getattr(face, "embedding", None)
    if embedding is None:
        raise ValueError("Model did not return an embedding.")

    vector = normalize_embedding(np.asarray(embedding, dtype=np.float32))
    pose = parse_pose(face)
    det_score = float(getattr(face, "det_score", 0.0))

    payload = {
        "embedding": vector.tolist(),
        "pose": pose,
        "det_score": det_score,
    }

    if include_quality:
        bbox = getattr(face, "bbox", None)
        bbox_payload: list[float] | None = None
        if bbox is not None and len(bbox) == 4:
            bbox_payload = [float(bbox[0]), float(bbox[1]), float(bbox[2]), float(bbox[3])]
        payload["quality"] = analyze_face_quality(
            face,
            image,
            bbox_payload,
            glasses_threshold=glasses_threshold,
            block_glasses=block_glasses,
            context=quality_context,
        )

    return payload


def downscale_for_analysis(image: np.ndarray) -> np.ndarray:
    if ANALYZE_MAX_EDGE <= 0:
        return image

    height, width = image.shape[:2]
    longest_edge = max(height, width)
    if longest_edge <= ANALYZE_MAX_EDGE:
        return image

    scale = ANALYZE_MAX_EDGE / float(longest_edge)
    target_width = max(1, int(width * scale))
    target_height = max(1, int(height * scale))
    return cv2.resize(image, (target_width, target_height), interpolation=cv2.INTER_AREA)


def downscale_for_match(image: np.ndarray) -> np.ndarray:
    if MATCH_MAX_EDGE <= 0:
        return image

    height, width = image.shape[:2]
    longest_edge = max(height, width)
    if longest_edge <= MATCH_MAX_EDGE:
        return image

    scale = MATCH_MAX_EDGE / float(longest_edge)
    target_width = max(1, int(width * scale))
    target_height = max(1, int(height * scale))
    return cv2.resize(image, (target_width, target_height), interpolation=cv2.INTER_AREA)


def cache_key_from_payload(image_payload: str, mode: str | None = None) -> str:
    raw = image_payload.strip()
    if raw.startswith("data:image/"):
        comma_index = raw.find(",")
        if comma_index != -1:
            raw = raw[comma_index + 1 :]
    mode_key = (mode or "enroll").strip().lower()
    return hashlib.sha1(f"{mode_key}:{raw}".encode("utf-8")).hexdigest()


def get_cached_analysis(key: str) -> dict[str, Any] | None:
    item = _analyze_cache.get(key)
    if item is None:
        return None

    stored_at, payload = item
    if time() - stored_at > ANALYZE_CACHE_TTL_SECONDS:
        _analyze_cache.pop(key, None)
        return None

    return payload


def put_cached_analysis(key: str, payload: dict[str, Any]) -> None:
    _analyze_cache[key] = (time(), payload)

    if len(_analyze_cache) <= ANALYZE_CACHE_MAX_ITEMS:
        return

    # Drop stale entries first, then oldest by insertion fallback.
    now_ts = time()
    stale_keys = [k for k, (ts, _) in _analyze_cache.items() if now_ts - ts > ANALYZE_CACHE_TTL_SECONDS]
    for stale_key in stale_keys:
        _analyze_cache.pop(stale_key, None)

    while len(_analyze_cache) > ANALYZE_CACHE_MAX_ITEMS:
        first_key = next(iter(_analyze_cache))
        _analyze_cache.pop(first_key, None)


def extract_kps_2d(face: Any) -> np.ndarray | None:
    points = getattr(face, "kps", None)
    if points is None:
        return None

    arr = np.asarray(points, dtype=np.float32)
    if arr.ndim != 2 or arr.shape[0] < 5 or arr.shape[1] < 2:
        return None

    return arr[:5, :2]


def extract_landmarks_2d(face: Any) -> np.ndarray | None:
    for attr in ("landmark_3d_68", "landmark_2d_106"):
        points = getattr(face, attr, None)
        if points is None:
            continue

        arr = np.asarray(points, dtype=np.float32)
        if arr.ndim != 2 or arr.shape[0] < 5 or arr.shape[1] < 2:
            continue

        return arr[:, :2]

    return None


def point_visible(pt: np.ndarray, width: int, height: int, margin: float) -> bool:
    x = float(pt[0])
    y = float(pt[1])
    return margin <= x <= (width - margin) and margin <= y <= (height - margin)


def analyze_glasses(
    gray: np.ndarray,
    left_eye: np.ndarray,
    right_eye: np.ndarray,
    score_threshold: float,
) -> tuple[bool, float]:
    if not ANALYZE_ENABLE_GLASSES_DETECTION:
        return False, 0.0

    eye_distance = float(np.linalg.norm(left_eye - right_eye))
    if eye_distance < 4.0:
        return False, 0.0

    roi_half = max(6, int(eye_distance * 0.22))
    h, w = gray.shape[:2]
    boxes: list[tuple[int, int, int, int]] = []
    for eye in (left_eye, right_eye):
        ex = int(eye[0])
        ey = int(eye[1])
        x1 = max(0, ex - roi_half)
        x2 = min(w, ex + roi_half)
        y1 = max(0, ey - roi_half)
        y2 = min(h, ey + roi_half)
        if (x2 - x1) < 4 or (y2 - y1) < 4:
            continue
        boxes.append((x1, y1, x2, y2))

    if len(boxes) != 2:
        return False, 0.0

    eye_scores: list[float] = []
    for x1, y1, x2, y2 in boxes:
        roi = gray[y1:y2, x1:x2]
        if roi.size == 0:
            continue

        edges = cv2.Canny(roi, 70, 160)
        edge_density = float(np.mean(edges > 0))
        dark_ratio = float(np.mean(roi < 55))
        highlight_ratio = float(np.mean(roi > 235))
        # Eye-local signature of glasses frame/reflections.
        score = (edge_density * 1.55) + (dark_ratio * 0.45) + (highlight_ratio * 0.55)
        eye_scores.append(score)

    if not eye_scores:
        return False, 0.0

    eye_score = float(np.mean(eye_scores))

    # Bridge cue between the eyes lowers false positives from eyelashes/shadows.
    mid_x = int((float(left_eye[0]) + float(right_eye[0])) * 0.5)
    mid_y = int((float(left_eye[1]) + float(right_eye[1])) * 0.5)
    bridge_half_w = max(3, int(eye_distance * 0.18))
    bridge_half_h = max(2, int(eye_distance * 0.10))
    bx1 = max(0, mid_x - bridge_half_w)
    bx2 = min(w, mid_x + bridge_half_w)
    by1 = max(0, mid_y - bridge_half_h)
    by2 = min(h, mid_y + bridge_half_h)

    bridge_score = 0.0
    if (bx2 - bx1) >= 4 and (by2 - by1) >= 4:
        bridge = gray[by1:by2, bx1:bx2]
        if bridge.size > 0:
            b_edges = cv2.Canny(bridge, 70, 160)
            b_edge_density = float(np.mean(b_edges > 0))
            b_dark_ratio = float(np.mean(bridge < 55))
            b_highlight_ratio = float(np.mean(bridge > 235))
            bridge_score = (b_edge_density * 2.0) + (b_dark_ratio * 0.5) + (b_highlight_ratio * 0.25)

    final_score = (eye_score * 0.75) + (bridge_score * 0.25)
    glasses_detected = final_score >= score_threshold and eye_score >= 0.62
    return glasses_detected, final_score


def analyze_face_quality(
    face: Any,
    image: np.ndarray,
    bbox: list[float] | None,
    *,
    glasses_threshold: float | None = None,
    block_glasses: bool | None = None,
    context: str = "enroll",
) -> dict[str, Any]:
    if glasses_threshold is None:
        glasses_threshold = GLASSES_SCORE_THRESHOLD_ENROLL
    if block_glasses is None:
        block_glasses = FACE_BLOCK_GLASSES

    is_verify_context = context == "verify"
    min_sharpness = ANALYZE_MIN_SHARPNESS_VERIFY if is_verify_context else ANALYZE_MIN_SHARPNESS
    min_eye_distance_ratio = (
        ANALYZE_MIN_EYE_DISTANCE_RATIO_VERIFY if is_verify_context else ANALYZE_MIN_EYE_DISTANCE_RATIO
    )
    min_face_area_ratio = (
        ANALYZE_MIN_FACE_AREA_RATIO_VERIFY if is_verify_context else ANALYZE_MIN_FACE_AREA_RATIO
    )
    max_center_offset_ratio = (
        ANALYZE_MAX_CENTER_OFFSET_RATIO_VERIFY if is_verify_context else ANALYZE_MAX_CENTER_OFFSET_RATIO
    )
    max_roll_abs = ANALYZE_MAX_ROLL_ABS_VERIFY if is_verify_context else ANALYZE_MAX_ROLL_ABS

    height, width = image.shape[:2]
    margin = float(max(2, ANALYZE_EDGE_MARGIN_PX))
    kps = extract_kps_2d(face)
    landmarks = extract_landmarks_2d(face)

    left_eye = right_eye = nose = mouth = None
    if landmarks is not None and landmarks.shape[0] >= 68:
        left_eye = np.mean(landmarks[36:42, :2], axis=0)
        right_eye = np.mean(landmarks[42:48, :2], axis=0)
        nose = landmarks[30, :2]
        mouth = np.mean(landmarks[48:68, :2], axis=0)
    elif kps is not None and kps.shape[0] >= 5:
        left_eye = kps[0, :2]
        right_eye = kps[1, :2]
        nose = kps[2, :2]
        mouth = np.mean(kps[3:5, :2], axis=0)

    eyes_visible = bool(
        left_eye is not None
        and right_eye is not None
        and point_visible(left_eye, width, height, margin)
        and point_visible(right_eye, width, height, margin)
    )
    nose_visible = bool(nose is not None and point_visible(nose, width, height, margin))
    mouth_visible = bool(mouth is not None and point_visible(mouth, width, height, margin))

    eval_bbox = bbox
    if eval_bbox is None or len(eval_bbox) != 4:
        points_for_box = landmarks if landmarks is not None else kps
        if points_for_box is not None and points_for_box.shape[0] >= 3:
            px1 = float(np.min(points_for_box[:, 0]))
            py1 = float(np.min(points_for_box[:, 1]))
            px2 = float(np.max(points_for_box[:, 0]))
            py2 = float(np.max(points_for_box[:, 1]))
            pad = max(2.0, max(px2 - px1, py2 - py1) * 0.18)
            eval_bbox = [
                max(0.0, px1 - pad),
                max(0.0, py1 - pad),
                min(float(width - 1), px2 + pad),
                min(float(height - 1), py2 + pad),
            ]

    touches_edge = False
    face_width = 0.0
    face_height = 0.0
    face_area_ratio = 0.0
    center_offset_x_ratio = 1.0
    center_offset_y_ratio = 1.0
    if eval_bbox is not None and len(eval_bbox) == 4:
        x1, y1, x2, y2 = eval_bbox
        touches_edge = (
            x1 <= margin
            or y1 <= margin
            or x2 >= (width - margin)
            or y2 >= (height - margin)
        )
        face_width = max(1.0, float(x2 - x1))
        face_height = max(1.0, float(y2 - y1))
        frame_area = float(max(1, width * height))
        face_area_ratio = float((face_width * face_height) / frame_area)
        center_x = float((x1 + x2) * 0.5)
        center_y = float((y1 + y2) * 0.5)
        center_offset_x_ratio = abs((center_x / float(max(1, width))) - 0.5)
        center_offset_y_ratio = abs((center_y / float(max(1, height))) - 0.5)

    eye_distance_ok = False
    if left_eye is not None and right_eye is not None:
        eye_distance = float(np.linalg.norm(left_eye - right_eye))
        if face_width > 1.0:
            eye_distance_ok = (eye_distance / face_width) >= min_eye_distance_ratio
        else:
            min_eye_distance_px = (
                ANALYZE_MIN_EYE_DISTANCE_PX_VERIFY if is_verify_context else ANALYZE_MIN_EYE_DISTANCE_PX
            )
            eye_distance_ok = eye_distance >= min_eye_distance_px

    face_area_ok = face_area_ratio >= min_face_area_ratio
    proximity_ok = eye_distance_ok or face_area_ok
    centered_ok = (
        center_offset_x_ratio <= max_center_offset_ratio
        and center_offset_y_ratio <= max_center_offset_ratio
    )

    pose = parse_pose(face)
    roll_abs = abs(float((pose or {}).get("roll", 0.0)))
    roll_ok = roll_abs <= max_roll_abs

    gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)
    if eval_bbox is not None and len(eval_bbox) == 4:
        x1, y1, x2, y2 = [int(max(0, v)) for v in eval_bbox]
        x1 = min(x1, width - 1)
        y1 = min(y1, height - 1)
        x2 = min(max(x2, x1 + 1), width)
        y2 = min(max(y2, y1 + 1), height)
        roi = gray[y1:y2, x1:x2]
    else:
        roi = gray

    sharpness = float(cv2.Laplacian(roi, cv2.CV_64F).var()) if roi.size > 0 else 0.0
    sharp_enough = sharpness >= min_sharpness

    glasses_detected = False
    glasses_score = 0.0
    if left_eye is not None and right_eye is not None:
        glasses_detected, glasses_score = analyze_glasses(gray, left_eye, right_eye, glasses_threshold)

    full_face_visible = (
        eyes_visible
        and nose_visible
        and mouth_visible
        and not touches_edge
        and proximity_ok
        and centered_ok
        and roll_ok
    )
    ready_for_capture = full_face_visible and sharp_enough and (not block_glasses or not glasses_detected)

    reasons: list[str] = []
    if not eyes_visible:
        reasons.append("eyes_not_clear")
    if not nose_visible:
        reasons.append("nose_not_clear")
    if not mouth_visible:
        reasons.append("mouth_not_clear")
    if touches_edge:
        reasons.append("face_cutoff")
    if not proximity_ok:
        reasons.append("face_too_small")
    if not centered_ok:
        reasons.append("face_not_centered")
    if not roll_ok:
        reasons.append("face_tilted")
    if not sharp_enough:
        reasons.append("blurry_face")
    if block_glasses and glasses_detected:
        reasons.append("glasses_detected")

    glasses_message = "Glasses detected. Remove glasses for enrollment."
    if context == "verify":
        glasses_message = "Glasses detected. Remove glasses for verification."

    message_map = {
        "eyes_not_clear": "Keep both eyes fully visible and facing camera.",
        "nose_not_clear": "Show your full nose clearly in the frame.",
        "mouth_not_clear": "Show your full mouth clearly in the frame.",
        "face_cutoff": "Show your full face inside the circle (not cut off).",
        "face_too_small": "Move closer so eyes, nose, and mouth are clear.",
        "face_not_centered": "Center your face fully inside the circle.",
        "face_tilted": "Hold your head upright and look straight at the camera.",
        "blurry_face": "Hold still for a sharper capture.",
        "glasses_detected": glasses_message,
    }
    message = message_map[reasons[0]] if reasons else "Face quality is good."

    return {
        "ready_for_capture": bool(ready_for_capture),
        "full_face_visible": bool(full_face_visible),
        "eyes_visible": bool(eyes_visible),
        "nose_visible": bool(nose_visible),
        "mouth_visible": bool(mouth_visible),
        "sharpness": round(sharpness, 2),
        "sharp_enough": bool(sharp_enough),
        "face_area_ratio": round(face_area_ratio, 4),
        "center_offset_x_ratio": round(center_offset_x_ratio, 4),
        "center_offset_y_ratio": round(center_offset_y_ratio, 4),
        "roll_abs": round(roll_abs, 2),
        "glasses_detected": bool(glasses_detected),
        "glasses_score": round(glasses_score, 4),
        "blocking_reasons": reasons,
        "message": message,
    }


def has_pose_coverage(face_data: list[dict[str, Any]]) -> dict[str, bool]:
    poses = [item.get("pose") for item in face_data if isinstance(item.get("pose"), dict)]

    center = any(abs(float(pose.get("yaw", 0.0))) <= YAW_CENTER_ABS_MAX for pose in poses)
    left = any(float(pose.get("yaw", 0.0)) <= YAW_LEFT_MAX for pose in poses)
    right = any(float(pose.get("yaw", 0.0)) >= YAW_RIGHT_MIN for pose in poses)

    return {"center": center, "left": left, "right": right}


def ensure_pose_coverage(face_data: list[dict[str, Any]]) -> None:
    if not REQUIRE_POSE_COVERAGE:
        return

    coverage = has_pose_coverage(face_data)
    if not all(coverage.values()):
        raise ValueError(
            "Insufficient pose coverage. Capture clear center, left, and right head angles."
        )


def parse_template(raw_template: dict[str, Any] | str) -> dict[str, Any]:
    if isinstance(raw_template, dict):
        return raw_template

    try:
        decoded = json.loads(raw_template)
    except Exception as exc:
        raise ValueError("Invalid template format; expected JSON template.") from exc

    if not isinstance(decoded, dict):
        raise ValueError("Template payload is not an object.")

    return decoded


def ensure_enrolled_vectors(template: dict[str, Any]) -> np.ndarray:
    vectors = template.get("embeddings")
    if not isinstance(vectors, list) or not vectors:
        raise ValueError("Template has no embeddings.")

    arr = np.asarray(vectors, dtype=np.float32)
    if arr.ndim != 2:
        raise ValueError("Template embeddings must be a 2D array.")

    norms = np.linalg.norm(arr, axis=1, keepdims=True)
    norms[norms == 0] = 1e-9
    return arr / norms


def similarity_scores(
    enrolled_vectors: np.ndarray,
    probe_vectors: np.ndarray,
) -> tuple[list[float], float]:
    # cosine similarity for normalized vectors
    matrix = probe_vectors @ enrolled_vectors.T
    per_probe_best = matrix.max(axis=1)
    best_score = float(np.max(per_probe_best))
    return per_probe_best.astype(float).tolist(), best_score


def best_score_for_probe(enrolled_vectors: np.ndarray, probe_vector: np.ndarray) -> float:
    vector = np.asarray(probe_vector, dtype=np.float32).flatten()
    norm = np.linalg.norm(vector)
    if norm == 0:
        raise ValueError("Zero-length probe embedding.")
    vector = vector / norm

    scores = vector @ enrolled_vectors.T
    return float(np.max(scores))


@app.get("/health")
def health() -> dict[str, Any]:
    ready = (
        _analyzer is not None
        and _fast_analyzer is not None
        and _analyzer_error is None
        and _fast_analyzer_error is None
    )
    warming = PRELOAD_ON_START and not ready and _analyzer_error is None
    error = _analyzer_error

    return {
        "status": "ok" if ready else ("warming" if warming else "degraded"),
        "ready": ready,
        "warming": warming,
        "error": error,
        "fast_analyzer_error": _fast_analyzer_error,
        "engine": "insightface",
        "model": MODEL_NAME,
        "providers": PROVIDERS,
        "det_size": DET_SIZE,
        "fast_det_size": FAST_DET_SIZE,
        "match_max_edge": MATCH_MAX_EDGE,
        "analyze_min_sharpness": ANALYZE_MIN_SHARPNESS,
        "analyze_min_sharpness_verify": ANALYZE_MIN_SHARPNESS_VERIFY,
        "analyze_min_eye_distance_ratio": ANALYZE_MIN_EYE_DISTANCE_RATIO,
        "analyze_min_eye_distance_ratio_verify": ANALYZE_MIN_EYE_DISTANCE_RATIO_VERIFY,
        "analyze_min_eye_distance_px": ANALYZE_MIN_EYE_DISTANCE_PX,
        "analyze_min_eye_distance_px_verify": ANALYZE_MIN_EYE_DISTANCE_PX_VERIFY,
        "analyze_min_face_area_ratio": ANALYZE_MIN_FACE_AREA_RATIO,
        "analyze_min_face_area_ratio_verify": ANALYZE_MIN_FACE_AREA_RATIO_VERIFY,
        "analyze_max_center_offset_ratio": ANALYZE_MAX_CENTER_OFFSET_RATIO,
        "analyze_max_center_offset_ratio_verify": ANALYZE_MAX_CENTER_OFFSET_RATIO_VERIFY,
        "analyze_max_roll_abs": ANALYZE_MAX_ROLL_ABS,
        "analyze_max_roll_abs_verify": ANALYZE_MAX_ROLL_ABS_VERIFY,
        "analyze_glasses_detection": ANALYZE_ENABLE_GLASSES_DETECTION,
        "block_glasses": FACE_BLOCK_GLASSES,
        "glasses_score_threshold": GLASSES_SCORE_THRESHOLD_ENROLL,
        "glasses_score_threshold_enroll": GLASSES_SCORE_THRESHOLD_ENROLL,
        "glasses_score_threshold_verify": GLASSES_SCORE_THRESHOLD_VERIFY,
        "verify_mode": VERIFY_MODE,
        "verify_glasses_required_hits": VERIFY_GLASSES_REQUIRED_HITS,
        "verify_min_det_score": VERIFY_MIN_DET_SCORE,
        "verify_require_ready_capture": VERIFY_REQUIRE_READY_CAPTURE,
        "verify_require_pose_variation": VERIFY_REQUIRE_POSE_VARIATION,
        "verify_min_yaw_variation": VERIFY_MIN_YAW_VARIATION,
        "match_threshold": MATCH_THRESHOLD,
    }


@app.post("/analyze")
def analyze(payload: AnalyzeRequest) -> dict[str, Any]:
    started_at = perf_counter()
    mode = payload.mode or "enroll"
    glasses_threshold = (
        GLASSES_SCORE_THRESHOLD_VERIFY if mode == "verify" else GLASSES_SCORE_THRESHOLD_ENROLL
    )
    cache_key = cache_key_from_payload(
        payload.image,
        f"{mode}:{int(payload.include_embedding)}:{payload.max_faces}",
    )
    cached = get_cached_analysis(cache_key)
    if cached is not None and (not payload.include_embedding or "embedding" in cached):
        return {
            **cached,
            "cached": True,
        }

    try:
        image = decode_base64_image(payload.image)
        image = downscale_for_analysis(image)
        analyzer = get_analyzer() if payload.include_embedding else get_fast_analyzer()
        detected_faces = analyzer.get(image)
        if not detected_faces:
            raise ValueError("No face detected")
        min_det_score = VERIFY_MIN_DET_SCORE if mode == "verify" else 0.0
        faces = [
            face
            for face in sort_faces(detected_faces)
            if float(getattr(face, "det_score", 0.0)) >= min_det_score
        ][: payload.max_faces]
        if not faces:
            raise ValueError("No face detected")
        face = faces[0]
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"Analyze failed: {exc}") from exc

    face_payloads: list[dict[str, Any]] = []
    for index, item in enumerate(faces):
        item_bbox = getattr(item, "bbox", None)
        item_bbox_payload: list[float] | None = None
        if item_bbox is not None and len(item_bbox) == 4:
            item_bbox_payload = [
                float(item_bbox[0]),
                float(item_bbox[1]),
                float(item_bbox[2]),
                float(item_bbox[3]),
            ]

        item_quality = analyze_face_quality(
            item,
            image,
            item_bbox_payload,
            glasses_threshold=glasses_threshold,
            block_glasses=FACE_BLOCK_GLASSES,
            context=mode,
        )

        item_payload: dict[str, Any] = {
            "index": index,
            "pose": parse_pose(item),
            "det_score": float(getattr(item, "det_score", 0.0)),
            "bbox": item_bbox_payload,
            "quality": item_quality,
            "message": item_quality.get("message"),
        }

        if payload.include_embedding:
            embedding = getattr(item, "embedding", None)
            item_payload["embedding"] = (
                normalize_embedding(np.asarray(embedding, dtype=np.float32)).astype(float).tolist()
                if embedding is not None
                else None
            )

        face_payloads.append(item_payload)

    first_face = face_payloads[0]

    elapsed_ms = round((perf_counter() - started_at) * 1000, 2)
    response = {
        "pose": first_face.get("pose"),
        "det_score": first_face.get("det_score"),
        "bbox": first_face.get("bbox"),
        "mode": mode,
        "quality": first_face.get("quality"),
        "message": first_face.get("message"),
        "image_size": {
            "width": int(image.shape[1]),
            "height": int(image.shape[0]),
        },
        "faces": face_payloads,
        "face_count": len(face_payloads),
        "processing_ms": elapsed_ms,
        "cached": False,
    }

    if payload.include_embedding:
        response["embedding"] = first_face.get("embedding")

    put_cached_analysis(cache_key, response)
    return response


@app.post("/enroll")
def enroll(payload: EnrollRequest) -> dict[str, Any]:
    if len(payload.images) < MIN_ENROLL_IMAGES:
        raise HTTPException(
            status_code=422,
            detail=f"At least {MIN_ENROLL_IMAGES} enrollment captures are required.",
        )

    try:
        face_data = [extract_face_data(image_payload) for image_payload in payload.images]
        ensure_pose_coverage(face_data)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"Enrollment failed: {exc}") from exc

    template = {
        "version": "insightface-v1",
        "model": MODEL_NAME,
        "threshold": MATCH_THRESHOLD,
        "created_at": datetime.now(timezone.utc).isoformat(),
        "embeddings": [item["embedding"] for item in face_data],
        "poses": [item["pose"] for item in face_data],
        "det_scores": [item["det_score"] for item in face_data],
    }

    pose_coverage = has_pose_coverage(face_data)
    return {
        "template": template,
        "captures": len(face_data),
        "pose_coverage": pose_coverage,
    }


@app.post("/verify")
def verify(payload: VerifyRequest) -> dict[str, Any]:
    if len(payload.images) < MIN_VERIFY_IMAGES:
        raise HTTPException(
            status_code=422,
            detail=f"At least {MIN_VERIFY_IMAGES} verification captures are required.",
        )

    try:
        template = parse_template(payload.template)
        enrolled_vectors = ensure_enrolled_vectors(template)
        per_probe_scores: list[float] = []
        probe_data: list[dict[str, Any]] = []
        strong_matches = 0
        best_score = -1.0
        glasses_detected_hits = 0
        rejected_low_quality = 0
        rejected_low_det = 0

        for image_payload in payload.images:
            item = extract_face_data(
                image_payload,
                include_quality=True,
                glasses_threshold=GLASSES_SCORE_THRESHOLD_VERIFY,
                block_glasses=FACE_BLOCK_GLASSES,
                quality_context="verify",
            )
            quality = item.get("quality")
            det_score = float(item.get("det_score", 0.0))
            if det_score < VERIFY_MIN_DET_SCORE:
                rejected_low_det += 1
                continue

            if VERIFY_REQUIRE_READY_CAPTURE:
                if not isinstance(quality, dict) or not bool(quality.get("ready_for_capture")):
                    rejected_low_quality += 1
                    continue

            probe_data.append(item)
            if (
                FACE_BLOCK_GLASSES
                and isinstance(quality, dict)
                and bool(quality.get("glasses_detected"))
            ):
                glasses_detected_hits += 1

            score = best_score_for_probe(
                enrolled_vectors,
                np.asarray(item["embedding"], dtype=np.float32),
            )
            per_probe_scores.append(score)

            if score >= MATCH_THRESHOLD:
                strong_matches += 1
            if score > best_score:
                best_score = score

            required_matches = max(1, min(REQUIRED_STRONG_MATCHES, len(per_probe_scores)))
            # Fast path: stop as soon as we have enough strong matches.
            if (
                not REQUIRE_POSE_COVERAGE
                and len(per_probe_scores) >= MIN_VERIFY_IMAGES
                and strong_matches >= required_matches
                and best_score >= MATCH_THRESHOLD
            ):
                break

        if len(per_probe_scores) < MIN_VERIFY_IMAGES:
            if rejected_low_quality > 0:
                raise ValueError(
                    "Verification requires clear full-face captures (eyes, nose, mouth, centered, not cropped)."
                )
            if rejected_low_det > 0:
                raise ValueError("Face detection confidence was too low. Improve lighting and look straight.")
            raise ValueError("Not enough valid verification captures were produced. Keep full face visible and retry.")

        if FACE_BLOCK_GLASSES and glasses_detected_hits >= VERIFY_GLASSES_REQUIRED_HITS:
            raise ValueError("Glasses detected during verification. Remove glasses and retry.")

        if VERIFY_REQUIRE_POSE_VARIATION:
            yaws = [
                float((item.get("pose") or {}).get("yaw", 0.0))
                for item in probe_data
                if isinstance(item.get("pose"), dict)
            ]
            if len(yaws) >= 2 and (max(yaws) - min(yaws)) < VERIFY_MIN_YAW_VARIATION:
                raise ValueError("Move your head slightly while verifying to confirm a live capture.")

        required_matches = max(1, min(REQUIRED_STRONG_MATCHES, len(per_probe_scores)))
        ensure_pose_coverage(probe_data)
        pose_coverage = has_pose_coverage(probe_data)
        matched = best_score >= MATCH_THRESHOLD and strong_matches >= required_matches
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"Verification failed: {exc}") from exc

    return {
        "matched": bool(matched),
        "score": float(best_score),
        "threshold": MATCH_THRESHOLD,
        "per_probe_scores": per_probe_scores,
        "strong_matches": strong_matches,
        "required_strong_matches": required_matches,
        "processed_images": len(per_probe_scores),
        "glasses_detected_hits": glasses_detected_hits,
        "verify_glasses_required_hits": VERIFY_GLASSES_REQUIRED_HITS,
        "pose_coverage": pose_coverage,
    }


# Backward compatibility with earlier single-image contract:
@app.post("/template")
def legacy_template(payload: LegacyTemplateRequest) -> dict[str, Any]:
    try:
        face_data = [extract_face_data(payload.image)]
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"Template generation failed: {exc}") from exc

    template = {
        "version": "insightface-v1",
        "model": MODEL_NAME,
        "threshold": MATCH_THRESHOLD,
        "created_at": datetime.now(timezone.utc).isoformat(),
        "embeddings": [face_data[0]["embedding"]],
        "poses": [face_data[0]["pose"]],
        "det_scores": [face_data[0]["det_score"]],
    }

    return {"template": template}


@app.post("/verify-single")
def legacy_verify_single(payload: LegacyVerifyRequest) -> dict[str, Any]:
    try:
        template = parse_template(payload.template)
        enrolled_vectors = ensure_enrolled_vectors(template)
        item = extract_face_data(
            payload.image,
            include_quality=True,
            glasses_threshold=GLASSES_SCORE_THRESHOLD_VERIFY,
            block_glasses=FACE_BLOCK_GLASSES,
            quality_context="verify",
        )
        quality = item.get("quality")
        det_score = float(item.get("det_score", 0.0))
        if det_score < VERIFY_MIN_DET_SCORE:
            raise ValueError("Face detection confidence was too low. Improve lighting and look straight.")

        if VERIFY_REQUIRE_READY_CAPTURE:
            if not isinstance(quality, dict) or not bool(quality.get("ready_for_capture")):
                raise ValueError(
                    "Verification requires a clear full-face capture (eyes, nose, mouth, centered, not cropped)."
                )

        if (
            FACE_BLOCK_GLASSES
            and isinstance(quality, dict)
            and bool(quality.get("glasses_detected"))
        ):
            raise ValueError("Glasses detected during verification. Remove glasses and retry.")

        score = best_score_for_probe(
            enrolled_vectors,
            np.asarray(item["embedding"], dtype=np.float32),
        )
        matched = score >= MATCH_THRESHOLD
        pose_coverage = has_pose_coverage([item])
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc
    except Exception as exc:
        raise HTTPException(status_code=500, detail=f"Single-frame verification failed: {exc}") from exc

    return {
        "matched": bool(matched),
        "score": float(score),
        "threshold": MATCH_THRESHOLD,
        "per_probe_scores": [float(score)],
        "strong_matches": 1 if matched else 0,
        "required_strong_matches": 1,
        "processed_images": 1,
        "glasses_detected_hits": (
            1
            if isinstance(quality, dict) and bool(quality.get("glasses_detected"))
            else 0
        ),
        "verify_glasses_required_hits": VERIFY_GLASSES_REQUIRED_HITS,
        "pose_coverage": pose_coverage,
    }





