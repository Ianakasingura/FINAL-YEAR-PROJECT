<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'VISIORA ICIS' }}</title>

    {{-- Favicon: VISIORA brand mark as inline SVG data URI --}}
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 42 42'><path d='M9 13 30 3c4-2 8 4 4 7L15 21c-5 3-10-5-6-8Z' fill='%2305070a'/><path d='M7 27 24 18c4-2 8 4 4 7L12 35c-5 3-10-5-5-8Z' fill='%2305070a' opacity='.9'/><circle cx='28' cy='34' r='4' fill='%2305070a'/></svg>">
    {{-- Fallback PNG favicon if you have one in public/ --}}
    {{-- <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}"> --}}

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Theme script MUST run before any rendering to prevent flash --}}
    <script>
        (function () {
            var STORAGE_KEY = 'visiora-theme';
            var saved = localStorage.getItem(STORAGE_KEY);
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = saved ? saved === 'dark' : prefersDark;
            document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        })();
    </script>

    <style>
        /* ─── Light theme tokens ─────────────────────────────────────── */
        :root,
        [data-theme="light"] {
            --bg:              #edf7f5;
            --surface:         #ffffff;
            --surface-muted:   #f7fbfa;
            --sidebar:         #edf7f5;
            --sidebar-muted:   #6b7788;
            --sidebar-active:  #05070a;
            --sidebar-active-text: #ffffff;
            --text:            #141a22;
            --muted:           #647084;
            --accent:          #2454d6;
            --accent-strong:   #183b9c;
            --border:          #d9e0ea;
            --border-strong:   #c5cedb;
            --success:         #1f7a4f;
            --danger:          #b42318;
            --warning:         #9a5b13;
            --shadow:          0 14px 30px rgba(18, 28, 45, .07);
            --rail-bg:         rgba(255, 255, 255, .78);
            --rail-border:     rgba(214, 226, 229, .86);
            --input-bg:        #ffffff;
            --topbar-bg:       rgba(255, 255, 255, .96);
            --heading:         #111722;
            --th-bg:           #f8fafc;
            --th-color:        #445168;
            --tr-hover:        #fbfcfe;
            --chip-bg:         #f8fafc;
            --chip-color:      #374457;
            --btn-sec-bg:      #ffffff;
            --btn-sec-color:   #24364e;
            --label-color:     #344154;
            --metric-label:    #5d6878;
            --metric-value:    #111722;
            --user-avatar-bg:  #dde6f8;
            --user-avatar-fg:  #183b76;
            --rail-avatar-border: #05070a;
            --rail-avatar-bg:  #dfe8ea;
            --rail-avatar-fg:  #05070a;
            --scrollbar-track: #edf7f5;
            --scrollbar-thumb: #a8bdc0;
            --scrollbar-thumb-hover: #879da1;
            --scrollbar-border: #edf7f5;
            --toast-bg:        rgba(246, 248, 252, 0.97);
            --toast-border:    rgba(190, 202, 224, 0.85);
            --toast-title:     #0f1218;
            --toast-body:      #3a4a63;
            --brand-color:     #05070a;
            --sidebar-border:  rgba(181, 199, 201, .36);
            --sidebar-foot-border: rgba(0, 0, 0, 0.05);
            --brand-border:    rgba(0, 0, 0, 0.05);
        }

        /* ─── Dark theme tokens ──────────────────────────────────────── */
        [data-theme="dark"] {
            --bg:              #0d1117;
            --surface:         #161b22;
            --surface-muted:   #1c2330;
            --sidebar:         #0d1117;
            --sidebar-muted:   #8b949e;
            --sidebar-active:  #f0f6fc;
            --sidebar-active-text: #0d1117;
            --text:            #e6edf3;
            --muted:           #8b949e;
            --accent:          #58a6ff;
            --accent-strong:   #79b8ff;
            --border:          #30363d;
            --border-strong:   #484f58;
            --success:         #3fb950;
            --danger:          #f85149;
            --warning:         #d29922;
            --shadow:          0 14px 30px rgba(0, 0, 0, .45);
            --rail-bg:         rgba(22, 27, 34, .92);
            --rail-border:     rgba(48, 54, 61, .92);
            --input-bg:        #1c2330;
            --topbar-bg:       rgba(22, 27, 34, .96);
            --heading:         #f0f6fc;
            --th-bg:           #1c2330;
            --th-color:        #8b949e;
            --tr-hover:        #1a2030;
            --chip-bg:         #1c2330;
            --chip-color:      #c9d1d9;
            --btn-sec-bg:      #1c2330;
            --btn-sec-color:   #c9d1d9;
            --label-color:     #adbac7;
            --metric-label:    #8b949e;
            --metric-value:    #f0f6fc;
            --user-avatar-bg:  #1c3a6e;
            --user-avatar-fg:  #79b8ff;
            --rail-avatar-border: #c9d1d9;
            --rail-avatar-bg:  #2d3748;
            --rail-avatar-fg:  #e6edf3;
            --scrollbar-track: #0d1117;
            --scrollbar-thumb: #3a444e;
            --scrollbar-thumb-hover: #50616e;
            --scrollbar-border: #0d1117;
            --toast-bg:        rgba(22, 27, 34, .97);
            --toast-border:    rgba(48, 54, 61, .92);
            --toast-title:     #e6edf3;
            --toast-body:      #8b949e;
            --brand-color:     #e6edf3;
            --sidebar-border:  rgba(48, 54, 61, .5);
            --sidebar-foot-border: rgba(255, 255, 255, 0.06);
            --brand-border:    rgba(255, 255, 255, 0.06);
        }

        /* ─── Base reset ─────────────────────────────────────────────── */
        * { box-sizing: border-box; }

        html {
            transition: background-color .22s ease, color .22s ease;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
            letter-spacing: 0;
            scrollbar-width: thin;
            scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
            transition: background-color .22s ease, color .22s ease;
        }

        body::-webkit-scrollbar        { width: 10px; height: 10px; }
        body::-webkit-scrollbar-track  { background: var(--scrollbar-track); }
        body::-webkit-scrollbar-thumb  { border: 2px solid var(--scrollbar-border); border-radius: 999px; background: var(--scrollbar-thumb); }
        body::-webkit-scrollbar-thumb:hover { background: var(--scrollbar-thumb-hover); }

        a               { color: var(--accent); text-decoration: none; }
        a:hover         { color: var(--accent-strong); }

        h1, h2, h3 {
            margin: 0 0 .45rem;
            color: var(--heading);
            letter-spacing: 0;
        }

        h1 { font-size: clamp(1.35rem, 2vw, 1.75rem); line-height: 1.2; }
        h2 { font-size: 1.05rem; line-height: 1.25; }
        h3 { font-size: .95rem;  line-height: 1.25; }

        p {
            margin: 0 0 .8rem;
            color: var(--muted);
            line-height: 1.55;
        }

        /* ─── Layout shell ───────────────────────────────────────────── */
        .container {
            width: 100%;
            max-width: 1180px;
            margin: 0 auto;
            padding: 1.35rem;
        }

        .app-shell {
            min-height: 100vh;
            height: 100vh;
            display: grid;
            grid-template-columns: 210px minmax(0, 1fr);
            overflow: hidden;
            background: var(--bg);
        }

        /* ─── Sidebar ────────────────────────────────────────────────── */
        .app-sidebar {
            position: sticky;
            top: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--sidebar-border);
            background: var(--sidebar);
            color: var(--brand-color);
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
            transition: background .22s ease, border-color .22s ease;
        }

        .sidebar-brand {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.2rem 0.5rem;
            border-bottom: 1px solid var(--brand-border);
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.35rem;
            height: 2.35rem;
            border-radius: 999px;
            background: transparent;
            color: var(--brand-color);
            font-weight: 800;
            margin-bottom: 0.4rem;
        }

        .brand-mark svg { width: 2rem; height: 2rem; display: block; }

        .brand-copy {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.1rem;
        }

        .brand-copy strong {
            font-size: 0.95rem;
            letter-spacing: 0.04em;
            color: var(--brand-color);
        }

        .brand-copy span {
            color: var(--sidebar-muted);
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .sidebar-section-label { display: none; }

        .sidebar-nav {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            padding: 0.8rem 0.5rem;
        }

        .sidebar-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            width: 100%;
            padding: 0.65rem 0.25rem;
            border: 1px solid var(--rail-border);
            border-radius: 12px;
            background: var(--rail-bg);
            color: var(--brand-color);
            font-size: 0.8rem;
            font-weight: 600;
            text-align: center;
            transition: background .2s ease, border-color .2s ease, transform .2s ease, color .2s ease;
        }

        .sidebar-link:hover {
            border-color: var(--border-strong);
            background: var(--surface);
            transform: translateY(-1px);
            color: var(--text);
        }

        .sidebar-link.is-active {
            background: var(--sidebar-active);
            border-color: var(--sidebar-active);
            color: var(--sidebar-active-text);
        }

        .nav-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.5rem;
            height: 1.5rem;
            color: currentColor;
        }

        .nav-icon svg {
            width: 1.3rem;
            height: 1.3rem;
            display: block;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
        }

        .sidebar-label {
            font-size: 0.7rem;
            font-weight: 500;
            line-height: 1.2;
            text-align: center;
            color: inherit;
        }

        /* ─── Sidebar footer ─────────────────────────────────────────── */
        .sidebar-foot {
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.55rem;
            padding: 0.85rem 0.5rem;
            border-top: 1px solid var(--sidebar-foot-border);
        }

        .rail-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 999px;
            overflow: hidden;
            border: 2px solid var(--rail-avatar-border);
            background: var(--rail-avatar-bg);
            color: var(--rail-avatar-fg);
            font-size: 0.8rem;
            font-weight: 800;
            transition: border-color .22s, background .22s, color .22s;
        }

        .rail-btn {
            width: 100%;
            padding: 0.48rem 0.6rem;
            border: 1px solid var(--rail-border);
            border-radius: 8px;
            background: var(--rail-bg);
            color: var(--brand-color);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            font: inherit;
            font-size: 0.75rem;
            font-weight: 600;
            transition: background .2s ease, border-color .2s ease;
        }

        .rail-btn:hover {
            background: var(--surface);
            border-color: var(--border-strong);
        }

        .rail-btn svg {
            width: 1rem;
            height: 1rem;
            stroke: currentColor;
            stroke-width: 2.25;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
            flex-shrink: 0;
        }

        /* Theme toggle pill with sun/moon icons */
        .theme-toggle {
            width: 100%;
            padding: 0.38rem 0.5rem;
            border: 1px solid var(--rail-border);
            border-radius: 8px;
            background: var(--rail-bg);
            color: var(--brand-color);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            font: inherit;
            font-size: 0.74rem;
            font-weight: 600;
            transition: background .2s ease, border-color .2s ease;
            white-space: nowrap;
        }

        .theme-toggle:hover {
            background: var(--surface);
            border-color: var(--border-strong);
        }

        .theme-toggle svg {
            width: 1rem;
            height: 1rem;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
            flex-shrink: 0;
            transition: transform .35s ease;
        }

        .theme-toggle:hover svg {
            transform: rotate(20deg);
        }

        .theme-toggle .icon-moon { display: block; }
        .theme-toggle .icon-sun  { display: none; }

        [data-theme="dark"] .theme-toggle .icon-moon { display: none; }
        [data-theme="dark"] .theme-toggle .icon-sun  { display: block; }

        /* ─── Main workspace ─────────────────────────────────────────── */
        .app-workspace {
            min-width: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
        }

        .app-workspace::-webkit-scrollbar        { width: 10px; }
        .app-workspace::-webkit-scrollbar-track  { background: var(--scrollbar-track); }
        .app-workspace::-webkit-scrollbar-thumb  { border: 2px solid var(--scrollbar-border); border-radius: 999px; background: var(--scrollbar-thumb); }
        .app-workspace::-webkit-scrollbar-thumb:hover { background: var(--scrollbar-thumb-hover); }

        .app-topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            min-height: 68px;
            padding: .85rem 1.35rem;
            border-bottom: 1px solid var(--border);
            background: var(--topbar-bg);
            transition: background .22s ease, border-color .22s ease;
        }

        .topbar-title {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .topbar-title span {
            color: var(--muted);
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .topbar-title strong { color: var(--heading); font-size: 1rem; }

        .topbar-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .75rem;
            min-width: 0;
        }

        .user-pill {
            display: inline-flex;
            align-items: center;
            gap: .6rem;
            min-height: 40px;
            padding: .34rem .58rem .34rem .4rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--surface-muted);
            color: var(--text);
            max-width: min(44vw, 330px);
            transition: background .22s ease, border-color .22s ease;
        }

        .user-avatar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2rem;
            height: 2rem;
            border-radius: 8px;
            background: var(--user-avatar-bg);
            color: var(--user-avatar-fg);
            font-weight: 800;
            flex: 0 0 auto;
            transition: background .22s, color .22s;
        }

        .user-meta { display: flex; flex-direction: column; min-width: 0; }

        .user-meta strong,
        .user-meta span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .user-meta strong { font-size: .84rem; color: var(--heading); }
        .user-meta span   { font-size: .72rem; color: var(--muted); text-transform: capitalize; }

        .app-content { flex: 1; padding: 1.1rem 1.3rem 1.3rem; }

        .content-frame { width: min(100%, 1260px); margin: 0 auto; }

        .guest-content.container { max-width: 1180px; }

        /* ─── Cards ──────────────────────────────────────────────────── */
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1rem;
            box-shadow: var(--shadow);
            margin-bottom: 1rem;
            transition: background .22s ease, border-color .22s ease;
        }

        .card > :last-child { margin-bottom: 0; }

        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.1rem 1.15rem;
        }

        .page-header p { max-width: 720px; }

        .page-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .55rem;
        }

        .metric-card {
            min-height: 128px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: .8rem;
            padding: 1rem;
        }

        .metric-label {
            margin: 0;
            color: var(--metric-label);
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .metric-value {
            margin: 0;
            color: var(--metric-value);
            font-size: clamp(1.65rem, 3vw, 2.2rem);
            line-height: 1;
        }

        .metric-note { margin: 0; color: var(--muted); font-size: .82rem; }

        /* ─── Quick actions ──────────────────────────────────────────── */
        .quick-action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: .7rem;
        }

        .quick-action {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            min-height: 64px;
            padding: .8rem .9rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--surface);
            color: var(--text);
            font-weight: 750;
            transition: background .2s ease, border-color .2s ease;
        }

        .quick-action span { color: var(--muted); font-size: .78rem; font-weight: 800; }

        .quick-action:hover {
            border-color: var(--border-strong);
            background: var(--surface-muted);
            color: var(--heading);
        }

        /* ─── Grids ──────────────────────────────────────────────────── */
        .section-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .section-grid .wide { grid-column: 1 / -1; }

        .grid   { display: grid; gap: 1rem; }
        .grid-2 { grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); }

        /* ─── Forms ──────────────────────────────────────────────────── */
        label {
            display: block;
            margin: .7rem 0 .28rem;
            color: var(--label-color);
            font-weight: 700;
            font-size: .86rem;
        }

        input, select, textarea {
            width: 100%;
            min-height: 40px;
            padding: .62rem .7rem;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            background: var(--input-bg);
            color: var(--text);
            font: inherit;
            font-size: .92rem;
            outline: none;
            transition: background .22s ease, border-color .22s ease, color .22s ease;
        }

        textarea { min-height: 96px; resize: vertical; }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(36, 84, 214, .14);
        }

        [data-theme="dark"] input:focus,
        [data-theme="dark"] select:focus,
        [data-theme="dark"] textarea:focus {
            box-shadow: 0 0 0 3px rgba(88, 166, 255, .15);
        }

        /* ─── Buttons ────────────────────────────────────────────────── */
        button,
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            width: auto;
            min-height: 40px;
            padding: .62rem .92rem;
            border: 1px solid transparent;
            border-radius: 8px;
            background: var(--accent);
            color: #fff;
            font: inherit;
            font-size: .9rem;
            font-weight: 750;
            line-height: 1.15;
            cursor: pointer;
            transition: background .2s ease;
        }

        button:hover { background: var(--accent-strong); }

        .btn-secondary {
            border-color: var(--border-strong);
            background: var(--btn-sec-bg);
            color: var(--btn-sec-color);
        }

        .btn-secondary:hover {
            border-color: var(--border-strong);
            background: var(--surface-muted);
            color: var(--heading);
        }

        .topbar-logout {
            min-height: 40px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            box-shadow: none;
        }

        .topbar-logout:hover {
            background: var(--surface-muted);
            color: var(--heading);
        }

        .btn-danger { background: var(--danger); color: #fff; }

        /* ─── Status messages ────────────────────────────────────────── */
        .status {
            padding: .75rem .85rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: .9rem;
        }

        .status.success { background: #edf8f2; color: var(--success); border: 1px solid #b9e3cd; }
        .status.error   { background: #fff0ef; color: var(--danger);  border: 1px solid #f2c1bd; }

        [data-theme="dark"] .status.success { background: #0d2118; border-color: #1a4a30; }
        [data-theme="dark"] .status.error   { background: #200f0f; border-color: #4a1a1a; }

        .flash-source { display: none !important; }

        /* ─── Table ──────────────────────────────────────────────────── */
        .table-wrap { width: 100%; overflow-x: auto; }

        .table { width: 100%; border-collapse: collapse; }

        .table th,
        .table td {
            padding: .72rem .7rem;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
            font-size: .9rem;
            color: var(--text);
        }

        .table th {
            color: var(--th-color);
            background: var(--th-bg);
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .05em;
            text-transform: uppercase;
            transition: background .22s ease, color .22s ease;
        }

        .table tr:hover td { background: var(--tr-hover); }

        /* ─── Chips ──────────────────────────────────────────────────── */
        .chip {
            display: inline-flex;
            align-items: center;
            max-width: 100%;
            min-height: 24px;
            border-radius: 999px;
            padding: .18rem .55rem;
            border: 1px solid var(--border);
            background: var(--chip-bg);
            color: var(--chip-color);
            font-size: .76rem;
            font-weight: 750;
            line-height: 1.2;
            text-transform: capitalize;
            transition: background .22s ease, color .22s ease, border-color .22s ease;
        }

        .muted { color: var(--muted); }

        /* ─── SweetAlert2 toasts ─────────────────────────────────────── */
        .swal2-popup.visiora-toast {
            width: min(92vw, 420px) !important;
            border-radius: 8px !important;
            border: 1px solid var(--toast-border) !important;
            background: var(--toast-bg) !important;
            color: var(--toast-title) !important;
            box-shadow: none !important;
            padding: .82rem .95rem !important;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif !important;
        }

        .swal2-popup.visiora-toast .swal2-title {
            margin: 0 !important;
            font-size: .93rem !important;
            line-height: 1.35 !important;
            font-weight: 700 !important;
            letter-spacing: 0 !important;
            color: var(--toast-title) !important;
        }

        .swal2-popup.visiora-toast .swal2-html-container {
            margin: .24rem 0 0 !important;
            color: var(--toast-body) !important;
            font-size: .84rem !important;
            line-height: 1.4 !important;
            text-align: left !important;
        }

        .swal2-popup.visiora-toast .swal2-icon {
            margin: .06rem .55rem .06rem .1rem !important;
            transform: scale(.78);
        }

        .swal2-popup.visiora-toast .swal2-timer-progress-bar {
            background: var(--accent) !important;
            opacity: .92 !important;
            height: .22rem !important;
        }

        .swal2-popup.visiora-toast.visiora-toast-paused .swal2-timer-progress-bar {
            opacity: .45 !important;
        }

        .swal2-container.swal2-top-end {
            padding-top: .9rem !important;
            padding-right: .9rem !important;
            z-index: 2000 !important;
        }

        /* ─── Responsive: tablet ─────────────────────────────────────── */
        @media (max-width: 980px) {
            .app-shell {
                grid-template-columns: 1fr;
                height: auto;
                min-height: 100vh;
                overflow: visible;
            }

            .app-sidebar {
                position: static;
                height: auto;
                min-height: 58px;
                border-right: 0;
                border-bottom: 1px solid var(--sidebar-border);
                flex-direction: row;
                flex-wrap: nowrap;
                justify-content: flex-start;
                align-items: center;
                overflow-x: auto;
                padding: .55rem .7rem;
                gap: 0.8rem;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            .app-sidebar::-webkit-scrollbar { display: none; }

            .sidebar-brand {
                flex-shrink: 0;
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: flex-start;
                width: auto;
                padding: 0;
                border: none;
                gap: 0.5rem;
            }

            .brand-mark { margin-bottom: 0; }

            .sidebar-nav {
                display: flex;
                flex-direction: row;
                flex-wrap: nowrap;
                width: auto;
                padding: 0;
                gap: 0.3rem;
                flex: 0 0 auto;
            }

            .sidebar-link {
                flex-shrink: 0;
                width: auto;
                flex-direction: row;
                gap: 0.5rem;
                padding: 0.4rem 0.8rem;
                white-space: nowrap;
            }

            .sidebar-label { font-size: 0.75rem; }

            .sidebar-foot {
                flex-shrink: 0;
                flex-direction: row;
                width: auto;
                margin-left: auto;
                padding: 0;
                gap: 0.4rem;
                border-top: 0;
            }

            .rail-btn,
            .theme-toggle {
                width: auto;
                padding: 0.4rem 0.8rem;
                white-space: nowrap;
            }

            .app-topbar  { position: static; }
            .app-workspace { height: auto; overflow: visible; }
            .section-grid  { grid-template-columns: 1fr; }
        }

        /* ─── Responsive: mobile ─────────────────────────────────────── */
        @media (max-width: 700px) {
            .brand-copy { display: none; }
            .sidebar-label { display: none; }
            
            .container,
            .app-content { padding: .85rem; }

            .app-topbar {
                align-items: flex-start;
                flex-direction: column;
                padding: .85rem;
            }

            .topbar-actions,
            .user-pill,
            .topbar-logout { width: 100%; }

            .topbar-actions { align-items: stretch; flex-direction: column; }

            .sidebar-nav { justify-content: flex-start; }

            .table th,
            .table td { padding: .62rem; }

            .page-header { flex-direction: column; }

            .page-actions { justify-content: stretch; width: 100%; }

            .page-actions .btn-secondary,
            .page-actions button { width: 100%; }
        }
    </style>

    <!-- <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> -->
</head>
<body>

@php
    $currentUser = auth()->user();

    $navItems = [
        ['label' => 'Dashboard',   'route' => 'icis.dashboard',          'active' => 'icis.dashboard',          'icon' => 'dashboard'],
    ];

    if (!$currentUser || $currentUser->role !== 'investigator') {
        $navItems[] = ['label' => 'Enrollment',  'route' => 'enrollment.create',        'active' => 'enrollment.*',            'icon' => 'enrollment'];
    }

    $navItems = array_merge($navItems, [
        ['label' => 'Watchlist',   'route' => 'icis.persons.index',       'active' => 'icis.persons.*',          'icon' => 'watchlist'],
        ['label' => 'Recognition', 'route' => 'icis.recognition.create',  'active' => 'icis.recognition.create', 'icon' => 'send'],
        ['label' => 'Live Review', 'route' => 'icis.recognition.live',    'active' => 'icis.recognition.live',   'icon' => 'live'],
        ['label' => 'Alerts',      'route' => 'icis.alerts.index',        'active' => 'icis.alerts.*',           'icon' => 'bell'],
        ['label' => 'Patrol',      'route' => 'icis.patrol.index',        'active' => 'icis.patrol.*',           'icon' => 'dashboard'],
    ]);

    if ($currentUser && $currentUser->role === 'investigator') {
        $navItems[] = ['label' => 'Confirmed Alerts', 'route' => 'icis.investigator.alerts', 'active' => 'icis.investigator.alerts', 'icon' => 'bell'];
    }

    $adminItems = [
        ['label' => 'Security Users', 'route' => 'staff.admin.users',   'active' => 'staff.admin.*',   'icon' => 'settings'],
        ['label' => 'Audit Log',       'route' => 'icis.audit.index',    'active' => 'icis.audit.*',    'icon' => 'audit'],
    ];

    $userInitials = $currentUser
        ? collect(explode(' ', trim($currentUser->name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
            ->implode('')
        : 'VI';
@endphp

@auth
    @php
        $hideMenu = request()->has('nomenu');
    @endphp
    <div class="app-shell" style="{{ $hideMenu ? 'grid-template-columns: 1fr;' : '' }}">
        @if(!$hideMenu)
        <aside class="app-sidebar" aria-label="Primary navigation">

            {{-- Brand --}}
            <div class="sidebar-brand">
                <span class="brand-mark" aria-label="VISIORA">
                    <svg viewBox="0 0 42 42" aria-hidden="true">
                        <path d="M9 13 30 3c4-2 8 4 4 7L15 21c-5 3-10-5-6-8Z" fill="currentColor"></path>
                        <path d="M7 27 24 18c4-2 8 4 4 7L12 35c-5 3-10-5-5-8Z" fill="currentColor" opacity=".9"></path>
                        <circle cx="28" cy="34" r="4" fill="currentColor"></circle>
                    </svg>
                </span>
                <div class="brand-copy">
                    <strong>VISIORA</strong>
                    <span>ICIS Console</span>
                </div>
            </div>

            {{-- Primary nav --}}
            <div class="sidebar-section-label">Operations</div>
            <nav class="sidebar-nav" aria-label="Operations">
                @foreach ($navItems as $item)
                    <a
                        class="sidebar-link @if (request()->routeIs($item['active'])) is-active @endif"
                        href="{{ route($item['route']) }}"
                        title="{{ $item['label'] }}"
                        aria-label="{{ $item['label'] }}"
                        @if (request()->routeIs($item['active'])) aria-current="page" @endif
                    >
                        <span class="nav-icon" aria-hidden="true">
                            @switch($item['icon'])
                                @case('dashboard')
                                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect></svg>
                                    @break
                                @case('enrollment')
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c1.5-4 4.2-6 8-6s6.5 2 8 6"></path></svg>
                                    @break
                                @case('watchlist')
                                    <svg viewBox="0 0 24 24"><path d="M5 4h14v16H5z"></path><path d="M8 8h8M8 12h8M8 16h5"></path></svg>
                                    @break
                                @case('send')
                                    <svg viewBox="0 0 24 24"><path d="m4 12 17-8-8 17-2-7-7-2Z"></path></svg>
                                    @break
                                @case('live')
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M4 12a8 8 0 0 1 16 0M7 12a5 5 0 0 1 10 0"></path></svg>
                                    @break
                                @case('bell')
                                    <svg viewBox="0 0 24 24"><path d="M18 16v-5a6 6 0 0 0-12 0v5l-2 3h20l-2-3Z"></path><path d="M9 21h6"></path></svg>
                                    @break
                                @case('settings')
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a8 8 0 0 0 .1-2l2-1.5-2-3.5-2.4 1a8 8 0 0 0-1.7-1L15 5h-4l-.4 3a8 8 0 0 0-1.7 1L6.5 8l-2 3.5 2 1.5a8 8 0 0 0 .1 2l-2 1.5 2 3.5 2.4-1a8 8 0 0 0 1.7 1l.4 3h4l.4-3a8 8 0 0 0 1.7-1l2.4 1 2-3.5-2.2-1.5Z"></path></svg>
                                    @break
                                @case('audit')
                                    <svg viewBox="0 0 24 24"><path d="M6 3h12v18H6z"></path><path d="M9 8h6M9 12h6M9 16h3"></path></svg>
                                    @break
                            @endswitch
                        </span>
                        <span class="sidebar-label">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            {{-- Admin nav --}}
            @if ($currentUser?->isAdmin())
                <div class="sidebar-section-label">Administration</div>
                <nav class="sidebar-nav" aria-label="Administration">
                    @foreach ($adminItems as $item)
                        <a
                            class="sidebar-link @if (request()->routeIs($item['active'])) is-active @endif"
                            href="{{ route($item['route']) }}"
                            title="{{ $item['label'] }}"
                            aria-label="{{ $item['label'] }}"
                            @if (request()->routeIs($item['active'])) aria-current="page" @endif
                        >
                            <span class="nav-icon" aria-hidden="true">
                                @switch($item['icon'])
                                    @case('settings')
                                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a8 8 0 0 0 .1-2l2-1.5-2-3.5-2.4 1a8 8 0 0 0-1.7-1L15 5h-4l-.4 3a8 8 0 0 0-1.7 1L6.5 8l-2 3.5 2 1.5a8 8 0 0 0 .1 2l-2 1.5 2 3.5 2.4-1a8 8 0 0 0 1.7 1l.4 3h4l.4-3a8 8 0 0 0 1.7-1l2.4 1 2-3.5-2.2-1.5Z"></path></svg>
                                        @break
                                    @case('audit')
                                        <svg viewBox="0 0 24 24"><path d="M6 3h12v18H6z"></path><path d="M9 8h6M9 12h6M9 16h3"></path></svg>
                                        @break
                                @endswitch
                            </span>
                            <span class="sidebar-label">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif

            {{-- Sidebar footer: avatar + sign out --}}
            <div class="sidebar-foot">
                <span class="rail-avatar" title="{{ $currentUser?->name }}">{{ $userInitials ?: 'VI' }}</span>

                {{-- Theme toggle --}}
                <button
                    class="theme-toggle"
                    id="theme-toggle"
                    type="button"
                    title="Toggle dark / light theme"
                    aria-label="Toggle dark/light theme"
                >
                    {{-- Moon icon: shown in light mode --}}
                    <svg class="icon-moon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                    {{-- Sun icon: shown in dark mode --}}
                    <svg class="icon-sun" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="5"/>
                        <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
                    </svg>
                    <span id="theme-label">Dark</span>
                </button>

                {{-- Sign out --}}
                <form method="POST" action="{{ route('staff.logout') }}" style="width:100%">
                    @csrf
                    <button class="rail-btn" type="submit" title="Sign Out" aria-label="Sign Out">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M10 17 15 12 10 7"></path>
                            <path d="M15 12H3"></path>
                            <path d="M14 4h5v16h-5"></path>
                        </svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </aside>
        @endif

        {{-- Main workspace --}}
        <div class="app-workspace">
            @if(!$hideMenu)
            <header class="app-topbar">
                <div class="topbar-title">
                    <span>Welcome {{ ucfirst($currentUser?->role) }} {{ explode(' ', trim($currentUser?->name))[0] ?? '' }}</span>
                    <strong>{{ $title ?? 'VISIORA ICIS Operations' }}</strong>
                </div>

                <div class="topbar-actions">
                    <div class="user-pill" title="Welcome {{ ucfirst($currentUser?->role) }} {{ $currentUser?->name }}">
                        <span class="user-avatar">{{ $userInitials ?: 'VI' }}</span>
                        <span class="user-meta">
                            <strong>{{ $currentUser?->name }}</strong>
                            <span>{{ method_exists($currentUser, 'roleLabel') ? $currentUser->roleLabel() : ucfirst($currentUser?->role) }}</span>
                        </span>
                    </div>
                </div>
            </header>
            @endif

            <main class="app-content">
                <div class="content-frame">
                    @if (session('status'))
                        <div class="status success flash-source" aria-hidden="true">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="status error flash-source" aria-hidden="true">
                            <strong>There were validation errors:</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

@else
    {{-- Guest / unauthenticated layout --}}
    <main class="container guest-content">
        @if (session('status'))
            <div class="status success flash-source" aria-hidden="true">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="status error flash-source" aria-hidden="true">
                <strong>There were validation errors:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
@endauth

@stack('scripts')

<script>
/* ── Theme engine ──────────────────────────────────────────────────────────
   Runs immediately (already applied on <html> above via inline script in
   <head>) and wires up the toggle button once the DOM is ready.
   localStorage key: 'visiora-theme'  values: 'light' | 'dark'
─────────────────────────────────────────────────────────────────────────── */
(function () {
    var STORAGE_KEY = 'visiora-theme';
    var html        = document.documentElement;

    function isDarkNow() {
        return html.getAttribute('data-theme') === 'dark';
    }

    function applyTheme(dark) {
        html.setAttribute('data-theme', dark ? 'dark' : 'light');
        localStorage.setItem(STORAGE_KEY, dark ? 'dark' : 'light');

        var lbl = document.getElementById('theme-label');
        if (lbl) lbl.textContent = dark ? 'Light' : 'Dark';
    }

    document.addEventListener('DOMContentLoaded', function () {
        /* Sync label text with current theme on page load */
        var lbl = document.getElementById('theme-label');
        if (lbl) lbl.textContent = isDarkNow() ? 'Light' : 'Dark';

        var btn = document.getElementById('theme-toggle');
        if (btn) {
            btn.addEventListener('click', function () {
                applyTheme(!isDarkNow());
            });
        }
    });
})();

/* ── SweetAlert2 toast notifications ──────────────────────────────────── */
(function () {
    var statusMessage = @json(session('status'));
    var errorMessages = @json($errors->all());

    if (!window.Swal) return;

    var toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 7000,
        timerProgressBar: true,
        customClass: { popup: 'visiora-toast' },
        didOpen: function (popup) {
            popup.addEventListener('mouseenter', function () {
                popup.classList.add('visiora-toast-paused');
                Swal.stopTimer();
            });
            popup.addEventListener('mouseleave', function () {
                popup.classList.remove('visiora-toast-paused');
                Swal.resumeTimer();
            });
        },
    });

    var toastItems = [];

    if (typeof statusMessage === 'string' && statusMessage.trim() !== '') {
        var normalized = statusMessage.toLowerCase();
        var icon = normalized.includes('already enrolled') ? 'warning' : 'success';
        toastItems.push({ icon: icon, title: statusMessage });
    }

    if (Array.isArray(errorMessages)) {
        errorMessages
            .filter(function (item) { return typeof item === 'string' && item.trim() !== ''; })
            .forEach(function (item) {
                toastItems.push({ icon: 'error', title: item, timer: 8500 });
            });
    }

    var delayMs = 0;
    toastItems.forEach(function (item) {
        window.setTimeout(function () { void toast.fire(item); }, delayMs);
        delayMs += 420;
    });
})();
</script>
</body>
</html>