@extends('layouts.app')

@section('content')
    <!-- <link rel="preconnect" href="https://fonts.bunny.net"> -->
    <!-- <link href="https://fonts.bunny.net/css?family=manrope:400,500,600,700,800" rel="stylesheet" /> -->

    <style>
        body { overflow: hidden; }
        main.container {
            max-width: none;
            margin: 0;
            padding: 0;
            min-height: 100svh;
        }
        main.container > .status {
            position: fixed;
            top: 1rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 50;
            width: min(92vw, 640px);
            margin: 0;
        }
        .live-ops {
            position: relative;
            width: 100vw;
            height: 100svh;
            overflow: hidden;
            background: #030609;
            color: #f7f9ff;
            font-family: "Manrope", "Segoe UI", system-ui, sans-serif;
        }
        .camera-stage,
        .live-video,
        .tracking-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }
        .live-video {
            object-fit: cover;
            transform: scaleX(-1);
            background: #030609;
        }
        .tracking-canvas {
            pointer-events: none;
            z-index: 4;
        }
        .camera-shade {
            position: absolute;
            inset: 0;
            z-index: 2;
            pointer-events: none;
            background:
                linear-gradient(180deg, rgba(3, 6, 9, .40), transparent 28%, transparent 70%, rgba(3, 6, 9, .58)),
                radial-gradient(circle at 50% 45%, transparent 0, transparent 34%, rgba(3, 6, 9, .22) 68%, rgba(3, 6, 9, .52) 100%);
        }
        .operator-hud {
            position: absolute;
            z-index: 8;
            top: clamp(.8rem, 2vw, 1.35rem);
            left: clamp(.8rem, 2vw, 1.35rem);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .55rem;
            max-width: calc(100vw - 2rem);
        }
        .brand-badge,
        .hud-chip,
        .stop-button {
            border: 1px solid rgba(214, 224, 244, .22);
            background: rgba(8, 14, 24, .62);
            color: #f7f9ff;
            backdrop-filter: blur(18px) saturate(160%);
            -webkit-backdrop-filter: blur(18px) saturate(160%);
            box-shadow: 0 14px 32px rgba(0, 0, 0, .20);
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            min-height: 2.35rem;
            border-radius: 999px;
            padding: .48rem .78rem;
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .04em;
        }
        .brand-dot {
            width: .56rem;
            height: .56rem;
            border-radius: 50%;
            background: linear-gradient(130deg, #2e58f4 0%, #5f7df4 58%, #e45d53 100%);
            box-shadow: 0 0 0 5px rgba(46, 88, 244, .16);
        }
        .hud-chip {
            min-height: 2.35rem;
            border-radius: 999px;
            padding: .5rem .78rem;
            font-size: .78rem;
            font-weight: 700;
            color: #dce7ff;
            white-space: nowrap;
        }
        .hud-chip.strong {
            color: #fff;
            background: rgba(16, 29, 50, .76);
        }
        .telemetry {
            position: absolute;
            z-index: 8;
            right: clamp(.8rem, 2vw, 1.35rem);
            bottom: clamp(.8rem, 2vw, 1.35rem);
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .5rem;
            max-width: calc(100vw - 2rem);
        }
        .start-panel {
            position: absolute;
            inset: 0;
            z-index: 12;
            display: grid;
            place-items: center;
            padding: 1rem;
            background:
                radial-gradient(38rem 30rem at 50% 45%, rgba(46, 88, 244, .16), transparent 62%),
                rgba(3, 6, 9, .78);
        }
        .start-panel[hidden] { display: none; }
        .start-card {
            width: min(92vw, 390px);
            border: 1px solid rgba(214, 224, 244, .20);
            border-radius: 1rem;
            background: rgba(12, 19, 32, .78);
            padding: 1rem;
            backdrop-filter: blur(18px) saturate(160%);
            -webkit-backdrop-filter: blur(18px) saturate(160%);
            text-align: center;
        }
        .start-card button {
            width: 100%;
            min-height: 48px;
            border: none;
            border-radius: .85rem;
            background: linear-gradient(120deg, #eef4ff 0%, #c9d8ff 100%);
            color: #071120;
            font-weight: 800;
            cursor: pointer;
        }
        .start-card p {
            margin: .75rem 0 0;
            color: #b9c8e4;
            font-size: .84rem;
        }
        .stop-button {
            position: absolute;
            z-index: 9;
            right: clamp(.8rem, 2vw, 1.35rem);
            top: clamp(.8rem, 2vw, 1.35rem);
            width: auto;
            border-radius: 999px;
            padding: .55rem .85rem;
            font-size: .78rem;
            font-weight: 800;
        }
        .stop-button[hidden] { display: none; }
        @media (max-width: 700px) {
            .operator-hud {
                right: .8rem;
            }
            .telemetry {
                left: .8rem;
                justify-content: flex-start;
            }
            .stop-button {
                top: auto;
                bottom: calc(1rem + 2.8rem);
            }
        }
    </style>

    <section class="live-ops" data-candidate-count="{{ $candidateCount }}">
        <div class="camera-stage">
            <video id="liveVideo" class="live-video" autoplay muted playsinline></video>
            <div class="camera-shade" aria-hidden="true"></div>
            <canvas id="overlayCanvas" class="tracking-canvas"></canvas>
        </div>

        <div class="operator-hud" aria-live="polite">
            <div class="brand-badge">
                <span class="brand-dot"></span>
                VISIORA ICIS
            </div>
            <div id="systemStatus" class="hud-chip strong">Camera standby</div>
        </div>

        <div class="telemetry" aria-live="polite">
            <span id="captureRate" class="hud-chip">24 FPS</span>
            <span id="bufferChip" class="hud-chip">Frames 0/24</span>
            <span id="trackingMode" class="hud-chip">Tracking standby</span>
            <span id="latencyChip" class="hud-chip">Sync idle</span>
        </div>

        <div id="startPanel" class="start-panel">
            <div class="start-card">
                <input type="text" id="cameraLocationInput" placeholder="Enter Camera Location (e.g. Main Gate)" style="width: 100%; margin-bottom: 1rem; padding: 0.75rem; border: none; border-radius: 0.5rem; background: rgba(255,255,255,0.1); color: white; font-family: inherit;">
                <button type="button" id="startBtn">Start Camera</button>
                <p id="startHint">Camera permission is required.</p>
            </div>
        </div>

        <button type="button" id="stopBtn" class="stop-button" hidden>Stop</button>
        <canvas id="captureCanvas" width="640" height="360" hidden></canvas>
    </section>

    <script>
    (() => {
        const TARGET_FPS = 24;
        const FRAME_INTERVAL_MS = 1000 / TARGET_FPS;
        const FRAME_BUFFER_LIMIT = TARGET_FPS;
        const MAX_TRACKED_FACES = @json((int) config('biometric.live_max_faces', 5));
        const CAPTURE_WIDTH = 640;
        const JPEG_QUALITY = 0.58;
        const BOX_TTL_MS = 420;
        const BACKEND_BOX_TTL_MS = 1200;
        const TRACKING_BLEND = 0.38;
        const BACKEND_MIN_DET_SCORE = @json((float) config('biometric.live_min_detection_score', 0.55));
        const LOCAL_FALLBACK_LIMIT = Math.min(MAX_TRACKED_FACES, 4);
        const MIN_FACE_AREA_RATIO = 0.006;
        const MAX_FACE_AREA_RATIO = 0.72;
        const root = document.querySelector('.live-ops');
        const video = document.getElementById('liveVideo');
        const overlayCanvas = document.getElementById('overlayCanvas');
        const captureCanvas = document.getElementById('captureCanvas');
        const startPanel = document.getElementById('startPanel');
        const startBtn = document.getElementById('startBtn');
        const startHint = document.getElementById('startHint');
        const stopBtn = document.getElementById('stopBtn');
        const systemStatus = document.getElementById('systemStatus');
        const captureRate = document.getElementById('captureRate');
        const bufferChip = document.getElementById('bufferChip');
        const trackingMode = document.getElementById('trackingMode');
        const latencyChip = document.getElementById('latencyChip');
        const csrfToken = @json(csrf_token());
        const frameUrl = @json(route('icis.recognition.live-frame'));

        let stream = null;
        let captureRaf = null;
        let overlayRaf = null;

        // Auto-detect camera location using Geolocation API
        const locInput = document.getElementById('cameraLocationInput');
        if (locInput && navigator.geolocation) {
            locInput.placeholder = 'Detecting current location...';
            navigator.geolocation.getCurrentPosition(async (position) => {
                try {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`);
                    const data = await res.json();
                    if (data && data.address) {
                        const addr = data.address;
                        const local = addr.amenity || addr.building || addr.road || addr.suburb || '';
                        const city = addr.city || addr.town || addr.state || '';
                        let shortName = local ? `${local}, ${city}` : city;
                        shortName = shortName.replace(/^,\s*/, '').replace(/,\s*$/, '');
                        locInput.value = shortName || '';
                        locInput.placeholder = 'Enter Camera Location manually';
                    } else {
                        locInput.placeholder = 'Enter Camera Location manually';
                    }
                } catch (e) {
                    locInput.placeholder = 'Enter Camera Location manually';
                }
            }, () => {
                locInput.placeholder = 'Enter Camera Location manually';
            });
        }
        let fetchAbortController = new AbortController();
        let lastCaptureAt = 0;
        let frameBuffer = [];
        let analyzing = false;
        let captureCount = 0;
        let captureWindowAt = performance.now();
        let faceDetector = null;
        let detecting = false;
        let lastDetectAt = 0;
        let localBoxes = [];
        let backendFaces = [];
        let smoothTracks = [];
        let nextTrackId = 1;
        let lastPayload = null;
        let lastStatus = 'Camera standby';

        function setStatus(value) {
            lastStatus = value;
            systemStatus.textContent = value;
        }

        function setLatency(value) {
            latencyChip.textContent = value;
        }

        function updateCaptureRate(now) {
            captureCount++;
            if (now - captureWindowAt >= 1000) {
                captureRate.textContent = `${captureCount} FPS`;
                captureCount = 0;
                captureWindowAt = now;
            }
        }

        function updateBufferChip() {
            bufferChip.textContent = `Frames ${frameBuffer.length}/${FRAME_BUFFER_LIMIT}`;
        }

        function formatPercent(value) {
            const numeric = Number(value || 0);
            return `${Math.max(0, Math.min(100, numeric * 100)).toFixed(1)}%`;
        }

        function resizeOverlay() {
            const width = Math.max(1, Math.round(overlayCanvas.clientWidth));
            const height = Math.max(1, Math.round(overlayCanvas.clientHeight));
            if (overlayCanvas.width !== width || overlayCanvas.height !== height) {
                overlayCanvas.width = width;
                overlayCanvas.height = height;
            }
        }

        function mapBox(box) {
            if (!box || !box.sourceWidth || !box.sourceHeight) {
                return null;
            }

            const canvasWidth = overlayCanvas.width;
            const canvasHeight = overlayCanvas.height;
            const scale = Math.max(canvasWidth / box.sourceWidth, canvasHeight / box.sourceHeight);
            const drawnWidth = box.sourceWidth * scale;
            const drawnHeight = box.sourceHeight * scale;
            const offsetX = (canvasWidth - drawnWidth) / 2;
            const offsetY = (canvasHeight - drawnHeight) / 2;
            const width = box.width * scale;
            const height = box.height * scale;
            const left = canvasWidth - (offsetX + box.x * scale) - width;
            const top = offsetY + box.y * scale;

            return { left, top, width, height };
        }

        function blendMappedBox(previous, next) {
            const alpha = TRACKING_BLEND;
            const smoothBox = previous || { ...next };
            smoothBox.left += (next.left - smoothBox.left) * alpha;
            smoothBox.top += (next.top - smoothBox.top) * alpha;
            smoothBox.width += (next.width - smoothBox.width) * alpha;
            smoothBox.height += (next.height - smoothBox.height) * alpha;

            return smoothBox;
        }

        function bestMatch(faceData) {
            const matches = Array.isArray(faceData?.matches) ? faceData.matches : [];
            return matches.length > 0 ? matches[0] : null;
        }

        function drawCornerBox(ctx, box, color) {
            const x = box.left;
            const y = box.top;
            const w = box.width;
            const h = box.height;
            const corner = Math.max(18, Math.min(w, h) * .22);

            ctx.lineWidth = 4;
            ctx.strokeStyle = color;
            ctx.shadowColor = color;
            ctx.shadowBlur = 16;
            ctx.beginPath();
            ctx.moveTo(x, y + corner);
            ctx.lineTo(x, y);
            ctx.lineTo(x + corner, y);
            ctx.moveTo(x + w - corner, y);
            ctx.lineTo(x + w, y);
            ctx.lineTo(x + w, y + corner);
            ctx.moveTo(x + w, y + h - corner);
            ctx.lineTo(x + w, y + h);
            ctx.lineTo(x + w - corner, y + h);
            ctx.moveTo(x + corner, y + h);
            ctx.lineTo(x, y + h);
            ctx.lineTo(x, y + h - corner);
            ctx.stroke();
            ctx.shadowBlur = 0;
        }

        function drawLabel(ctx, box, faceData) {
            const lines = [];
            const match = bestMatch(faceData);
            const matchCount = Array.isArray(faceData?.matches) ? faceData.matches.length : 0;
            const identity = faceData?.identity || null;

            if (match) {
                lines.push(match.name || 'MATCH');
                lines.push(`${formatPercent(match.score)} confidence`);
                if (match.reference) {
                    lines.push(match.reference);
                }
                if (matchCount > 1) {
                    lines.push(`${matchCount} candidates`);
                }
            } else if (faceData?.identity) {
                lines.push(identity?.label || 'UNKNOWN');
                lines.push('No database match');
            } else {
                lines.push('TRACKING');
                lines.push(lastStatus);
            }

            ctx.font = '800 13px Manrope, Segoe UI, sans-serif';
            const paddingX = 12;
            const paddingY = 8;
            const lineHeight = 17;
            const labelWidth = Math.min(
                Math.max(...lines.map((line) => ctx.measureText(line).width)) + paddingX * 2,
                Math.max(180, overlayCanvas.width - 24)
            );
            const labelHeight = lines.length * lineHeight + paddingY * 2;
            const labelX = Math.max(12, Math.min(box.left, overlayCanvas.width - labelWidth - 12));
            const labelY = Math.max(12, box.top - labelHeight - 10);

            ctx.fillStyle = match ? 'rgba(180, 35, 24, .86)' : 'rgba(8, 14, 24, .82)';
            ctx.strokeStyle = match ? 'rgba(255, 212, 208, .45)' : 'rgba(214, 224, 244, .24)';
            ctx.lineWidth = 1;
            roundRect(ctx, labelX, labelY, labelWidth, labelHeight, 12);
            ctx.fill();
            ctx.stroke();

            lines.forEach((line, index) => {
                ctx.fillStyle = index === 0 ? '#ffffff' : '#dce7ff';
                ctx.font = index === 0
                    ? '800 13px Manrope, Segoe UI, sans-serif'
                    : '700 12px Manrope, Segoe UI, sans-serif';
                ctx.fillText(line, labelX + paddingX, labelY + paddingY + 12 + index * lineHeight);
            });
        }

        function roundRect(ctx, x, y, width, height, radius) {
            const r = Math.min(radius, width / 2, height / 2);
            ctx.beginPath();
            ctx.moveTo(x + r, y);
            ctx.arcTo(x + width, y, x + width, y + height, r);
            ctx.arcTo(x + width, y + height, x, y + height, r);
            ctx.arcTo(x, y + height, x, y, r);
            ctx.arcTo(x, y, x + width, y, r);
            ctx.closePath();
        }

        function clampBoxToSource(box) {
            if (!box || !box.sourceWidth || !box.sourceHeight) {
                return null;
            }

            const sourceWidth = Math.max(1, Number(box.sourceWidth));
            const sourceHeight = Math.max(1, Number(box.sourceHeight));
            const x = Math.max(0, Math.min(sourceWidth - 1, Number(box.x)));
            const y = Math.max(0, Math.min(sourceHeight - 1, Number(box.y)));
            const right = Math.max(x + 1, Math.min(sourceWidth, x + Number(box.width)));
            const bottom = Math.max(y + 1, Math.min(sourceHeight, y + Number(box.height)));

            return {
                ...box,
                x,
                y,
                width: right - x,
                height: bottom - y,
                sourceWidth,
                sourceHeight,
            };
        }

        function isUsableFaceBox(box, options = {}) {
            const normalized = clampBoxToSource(box);
            if (!normalized) {
                return false;
            }

            const minAreaRatio = options.minAreaRatio ?? MIN_FACE_AREA_RATIO;
            const maxAreaRatio = options.maxAreaRatio ?? MAX_FACE_AREA_RATIO;
            const areaRatio = (normalized.width * normalized.height)
                / Math.max(1, normalized.sourceWidth * normalized.sourceHeight);
            const aspect = normalized.width / Math.max(1, normalized.height);

            return areaRatio >= minAreaRatio
                && areaRatio <= maxAreaRatio
                && aspect >= 0.45
                && aspect <= 1.65;
        }

        function centerDistance(a, b) {
            const ax = a.left + a.width / 2;
            const ay = a.top + a.height / 2;
            const bx = b.left + b.width / 2;
            const by = b.top + b.height / 2;

            return Math.hypot(ax - bx, ay - by);
        }

        function updateSmoothTracks(trackedFaces, now) {
            const previousTracks = smoothTracks.filter((track) => now - track.at < BACKEND_BOX_TTL_MS + 350);
            const usedTrackIds = new Set();
            const nextTracks = [];
            const maxDistance = Math.max(70, Math.min(overlayCanvas.width, overlayCanvas.height) * 0.18);

            trackedFaces.forEach((trackedFace) => {
                const mapped = mapBox(trackedFace.box);
                if (!mapped) {
                    return;
                }

                let bestTrack = null;
                let bestDistance = maxDistance;
                previousTracks.forEach((track) => {
                    if (usedTrackIds.has(track.id)) {
                        return;
                    }

                    const distance = centerDistance(track.box, mapped);
                    if (distance < bestDistance) {
                        bestDistance = distance;
                        bestTrack = track;
                    }
                });

                if (bestTrack) {
                    usedTrackIds.add(bestTrack.id);
                    bestTrack.box = blendMappedBox(bestTrack.box, mapped);
                    bestTrack.data = trackedFace.data;
                    bestTrack.at = now;
                    nextTracks.push(bestTrack);
                    return;
                }

                nextTracks.push({
                    id: nextTrackId++,
                    box: { ...mapped },
                    data: trackedFace.data,
                    at: now,
                });
            });

            smoothTracks = nextTracks;
            return nextTracks;
        }

        async function detectHead(now) {
            if (!faceDetector || detecting || video.readyState < 2 || now - lastDetectAt < FRAME_INTERVAL_MS) {
                return;
            }

            detecting = true;
            lastDetectAt = now;

            try {
                const faces = await faceDetector.detect(video);
                if (faces && faces.length > 0) {
                    localBoxes = faces
                        .map((item) => item.boundingBox)
                        .filter(Boolean)
                        .map((face) => ({
                            x: face.x,
                            y: face.y,
                            width: face.width,
                            height: face.height,
                            sourceWidth: video.videoWidth,
                            sourceHeight: video.videoHeight,
                            at: performance.now(),
                        }))
                        .filter((box) => isUsableFaceBox(box, { minAreaRatio: 0.004 }))
                        .sort((a, b) => a.x - b.x);
                    localBoxes = localBoxes.slice(0, LOCAL_FALLBACK_LIMIT);
                }
            } catch (error) {
                faceDetector = null;
                trackingMode.textContent = 'Analyzer tracking';
            } finally {
                detecting = false;
            }
        }

        function drawOverlay(now) {
            resizeOverlay();
            const ctx = overlayCanvas.getContext('2d');
            ctx.clearRect(0, 0, overlayCanvas.width, overlayCanvas.height);

            void detectHead(now);

            const freshLocalBoxes = localBoxes.filter((box) => now - box.at < BOX_TTL_MS);
            const freshBackendFaces = backendFaces.filter((face) => now - face.box.at < BACKEND_BOX_TTL_MS);
            const trackedFaces = freshBackendFaces.length > 0
                ? freshBackendFaces.map((face) => ({
                    box: face.box,
                    data: face,
                }))
                : freshLocalBoxes.slice(0, LOCAL_FALLBACK_LIMIT).map((box) => ({
                    box,
                    data: null,
                }));
            const tracks = updateSmoothTracks(trackedFaces, now);

            if (tracks.length > 0) {
                tracks.forEach((track) => {
                    const mapped = track.box;
                    if (!mapped) {
                        return;
                    }

                    const match = bestMatch(track.data);
                    const color = match ? '#ff6258' : '#4a90ff';
                    drawCornerBox(ctx, mapped, color);
                    drawLabel(ctx, mapped, track.data);
                });
                trackingMode.textContent = `${tracks.length} ${tracks.length === 1 ? 'face' : 'faces'} tracked`;
            } else {
                trackingMode.textContent = stream ? 'Searching' : 'Tracking standby';
            }

            overlayRaf = window.requestAnimationFrame(drawOverlay);
        }

        function captureFrame(now) {
            if (!stream || video.readyState < 2) {
                captureRaf = window.requestAnimationFrame(captureFrame);
                return;
            }

            if (now - lastCaptureAt >= FRAME_INTERVAL_MS) {
                lastCaptureAt = now;
                const ratio = video.videoWidth && video.videoHeight
                    ? video.videoWidth / video.videoHeight
                    : 16 / 9;
                const height = Math.round(CAPTURE_WIDTH / ratio);
                captureCanvas.width = CAPTURE_WIDTH;
                captureCanvas.height = height;
                captureCanvas.getContext('2d').drawImage(video, 0, 0, CAPTURE_WIDTH, height);
                frameBuffer.push({
                    image: captureCanvas.toDataURL('image/jpeg', JPEG_QUALITY),
                    width: CAPTURE_WIDTH,
                    height,
                    at: now,
                });
                if (frameBuffer.length > FRAME_BUFFER_LIMIT) {
                    frameBuffer = frameBuffer.slice(-FRAME_BUFFER_LIMIT);
                }
                updateCaptureRate(now);
                updateBufferChip();
                void analyzeLatestFrame();
            }

            captureRaf = window.requestAnimationFrame(captureFrame);
        }

        async function analyzeLatestFrame() {
            if (analyzing || frameBuffer.length === 0) {
                return;
            }

            const frame = frameBuffer.pop();
            frameBuffer = [];
            updateBufferChip();
            analyzing = true;
            const startedAt = performance.now();
            setStatus('Analyzing frame');

            try {
                const locInput = document.getElementById('cameraLocationInput');
                let camLoc = locInput ? locInput.value.trim() : '';
                if (!camLoc || camLoc === 'Detecting current location...') {
                    camLoc = 'Live Camera Feed';
                }

                const response = await fetch(frameUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ image: frame.image, location: camLoc }),
                    signal: fetchAbortController.signal
                });
                const payload = await response.json();
                lastPayload = payload;

                const payloadFaces = Array.isArray(payload.faces) && payload.faces.length > 0
                    ? payload.faces
                    : (payload.face && Array.isArray(payload.face.bbox) ? [payload.face] : []);
                backendFaces = payloadFaces
                    .filter((face) => face && Array.isArray(face.bbox))
                    .map((face, index) => {
                        const [x1, y1, x2, y2] = face.bbox;
                        const detScore = Number(face.det_score || 0);
                        return {
                            index,
                            box: {
                                x: x1,
                                y: y1,
                                width: x2 - x1,
                                height: y2 - y1,
                                sourceWidth: frame.width,
                                sourceHeight: frame.height,
                                at: performance.now(),
                            },
                            det_score: detScore,
                            identity: face.identity || null,
                            matches: Array.isArray(face.matches) ? face.matches : [],
                        };
                    })
                    .filter((face) => face.det_score >= BACKEND_MIN_DET_SCORE)
                    .filter((face) => isUsableFaceBox(face.box))
                    .map((face) => ({
                        ...face,
                        box: clampBoxToSource(face.box),
                    }))
                    .sort((a, b) => a.box.x - b.box.x);

                const match = Array.isArray(payload.matches) && payload.matches.length > 0
                    ? payload.matches[0]
                    : null;
                if (match) {
                    setStatus(`Match ${match.name} ${formatPercent(match.score)}`);
                } else {
                    setStatus(payload.ok ? 'UNKNOWN' : (payload.message || 'No face'));
                }

                setLatency(`Sync ${Math.round(performance.now() - startedAt)} ms`);
            } catch (error) {
                if (error.name === 'AbortError') return;
                setStatus('Analyzer offline');
                setLatency('Sync failed');
            } finally {
                analyzing = false;
                if (frameBuffer.length > 0) {
                    window.setTimeout(() => void analyzeLatestFrame(), 0);
                }
            }
        }

        async function startCamera() {
            if (stream) {
                return;
            }

            setStatus('Opening camera');
            stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    frameRate: { ideal: TARGET_FPS, max: TARGET_FPS },
                },
                audio: false,
            });

            video.srcObject = stream;
            await video.play();

            if ('FaceDetector' in window) {
                faceDetector = new window.FaceDetector({ fastMode: true, maxDetectedFaces: MAX_TRACKED_FACES });
                trackingMode.textContent = 'Head tracking';
            } else {
                trackingMode.textContent = 'Analyzer tracking';
            }

            startPanel.hidden = true;
            stopBtn.hidden = false;
            captureWindowAt = performance.now();
            captureCount = 0;
            frameBuffer = [];
            localBoxes = [];
            backendFaces = [];
            smoothTracks = [];
            nextTrackId = 1;
            updateBufferChip();
            setStatus('Camera live');
            setLatency('Sync idle');

            captureRaf = window.requestAnimationFrame(captureFrame);
            overlayRaf = window.requestAnimationFrame(drawOverlay);
        }

        function stopCamera() {
            if (captureRaf) {
                window.cancelAnimationFrame(captureRaf);
            }
            if (overlayRaf) {
                window.cancelAnimationFrame(overlayRaf);
            }
            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
            }

            stream = null;
            video.srcObject = null;
            frameBuffer = [];
            analyzing = false;
            localBoxes = [];
            backendFaces = [];
            smoothTracks = [];
            nextTrackId = 1;
            lastPayload = null;
            startPanel.hidden = false;
            stopBtn.hidden = true;
            captureRate.textContent = '24 FPS';
            updateBufferChip();
            trackingMode.textContent = 'Tracking standby';
            setLatency('Sync idle');
            setStatus('Camera standby');
        }

        startBtn.addEventListener('click', () => {
            startCamera().catch((error) => {
                stream = null;
                startPanel.hidden = false;
                startHint.textContent = error?.message || 'Camera could not be opened.';
                setStatus('Camera blocked');
            });
        });

        stopBtn.addEventListener('click', stopCamera);
        window.addEventListener('beforeunload', () => fetchAbortController.abort());
        window.addEventListener('resize', resizeOverlay);

        startCamera().catch(() => {
            stream = null;
            startPanel.hidden = false;
            setStatus('Camera standby');
        });
    })();
    </script>
@endsection
