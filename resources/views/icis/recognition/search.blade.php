@extends('layouts.app')

@section('title', 'Face Recognition Search — ICIS')

@push('styles')
<style>
/* ═══════════════════════════════════════════════════════════════
   ICIS Recognition Search  ·  Token System
   Dark intelligence-tool aesthetic: near-black surfaces, single
   blue accent, monospaced data labels.
   ═══════════════════════════════════════════════════════════════ */
:root {
    --bg:           #0d1117;
    --s1:           #161b22;   /* card surface */
    --s2:           #1c2330;   /* inset surface */
    --border:       #30363d;
    --text:         #e6edf3;
    --muted:        #7d8590;
    --dim:          #484f58;
    --accent:       #388bfd;
    --accent-low:   #1f4b8a;
    --success:      #3fb950;
    --warning:      #d29922;
    --danger:       #f85149;
    --r:            8px;
    --r-lg:         12px;
    --mono:         'JetBrains Mono','Fira Code','Consolas',monospace;
    --sans:         'Inter',system-ui,sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ── Page shell ──────────────────────────────────────────────── */
.rp {
    max-width: 1180px;
    margin: 0 auto;
    padding: 36px 24px 72px;
    font-family: var(--sans);
    color: var(--text);
    font-size: 14px;
    line-height: 1.6;
}

/* ── Page header ─────────────────────────────────────────────── */
.rp-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 36px;
    flex-wrap: wrap;
}
.rp-header-left { display: flex; align-items: center; gap: 14px; }
.rp-icon {
    width: 46px; height: 46px; flex-shrink: 0;
    background: var(--accent-low);
    border: 1px solid var(--accent);
    border-radius: var(--r);
    display: flex; align-items: center; justify-content: center;
}
.rp-icon svg { width: 22px; height: 22px; color: var(--accent); }
.rp-title   { font-size: 22px; font-weight: 700; letter-spacing: -.3px; line-height: 1.2; }
.rp-subtitle{ font-size: 13px; color: var(--muted); margin-top: 3px; }
.rp-back {
    display: inline-flex; align-items: center; gap: 6px;
    color: var(--muted); font-size: 13px; text-decoration: none;
    padding: 7px 14px;
    border: 1px solid var(--border); border-radius: var(--r);
    transition: color .15s, border-color .15s, background .15s;
    white-space: nowrap;
}
.rp-back:hover { color: var(--text); border-color: var(--accent); background: var(--s1); }
.rp-back svg   { width: 13px; height: 13px; }

/* ── Two-column grid ─────────────────────────────────────────── */
.rp-grid {
    display: grid;
    grid-template-columns: 400px 1fr;
    gap: 24px;
    align-items: start;
}
@media (max-width: 880px) { .rp-grid { grid-template-columns: 1fr; } }

/* ── Card ────────────────────────────────────────────────────── */
.card {
    background: var(--s1);
    border: 1px solid var(--border);
    border-radius: var(--r-lg);
    overflow: hidden;
}
.card-hd {
    padding: 14px 20px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; gap: 9px;
}
.card-hd-label {
    font-size: 11px; font-weight: 600;
    color: var(--muted); letter-spacing: .8px; text-transform: uppercase;
}
.card-hd svg { width: 15px; height: 15px; color: var(--accent); }
.card-bd { padding: 22px; }

/* ── Tabs ────────────────────────────────────────────────────── */
.tab-bar {
    display: flex; gap: 0;
    border-bottom: 1px solid var(--border);
    margin-bottom: 22px;
}
.tab-btn {
    padding: 9px 18px;
    font-size: 13px; font-weight: 500;
    color: var(--muted); background: none; border: none;
    border-bottom: 2px solid transparent;
    cursor: pointer; margin-bottom: -1px;
    display: flex; align-items: center; gap: 6px;
    transition: color .15s, border-color .15s;
    white-space: nowrap;
}
.tab-btn svg   { width: 14px; height: 14px; flex-shrink: 0; }
.tab-btn:hover { color: var(--text); }
.tab-btn.active { color: var(--accent); border-bottom-color: var(--accent); }

/* ── Upload zone ─────────────────────────────────────────────── */
.upload-zone {
    border: 2px dashed var(--border);
    border-radius: var(--r);
    padding: 30px 20px;
    text-align: center;
    cursor: pointer;
    position: relative; overflow: hidden;
    transition: border-color .2s, background .2s;
}
.upload-zone:hover,
.upload-zone.drag-over { border-color: var(--accent); background: #388bfd0a; }
.upload-zone input[type=file] {
    position: absolute; inset: 0;
    opacity: 0; cursor: pointer; width: 100%; height: 100%;
}
.uz-icon {
    width: 42px; height: 42px; margin: 0 auto 12px;
    background: var(--s2); border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
}
.uz-icon svg { width: 20px; height: 20px; color: var(--accent); }
.uz-label { font-size: 14px; font-weight: 500; color: var(--text); }
.uz-hint  { font-size: 12px; color: var(--muted); margin-top: 4px; }

/* File chip */
.file-chip {
    display: none; align-items: center; gap: 8px;
    padding: 8px 12px; margin-top: 10px;
    background: var(--s2); border: 1px solid var(--border);
    border-radius: var(--r); font-size: 13px; color: var(--muted);
}
.file-chip.on { display: flex; }
.file-chip svg        { width: 13px; height: 13px; flex-shrink: 0; color: var(--accent); }
.file-chip-name       { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text); }
.file-chip-size       { font-size: 11px; color: var(--dim); white-space: nowrap; font-family: var(--mono); }
.file-chip-clear      { background: none; border: none; cursor: pointer; color: var(--muted); padding: 2px; line-height: 1; }
.file-chip-clear:hover { color: var(--danger); }
.file-chip-clear svg  { width: 12px; height: 12px; }

/* ── Run button ──────────────────────────────────────────────── */
.run-btn {
    width: 100%; margin-top: 18px; padding: 11px 20px;
    background: var(--accent); color: #fff;
    font-size: 14px; font-weight: 600; letter-spacing: .2px;
    border: none; border-radius: var(--r); cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    transition: background .15s, opacity .15s;
}
.run-btn.green { background: #1a7f37; }
.run-btn:hover { filter: brightness(1.1); }
.run-btn:disabled { opacity: .45; cursor: not-allowed; }
.run-btn svg  { width: 15px; height: 15px; }

/* ── Progress ────────────────────────────────────────────────── */
.prog-wrap { display: none; margin-top: 20px; }
.prog-wrap.on { display: block; }
.prog-row  { display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px; }
.prog-status {
    font-size: 12px; color: var(--muted);
    display: flex; align-items: center; gap: 6px;
}
.prog-dot {
    width: 6px; height: 6px; border-radius: 50%; background: var(--accent);
    animation: blink 1.1s ease-in-out infinite;
}
@keyframes blink { 0%,100%{ opacity:1; transform:scale(1); } 50%{ opacity:.3; transform:scale(.65); } }
.prog-pct { font-size: 12px; font-weight: 700; color: var(--accent); font-family: var(--mono); }
.prog-track {
    height: 4px; background: var(--border);
    border-radius: 99px; overflow: hidden;
}
.prog-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--accent), #58a6ff);
    border-radius: 99px; width: 0%;
    transition: width .45s ease;
    box-shadow: 0 0 8px #388bfd88;
}
.prog-steps {
    display: flex; gap: 6px; margin-top: 10px; flex-wrap: wrap;
}
.prog-step {
    font-size: 11px; padding: 2px 8px;
    border-radius: 99px; border: 1px solid var(--border);
    color: var(--dim); background: var(--s2); font-family: var(--mono);
    transition: color .2s, border-color .2s, background .2s;
}
.prog-step.done  { color: var(--success); border-color: #3fb95044; background: #3fb95011; }
.prog-step.active{ color: var(--accent);  border-color: #388bfd44; background: #388bfd11; }

/* Scan overlay */
.scan-box {
    display: none; position: relative; overflow: hidden;
    margin-top: 14px; height: 72px;
    background: var(--s2); border: 1px solid var(--border);
    border-radius: var(--r);
}
.scan-box.on { display: block; }
.scan-line {
    position: absolute; left: 0; right: 0; height: 2px;
    background: linear-gradient(90deg, transparent, var(--accent), transparent);
    box-shadow: 0 0 10px var(--accent);
    animation: scanDown 2.2s ease-in-out infinite;
}
@keyframes scanDown {
    0%   { top: 0; opacity: 1; }
    90%  { top: calc(100% - 2px); opacity: 1; }
    100% { top: calc(100% - 2px); opacity: 0; }
}
.scan-label {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    font-family: var(--mono); font-size: 11px;
    color: var(--accent); letter-spacing: 2.5px; text-transform: uppercase;
}

/* ── DB stat pills ───────────────────────────────────────────── */
.db-pills {
    display: flex; gap: 10px; margin-top: 20px;
    padding-top: 20px; border-top: 1px solid var(--border);
}
.db-pill {
    flex: 1; padding: 10px 12px;
    background: var(--s2); border: 1px solid var(--border);
    border-radius: var(--r); text-align: center;
}
.db-pill-val {
    font-size: 20px; font-weight: 700;
    color: var(--text); font-family: var(--mono); line-height: 1;
}
.db-pill-lbl { font-size: 11px; color: var(--muted); margin-top: 4px; }

/* ── Results card ────────────────────────────────────────────── */
.res-hd {
    display: flex; align-items: center; justify-content: space-between;
    padding: 14px 20px; border-bottom: 1px solid var(--border);
}
.res-hd-title {
    display: flex; align-items: center; gap: 8px;
    font-size: 13px; font-weight: 600; color: var(--text);
}
.res-hd-title svg { width: 15px; height: 15px; color: var(--accent); }

.badge {
    display: inline-flex; align-items: center;
    padding: 2px 9px; border-radius: 99px;
    font-size: 11px; font-weight: 700; font-family: var(--mono);
}
.badge-blue   { background: #388bfd1a; color: var(--accent);   border: 1px solid #388bfd40; }
.badge-green  { background: #3fb9501a; color: var(--success);  border: 1px solid #3fb95040; }
.badge-yellow { background: #d299221a; color: var(--warning);  border: 1px solid #d2992240; }
.badge-red    { background: #f851491a; color: var(--danger);   border: 1px solid #f8514940; }

/* Empty / error states */
.state-empty {
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    padding: 56px 32px; gap: 12px;
    color: var(--dim); text-align: center;
}
.state-empty svg { width: 40px; height: 40px; opacity: .25; }
.state-empty p   { font-size: 13px; color: var(--muted); line-height: 1.7; }

.state-error {
    display: flex; gap: 10px; align-items: flex-start;
    padding: 14px 20px; margin: 20px;
    background: #f851490d; border: 1px solid #f8514940;
    border-radius: var(--r); color: var(--danger); font-size: 13px;
}
.state-error svg { width: 15px; height: 15px; flex-shrink: 0; margin-top: 1px; }

/* ── Result rows ─────────────────────────────────────────────── */
.result-row {
    display: flex; align-items: center; gap: 16px;
    padding: 15px 20px; border-bottom: 1px solid var(--border);
    transition: background .15s;
}
.result-row:last-child { border-bottom: none; }
.result-row:hover { background: var(--s2); }

.r-avatar {
    width: 44px; height: 44px; flex-shrink: 0; border-radius: 50%;
    background: var(--accent-low); border: 2px solid var(--accent);
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 15px; color: var(--accent);
    font-family: var(--mono); overflow: hidden;
}
.r-avatar img { width: 100%; height: 100%; object-fit: cover; }

.r-meta   { flex: 1; min-width: 0; }
.r-name   { font-size: 14px; font-weight: 600; color: var(--text); }
.r-sub    { font-size: 12px; color: var(--muted); margin-top: 3px; }
.r-sub span + span::before { content: ' · '; }

.r-right  { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }

/* Score ring */
.score-ring { width: 50px; height: 50px; position: relative; flex-shrink: 0; }
.score-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
.sr-track { fill: none; stroke: var(--border); stroke-width: 4; }
.sr-fill  { fill: none; stroke-width: 4; stroke-linecap: round; transition: stroke-dashoffset .6s ease; }
.score-ring-label {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    font-size: 10px; font-weight: 700;
    color: var(--text); font-family: var(--mono);
}

/* View button */
.btn-view {
    padding: 5px 12px;
    background: none; border: 1px solid var(--border);
    border-radius: var(--r); color: var(--muted); font-size: 12px;
    cursor: pointer; text-decoration: none;
    display: inline-flex; align-items: center; gap: 5px;
    transition: border-color .15s, color .15s, background .15s;
    white-space: nowrap;
}
.btn-view:hover { border-color: var(--accent); color: var(--accent); background: #388bfd0a; }
.btn-view svg   { width: 12px; height: 12px; }

/* No-match state inside results */
.no-match {
    display: flex; flex-direction: column; align-items: center;
    padding: 48px 24px; gap: 10px; text-align: center;
}
.no-match svg { width: 36px; height: 36px; color: var(--dim); opacity: .4; }
.no-match p   { font-size: 13px; color: var(--muted); }

/* Utility */
.hidden { display: none !important; }
</style>
@endpush

@section('content')
<div class="rp">

    {{-- ── Page header ──────────────────────────────────────────── --}}
    <div class="rp-header">
        <div class="rp-header-left">
            <div class="rp-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3.75H6A2.25 2.25 0 003.75 6v1.5M16.5 3.75H18A2.25 2.25 0 0120.25 6v1.5M20.25 16.5V18A2.25 2.25 0 0118 20.25h-1.5M7.5 20.25H6A2.25 2.25 0 013.75 18v-1.5M9 12a3 3 0 116 0 3 3 0 01-6 0z"/>
                </svg>
            </div>
            <div>
                <div class="rp-title">Face Recognition Search</div>
                <div class="rp-subtitle">Match faces from crime-scene images or video footage against the suspect database</div>
            </div>
        </div>
        <a href="{{ route('icis.dashboard') }}" class="rp-back">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
            </svg>
            Dashboard
        </a>
    </div>

    {{-- ── Grid ──────────────────────────────────────────────────── --}}
    <div class="rp-grid">

        {{-- ── LEFT · Upload panel ─────────────────────────────────── --}}
        <div>
            <div class="card">
                <div class="card-hd">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                    </svg>
                    <span class="card-hd-label">Upload Evidence</span>
                </div>
                <div class="card-bd">

                    {{-- Tabs --}}
                    <div class="tab-bar">
                        <button class="tab-btn active" id="tabImg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M13.5 12a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
                            </svg>
                            Image Search
                        </button>
                        <button class="tab-btn" id="tabVid">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9A2.25 2.25 0 0013.5 5.25h-9A2.25 2.25 0 002.25 7.5v9A2.25 2.25 0 004.5 18.75z"/>
                            </svg>
                            Video Search
                        </button>
                    </div>

                    {{-- Image panel --}}
                    <div id="panelImg">
                        <div class="upload-zone" id="zoneImg">
                            <input type="file" id="fileImg" accept="image/jpeg,image/png,image/webp,image/bmp">
                            <div class="uz-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M13.5 12a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
                                </svg>
                            </div>
                            <div class="uz-label">Drop an image or click to browse</div>
                            <div class="uz-hint">JPG · PNG · WEBP · BMP &nbsp;·&nbsp; max 200 MB</div>
                        </div>
                        <div class="file-chip" id="chipImg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="file-chip-name" id="chipImgName"></span>
                            <span class="file-chip-size" id="chipImgSize"></span>
                            <button class="file-chip-clear" id="clearImg" title="Remove file">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                        <button class="run-btn" id="btnImg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 15.803 7.5 7.5 0 0016.803 15.803z"/>
                            </svg>
                            Run Image Search
                        </button>
                    </div>

                    {{-- Video panel --}}
                    <div id="panelVid" class="hidden">
                        <div class="upload-zone" id="zoneVid">
                            <input type="file" id="fileVid" accept="video/mp4,video/avi,video/quicktime,video/x-matroska,video/webm">
                            <div class="uz-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9A2.25 2.25 0 0013.5 5.25h-9A2.25 2.25 0 002.25 7.5v9A2.25 2.25 0 004.5 18.75z"/>
                                </svg>
                            </div>
                            <div class="uz-label">Drop a video or click to browse</div>
                            <div class="uz-hint">MP4 · AVI · MOV · MKV · WEBM &nbsp;·&nbsp; max 200 MB<br>Frames sampled at 1 fps, up to 30 frames</div>
                        </div>
                        <div class="file-chip" id="chipVid">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="file-chip-name" id="chipVidName"></span>
                            <span class="file-chip-size" id="chipVidSize"></span>
                            <button class="file-chip-clear" id="clearVid" title="Remove file">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                        <button class="run-btn green" id="btnVid">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 010 1.972l-11.54 6.347a1.125 1.125 0 01-1.667-.986V5.653z"/>
                            </svg>
                            Analyze Video
                        </button>
                    </div>

                    {{-- Progress --}}
                    <div class="prog-wrap" id="progWrap">
                        <div class="prog-row">
                            <div class="prog-status">
                                <span class="prog-dot"></span>
                                <span id="progMsg">Processing…</span>
                            </div>
                            <span class="prog-pct" id="progPct">0%</span>
                        </div>
                        <div class="prog-track">
                            <div class="prog-fill" id="progFill"></div>
                        </div>
                        <div class="prog-steps" id="progSteps">
                            <span class="prog-step" id="step1">Upload</span>
                            <span class="prog-step" id="step2">Extract</span>
                            <span class="prog-step" id="step3">Analyse</span>
                            <span class="prog-step" id="step4">Match</span>
                            <span class="prog-step" id="step5">Done</span>
                        </div>
                    </div>

                    <div class="scan-box" id="scanBox">
                        <div class="scan-line"></div>
                        <div class="scan-label">Scanning frames…</div>
                    </div>

                    {{-- DB stats --}}
                    <div class="db-pills">
                        <div class="db-pill">
                            <div class="db-pill-val">{{ number_format($activeSuspectCount) }}</div>
                            <div class="db-pill-lbl">Active suspects</div>
                        </div>
                        <div class="db-pill">
                            <div class="db-pill-val">{{ number_format($totalJobsRun) }}</div>
                            <div class="db-pill-lbl">Jobs run</div>
                        </div>
                    </div>

                </div>{{-- /card-bd --}}
            </div>
        </div>{{-- /left --}}

        {{-- ── RIGHT · Results panel ────────────────────────────────── --}}
        <div class="card" id="resCard" style="min-height: 320px;">
            <div class="res-hd">
                <div class="res-hd-title">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                    </svg>
                    Match Results
                </div>
                <span class="badge badge-blue hidden" id="resBadge">0 matches</span>
            </div>
            <div id="resBody">
                <div class="state-empty" id="resEmpty">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 3.75H6A2.25 2.25 0 003.75 6v1.5M16.5 3.75H18A2.25 2.25 0 0120.25 6v1.5M20.25 16.5V18A2.25 2.25 0 0118 20.25h-1.5M7.5 20.25H6A2.25 2.25 0 013.75 18v-1.5M9 12a3 3 0 116 0 3 3 0 01-6 0z"/>
                    </svg>
                    <p>No search run yet.<br>Upload an image or video to begin.</p>
                </div>
            </div>
        </div>

    </div>{{-- /rp-grid --}}
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    // ── DOM refs ──────────────────────────────────────────────────────
    const tabImg   = document.getElementById('tabImg');
    const tabVid   = document.getElementById('tabVid');
    const panelImg = document.getElementById('panelImg');
    const panelVid = document.getElementById('panelVid');

    const fileImg  = document.getElementById('fileImg');
    const fileVid  = document.getElementById('fileVid');
    const chipImg  = document.getElementById('chipImg');
    const chipVid  = document.getElementById('chipVid');
    const chipImgName = document.getElementById('chipImgName');
    const chipVidName = document.getElementById('chipVidName');
    const chipImgSize = document.getElementById('chipImgSize');
    const chipVidSize = document.getElementById('chipVidSize');
    const clearImg = document.getElementById('clearImg');
    const clearVid = document.getElementById('clearVid');
    const btnImg   = document.getElementById('btnImg');
    const btnVid   = document.getElementById('btnVid');

    const progWrap = document.getElementById('progWrap');
    const progFill = document.getElementById('progFill');
    const progMsg  = document.getElementById('progMsg');
    const progPct  = document.getElementById('progPct');
    const scanBox  = document.getElementById('scanBox');
    const steps    = ['step1','step2','step3','step4','step5'].map(id => document.getElementById(id));

    const resBody  = document.getElementById('resBody');
    const resEmpty = document.getElementById('resEmpty');
    const resBadge = document.getElementById('resBadge');

    // ── Tab switching ─────────────────────────────────────────────────
    tabImg.addEventListener('click', () => {
        tabImg.classList.add('active'); tabVid.classList.remove('active');
        panelImg.classList.remove('hidden'); panelVid.classList.add('hidden');
    });
    tabVid.addEventListener('click', () => {
        tabVid.classList.add('active'); tabImg.classList.remove('active');
        panelVid.classList.remove('hidden'); panelImg.classList.add('hidden');
    });

    // ── File selection chips ──────────────────────────────────────────
    function fmtSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function wireFile(input, chip, nameEl, sizeEl, clearBtn, zone) {
        input.addEventListener('change', () => {
            if (input.files && input.files[0]) {
                nameEl.textContent = input.files[0].name;
                sizeEl.textContent = fmtSize(input.files[0].size);
                chip.classList.add('on');
            }
        });
        clearBtn.addEventListener('click', e => {
            e.stopPropagation();
            input.value = '';
            chip.classList.remove('on');
        });
        zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
        zone.addEventListener('dragleave', ()  => zone.classList.remove('drag-over'));
        zone.addEventListener('drop',      ()  => zone.classList.remove('drag-over'));
    }

    wireFile(fileImg, chipImg, chipImgName, chipImgSize, clearImg, document.getElementById('zoneImg'));
    wireFile(fileVid, chipVid, chipVidName, chipVidSize, clearVid, document.getElementById('zoneVid'));

    // ── Progress helpers ──────────────────────────────────────────────
    const STEPS = [
        { key: 'step1', label: 'Upload',   pct: 15  },
        { key: 'step2', label: 'Extract',  pct: 35  },
        { key: 'step3', label: 'Analyse',  pct: 65  },
        { key: 'step4', label: 'Match',    pct: 88  },
        { key: 'step5', label: 'Done',     pct: 100 },
    ];

    function setStep(index, message) {
        STEPS.forEach((s, i) => {
            const el = document.getElementById(s.key);
            el.classList.remove('done', 'active');
            if (i < index)  el.classList.add('done');
            if (i === index) el.classList.add('active');
        });
        const pct = STEPS[index]?.pct ?? 0;
        progFill.style.width = pct + '%';
        progPct.textContent  = pct + '%';
        progMsg.textContent  = message;
        progWrap.classList.add('on');
    }

    function hideProgress() {
        progWrap.classList.remove('on');
        progFill.style.width = '0%';
        STEPS.forEach(s => {
            const el = document.getElementById(s.key);
            el.classList.remove('done','active');
        });
    }

    function showScan(on) { scanBox.classList.toggle('on', on); }

    // ── Score ring ────────────────────────────────────────────────────
    function scoreRing(score) {
        const r   = 18;
        const c   = 2 * Math.PI * r;
        const pct = Math.min(100, Math.max(0, score));
        const off = c - (pct / 100) * c;
        const col = pct >= 80 ? '#f85149' : pct >= 60 ? '#d29922' : '#3fb950';
        return `<div class="score-ring">
            <svg viewBox="0 0 44 44">
                <circle class="sr-track" cx="22" cy="22" r="${r}"/>
                <circle class="sr-fill" cx="22" cy="22" r="${r}"
                    stroke="${col}"
                    stroke-dasharray="${c.toFixed(2)}"
                    stroke-dashoffset="${off.toFixed(2)}"/>
            </svg>
            <div class="score-ring-label">${pct}%</div>
        </div>`;
    }

    function confBadge(score) {
        if (score >= 80) return '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400 border border-red-200 dark:border-red-500/30 uppercase tracking-wider shadow-sm">High Match</span>';
        if (score >= 60) return '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-yellow-100 text-yellow-700 dark:bg-yellow-500/20 dark:text-yellow-400 border border-yellow-200 dark:border-yellow-500/30 uppercase tracking-wider shadow-sm">Possible</span>';
        return '<span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400 border border-green-200 dark:border-green-500/30 uppercase tracking-wider shadow-sm">Low Match</span>';
    }

    // ── Escape ────────────────────────────────────────────────────────
    function esc(s) {
        if (s == null) return '';
        return String(s).replace(/[&<>"']/g, c =>
            ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    // ── Render results ────────────────────────────────────────────────
    function renderResults(matches, frameCount) {
        resBadge.classList.remove('hidden');
        resBadge.textContent = matches.length
            ? matches.length + (matches.length === 1 ? ' match' : ' matches')
            : '0 matches';

        if (!matches || matches.length === 0) {
            resBody.innerHTML = `<div class="no-match" style="display:flex; flex-direction:column; align-items:center; justify-content:center; padding: 4rem 2rem; color: #6b7280; text-align:center;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-16 h-16 mb-4 text-gray-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
                <p class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-1">No matches found</p>
                <p class="text-sm">We couldn't find any matching suspects in the database${frameCount ? ' across ' + frameCount + ' analyzed frames' : ''}.</p>
            </div>`;
            return;
        }

        const html = matches.map(m => {
            const initials = (m.name || '?').split(' ').map(w => w[0] || '').join('').toUpperCase().slice(0, 2);
            
            // Using suspect_image returned by the backend
            const avatar = m.suspect_image
                ? `<img src="${esc(m.suspect_image)}" alt="${esc(initials)}" class="w-16 h-16 rounded-2xl object-cover border-2 border-indigo-100 dark:border-indigo-900/50 shadow-sm">`
                : `<div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-bold text-xl shadow-sm">${esc(initials)}</div>`;
            
            const aliasHtml = m.alias ? `<span class="flex items-center gap-1.5 bg-gray-100 dark:bg-gray-800 px-2.5 py-1 rounded-md text-gray-700 dark:text-gray-300 font-medium"><svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>${esc(m.alias)}</span>` : '';
            const refHtml = m.reference ? `<span class="flex items-center gap-1.5 bg-indigo-50 dark:bg-indigo-900/30 px-2.5 py-1 rounded-md text-indigo-700 dark:text-indigo-300 font-medium"><svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>${esc(m.reference)}</span>` : '';
            const dateHtml = m.date ? `<span class="flex items-center gap-1.5 text-gray-400"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>Added ${esc(m.date)}</span>` : '';

            // Using Tailwind for a professional, attractive layout
            return \`
            <div class="group relative flex flex-col sm:flex-row sm:items-center gap-5 p-5 mb-4 bg-white dark:bg-gray-900/50 rounded-2xl border border-gray-100 dark:border-gray-800 shadow-sm hover:shadow-md hover:border-indigo-200 dark:hover:border-indigo-500/40 transition-all duration-300 overflow-hidden">
                <!-- Decorative gradient blob -->
                <div class="absolute -right-8 -top-8 w-32 h-32 bg-gradient-to-br from-indigo-500/10 to-purple-500/10 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-700 pointer-events-none"></div>
                
                <div class="relative z-10 shrink-0 flex items-center justify-center">
                    \${avatar}
                </div>
                
                <div class="relative z-10 flex-1 min-w-0">
                    <h4 class="text-xl font-bold text-gray-900 dark:text-white truncate group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">\${esc(m.name)}</h4>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                        \${aliasHtml}
                        \${refHtml}
                        \${dateHtml}
                    </div>
                </div>
                
                <div class="relative z-10 flex items-center justify-between sm:justify-end gap-5 mt-4 sm:mt-0 pt-4 sm:pt-0 border-t sm:border-t-0 sm:border-l border-gray-100 dark:border-gray-800 sm:pl-6 w-full sm:w-auto">
                    <div class="flex flex-col sm:items-end gap-1.5">
                        \${confBadge(m.score)}
                        <span class="text-lg font-black text-gray-900 dark:text-white">\${m.score}% Match</span>
                    </div>
                    <a href="/persons/\${esc(m.id)}" class="flex items-center justify-center shrink-0 w-12 h-12 bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white dark:bg-indigo-500/20 dark:hover:bg-indigo-500 dark:text-indigo-300 dark:hover:text-white rounded-xl transition-all shadow-sm hover:shadow active:scale-95" target="_blank" title="View Full Profile">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                        </svg>
                    </a>
                </div>
            </div>\`;
        }).join('');

        resBody.innerHTML = html;
    }

    // ── Run search ────────────────────────────────────────────────────
    async function runSearch(type, input) {
        if (!input.files || !input.files[0]) {
            alert(`Please select a ${type} file first.`);
            return;
        }

        const isVid = type === 'video';
        btnImg.disabled = true;
        btnVid.disabled = true;
        resBadge.classList.add('hidden');

        setStep(0, 'Uploading file…');
        if (isVid) showScan(true);

        const fd = new FormData();
        fd.append('file', input.files[0]);
        fd.append('type', type);

        // Progress ticker while waiting for server
        let stepIdx = 0;
        const stepMsgs = isVid
            ? ['Uploading file…','Extracting frames…','Analysing faces…','Matching suspects…','Complete']
            : ['Uploading file…','Processing image…','Analysing faces…','Matching suspects…','Complete'];

        const ticker = setInterval(() => {
            if (stepIdx < 3) {
                stepIdx++;
                setStep(stepIdx, stepMsgs[stepIdx]);
            }
        }, isVid ? 3500 : 1200);

        try {
            const resp = await fetch('{{ route("icis.recognition.search") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: fd,
            });

            clearInterval(ticker);
            setStep(3, 'Matching against database…');

            const data = await resp.json();

            if (!resp.ok) throw new Error(data.error || 'Search failed. Please try again.');

            setStep(4, 'Complete');
            showScan(false);
            renderResults(data.matches, data.frame_count ?? null);

        } catch (err) {
            clearInterval(ticker);
            showScan(false);
            hideProgress();
            resBadge.classList.add('hidden');
            resBody.innerHTML = `<div class="state-error">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                </svg>
                <div><strong>Error:</strong> ${esc(err.message)}</div>
            </div>`;
        } finally {
            setTimeout(hideProgress, 2000);
            btnImg.disabled = false;
            btnVid.disabled = false;
        }
    }

    btnImg.addEventListener('click', () => runSearch('image', fileImg));
    btnVid.addEventListener('click', () => runSearch('video', fileVid));

})();
</script>
@endpush