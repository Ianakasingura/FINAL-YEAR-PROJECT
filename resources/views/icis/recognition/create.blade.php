@extends('layouts.app')

@section('title', 'Search Suspects')

@section('content')
{{-- Inline keyframe animations for the high-tech UI --}}
<style>
    @keyframes borderDash {
        0%   { stroke-dashoffset: 0; }
        100% { stroke-dashoffset: -20; }
    }
    @keyframes scanLine {
        0%   { top: 0%; opacity: 1; }
        50%  { opacity: 0.6; }
        100% { top: 100%; opacity: 0; }
    }
    @keyframes progressPulse {
        0%, 100% { opacity: 1; }
        50%      { opacity: 0.65; }
    }
    @keyframes progressScan {
        0%   { left: -30%; }
        100% { left: 130%; }
    }
    @keyframes iconFloat {
        0%, 100% { transform: translateY(0); }
        50%      { transform: translateY(-6px); }
    }
    @keyframes glowPulse {
        0%, 100% { box-shadow: 0 0 8px rgba(59,130,246,0.15); }
        50%      { box-shadow: 0 0 20px rgba(59,130,246,0.35); }
    }
    @keyframes gridPan {
        0%   { background-position: 0 0; }
        100% { background-position: 40px 40px; }
    }
    .animate-border-dash svg rect { animation: borderDash 0.6s linear infinite; }
    .animate-icon-float { animation: iconFloat 3s ease-in-out infinite; }
    .animate-glow-pulse { animation: glowPulse 2.5s ease-in-out infinite; }
    .upload-zone:hover .animate-icon-float { animation-duration: 1.8s; }
    .progress-scan-line {
        position: absolute; top: 0; width: 30%; height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
        animation: progressScan 1.8s ease-in-out infinite;
    }
    .progress-bar-pulse { animation: progressPulse 1.5s ease-in-out infinite; }
    .header-grid-overlay {
        background-image:
            linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
        background-size: 40px 40px;
        animation: gridPan 8s linear infinite;
    }
    .scan-line-effect {
        position: absolute; left: 0; width: 100%; height: 2px;
        background: linear-gradient(90deg, transparent, rgba(59,130,246,0.6), rgba(147,51,234,0.5), transparent);
        animation: scanLine 3s ease-in-out infinite;
        pointer-events: none;
    }
</style>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    {{-- ═══════════════════════════════════════════════════════════════════
         PAGE HEADER — gradient strip with grid overlay
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="relative overflow-hidden rounded-2xl bg-white/60 dark:bg-gray-800/60 backdrop-blur-2xl border border-gray-200/60 dark:border-gray-700/50 px-6 py-5 shadow-sm">
        <div class="absolute -top-20 -right-20 w-72 h-72 bg-blue-100/40 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 z-10">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-50 border border-blue-100">
                    <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0119.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 004.5 10.5a48.667 48.667 0 00-1.284 8.395M14.745 16.337A7.5 7.5 0 0012 10.5a7.5 7.5 0 00-4.243 1.318M12 10.5a2.25 2.25 0 00-2.25 2.25c0 1.25.21 2.45.596 3.575M12 10.5c1.242 0 2.25 1.008 2.25 2.25 0 1.358-.236 2.665-.67 3.879"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-gray-900 tracking-tight">Search Suspects</h1>
                    <p class="text-blue-600/70 text-xs font-semibold uppercase tracking-wider mt-0.5">VISIORA ICIS — Biometric Intelligence</p>
                </div>
            </div>
            <a href="{{ route('icis.dashboard') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 hover:text-blue-600 text-sm font-semibold transition-all shadow-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                Back to Dashboard
            </a>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════
         MAIN CARD — glassmorphism panel
    ═══════════════════════════════════════════════════════════════════ --}}
    <div class="relative bg-white/80 dark:bg-gray-900/70 backdrop-blur-xl rounded-2xl shadow-2xl border border-gray-200/60 dark:border-gray-700/50 overflow-hidden">
        {{-- Top accent bar --}}
        <div class="h-1 bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500"></div>

        <div class="p-5 sm:p-6">
            {{-- Description --}}
            <div class="mb-5">
                <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed max-w-2xl">
                    Upload an image or video from the crime scene. The system will extract faces and match them against the suspect database.
                </p>
            </div>

            {{-- ─── Segmented Tab Control ─── --}}
            <div class="mb-5">
                <div class="inline-flex items-center p-1 rounded-xl bg-gray-100/80 dark:bg-gray-800/80 backdrop-blur-sm border border-gray-200/50 dark:border-gray-700/50">
                    <button id="imageTab"
                        class="relative px-5 py-2 text-sm font-semibold rounded-lg transition-all duration-300 focus:outline-none
                        bg-white dark:bg-gray-700 text-blue-700 dark:text-blue-300 shadow-md animate-glow-pulse">
                        <span class="relative z-10 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.41a2.25 2.25 0 013.182 0l2.909 2.91M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                            Image Search
                        </span>
                    </button>
                    <button id="videoTab"
                        class="relative px-5 py-2 text-sm font-semibold rounded-lg transition-all duration-300 focus:outline-none
                        text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <span class="relative z-10 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z"/></svg>
                            Video Search
                        </span>
                    </button>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════
                 IMAGE SEARCH FORM
            ═══════════════════════════════════════════════════════════ --}}
            <div id="imageSearchForm" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Reference Photograph</label>
                    <div class="flex items-center justify-center w-full">
                        <label class="upload-zone group relative flex flex-col items-center justify-center w-full h-32 rounded-xl cursor-pointer
                                      bg-gradient-to-br from-blue-50/50 to-indigo-50/50 dark:from-blue-950/20 dark:to-indigo-950/20
                                      border-2 border-dashed border-blue-300/50 dark:border-blue-700/40
                                      hover:border-blue-400 dark:hover:border-blue-500
                                      transition-all duration-300">

                            <div class="flex flex-col items-center justify-center gap-2 px-6 text-center">
                                <div class="animate-icon-float flex items-center justify-center w-10 h-10 rounded-xl bg-blue-100/80 dark:bg-blue-900/40 group-hover:bg-blue-200/80 dark:group-hover:bg-blue-800/50 transition-colors duration-300">
                                    <svg class="w-5 h-5 text-blue-500 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        <span class="font-bold text-blue-600 dark:text-blue-400">Click to upload</span> or drag and drop
                                    </p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">JPEG, PNG, JPG (Max 200MB)</p>
                                </div>
                            </div>
                            <input type="file" id="searchPhoto" accept="image/*" class="hidden" />
                        </label>
                    </div>
                    <div id="imageFileName" class="hidden mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-blue-50/80 dark:bg-blue-900/30 border border-blue-200/50 dark:border-blue-800/40 text-sm text-blue-700 dark:text-blue-300">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.41a2.25 2.25 0 013.182 0l2.909 2.91M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                        <span id="imageFileNameText" class="truncate"></span>
                    </div>
                </div>
                <div>
                    <button id="runImageSearch"
                        class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg
                               bg-gradient-to-r from-blue-600 to-indigo-600
                               hover:from-blue-700 hover:to-indigo-700
                               text-white font-bold text-sm
                               shadow-lg shadow-blue-500/25 hover:shadow-xl hover:shadow-blue-500/40
                               transition-all duration-300 active:scale-[0.98]
                               focus:outline-none focus:ring-2 focus:ring-blue-500/50 focus:ring-offset-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                        </svg>
                        Run Image Search
                    </button>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════
                 VIDEO SEARCH FORM (hidden by default)
            ═══════════════════════════════════════════════════════════ --}}
            <div id="videoSearchForm" class="hidden space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Upload Video File</label>
                    <div class="flex items-center justify-center w-full">
                        <label class="upload-zone group relative flex flex-col items-center justify-center w-full h-32 rounded-xl cursor-pointer
                                      bg-gradient-to-br from-emerald-50/50 to-teal-50/50 dark:from-emerald-950/20 dark:to-teal-950/20
                                      border-2 border-dashed border-emerald-300/50 dark:border-emerald-700/40
                                      hover:border-emerald-400 dark:hover:border-emerald-500
                                      transition-all duration-300">

                            <div class="flex flex-col items-center justify-center gap-2 px-6 text-center">
                                <div class="animate-icon-float flex items-center justify-center w-10 h-10 rounded-xl bg-emerald-100/80 dark:bg-emerald-900/40 group-hover:bg-emerald-200/80 dark:group-hover:bg-emerald-800/50 transition-colors duration-300">
                                    <svg class="w-5 h-5 text-emerald-500 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">Click to upload</span> or drag and drop
                                    </p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">MP4, AVI, MOV (Max 200MB)</p>
                                </div>
                            </div>
                            <input type="file" id="searchVideo" accept="video/mp4, video/avi, video/mov" class="hidden" />
                        </label>
                    </div>
                    <div id="videoFileName" class="hidden mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-50/80 dark:bg-emerald-900/30 border border-emerald-200/50 dark:border-emerald-800/40 text-sm text-emerald-700 dark:text-emerald-300">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z"/></svg>
                        <span id="videoFileNameText" class="truncate"></span>
                    </div>
                    <div class="mt-3 flex items-start gap-2 px-4 py-2.5 rounded-xl bg-amber-50/80 dark:bg-amber-900/20 border border-amber-200/50 dark:border-amber-800/30">
                        <svg class="w-4 h-4 text-amber-500 dark:text-amber-400 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                        <p class="text-xs text-amber-700 dark:text-amber-400 font-medium leading-relaxed">
                            The AI will scan frames sequentially. This may take a few minutes.
                        </p>
                    </div>
                </div>
                <div>
                    <button id="runVideoSearch"
                        class="group w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg
                               bg-gradient-to-r from-emerald-600 to-teal-600
                               hover:from-emerald-700 hover:to-teal-700
                               text-white font-bold text-sm
                               shadow-lg shadow-emerald-500/25 hover:shadow-xl hover:shadow-emerald-500/40
                               transition-all duration-300 active:scale-[0.98]
                               focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:ring-offset-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/>
                        </svg>
                        Analyze Video
                    </button>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════
                 PROGRESS BAR — with scanning animation
            ═══════════════════════════════════════════════════════════ --}}
            <div id="progressContainer" class="hidden mt-6">
                <div class="relative p-4 rounded-xl bg-gray-50/80 dark:from-gray-800/60 border border-gray-200/60 dark:border-gray-700/50">
                    <div class="flex justify-between items-center text-sm font-semibold mb-2">
                        <span id="progressStatus" class="text-gray-700 dark:text-gray-200">Processing...</span>
                        <span id="progressPercent" class="text-blue-600 dark:text-blue-400 font-bold tabular-nums">0%</span>
                    </div>
                    <div class="relative w-full h-2 bg-gray-200/80 dark:bg-gray-700/80 rounded-full overflow-hidden">
                        <div id="progressBar"
                             class="progress-bar-pulse absolute top-0 left-0 h-full rounded-full transition-all duration-300 ease-out bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500"
                             style="width: 0%">
                            <div class="progress-scan-line"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ═══════════════════════════════════════════════════════════
                 RESULTS CONTAINER
            ═══════════════════════════════════════════════════════════ --}}
            <div id="resultsContainer" class="hidden mt-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Search Results</h3>
                        <span id="resultsCount" class="text-xs text-gray-500 dark:text-gray-400 font-medium"></span>
                    </div>
                </div>
                <div id="searchResults" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div class="col-span-full py-10 text-center rounded-xl bg-gray-50/50 dark:bg-gray-800/30 border border-dashed border-gray-200/60 dark:border-gray-700/40">
                        <svg class="w-8 h-8 mx-auto mb-3 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <p class="text-sm text-gray-500 dark:text-gray-400 font-medium">No search executed yet.</p>
                    </div>
                </div>
            </div>

        </div>{{-- /p-6 --}}
    </div>{{-- /main card --}}
</div>{{-- /max-w-6xl --}}

{{-- ═══════════════════════════════════════════════════════════════════
     PROFILE MODAL
═══════════════════════════════════════════════════════════════════ --}}
<div id="profileModal" class="fixed inset-0 z-[9999] hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900/80 backdrop-blur-sm transition-opacity"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-900 text-left shadow-2xl transition-all w-full max-w-5xl h-[85vh] flex flex-col border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-900">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <i class="fas fa-id-badge text-blue-500"></i> Suspect Profile
                    </h3>
                    <button type="button" onclick="closeProfileModal()" class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 focus:outline-none bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 rounded-lg p-2 transition-colors">
                        <span class="sr-only">Close</span>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </button>
                </div>
                <div class="flex-grow w-full h-full bg-white dark:bg-gray-950 relative">
                    <div id="modalLoader" class="absolute inset-0 flex flex-col items-center justify-center bg-white dark:bg-gray-950 z-10">
                        <svg class="animate-spin h-8 w-8 text-blue-600 mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span class="text-sm text-gray-500 font-medium">Loading profile securely...</span>
                    </div>
                    <iframe id="profileIframe" src="" class="w-full h-full border-0" onload="document.getElementById('modalLoader').style.display='none'"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // File name display
    const photoInput = document.getElementById('searchPhoto');
    const imageFileNameDiv = document.getElementById('imageFileName');
    const imageFileNameText = document.getElementById('imageFileNameText');
    const videoInput = document.getElementById('searchVideo');
    const videoFileNameDiv = document.getElementById('videoFileName');
    const videoFileNameText = document.getElementById('videoFileNameText');

    photoInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            imageFileNameText.textContent = this.files[0].name;
            imageFileNameDiv.classList.remove('hidden');
        } else {
            imageFileNameDiv.classList.add('hidden');
        }
    });

    videoInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            videoFileNameText.textContent = this.files[0].name;
            videoFileNameDiv.classList.remove('hidden');
        } else {
            videoFileNameDiv.classList.add('hidden');
        }
    });

    const imageTab = document.getElementById('imageTab');
    const videoTab = document.getElementById('videoTab');
    const imageForm = document.getElementById('imageSearchForm');
    const videoForm = document.getElementById('videoSearchForm');
    const runImageBtn = document.getElementById('runImageSearch');
    const runVideoBtn = document.getElementById('runVideoSearch');
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    const progressStatus = document.getElementById('progressStatus');
    const progressPercent = document.getElementById('progressPercent');
    const resultsContainer = document.getElementById('resultsContainer');
    const searchResultsBody = document.getElementById('searchResults');
    const resultsCountSpan = document.getElementById('resultsCount');

    // Tab switching
    imageTab.addEventListener('click', () => {
        imageTab.classList.add('bg-white', 'dark:bg-gray-700', 'text-blue-700', 'dark:text-blue-300', 'shadow-md', 'animate-glow-pulse');
        imageTab.classList.remove('text-gray-500', 'dark:text-gray-400');
        videoTab.classList.remove('bg-white', 'dark:bg-gray-700', 'text-blue-700', 'dark:text-blue-300', 'shadow-md', 'animate-glow-pulse');
        videoTab.classList.add('text-gray-500', 'dark:text-gray-400');
        imageForm.classList.remove('hidden');
        videoForm.classList.add('hidden');
        // Reset results when switching tabs
        resultsContainer.classList.add('hidden');
        searchResultsBody.innerHTML = '<div class="col-span-full py-16 text-center rounded-2xl bg-gray-50/50 dark:bg-gray-800/30 border-2 border-dashed border-gray-200/60 dark:border-gray-700/40"><svg class="w-12 h-12 mx-auto mb-4 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg><p class="text-gray-500 dark:text-gray-400 font-medium">No search executed yet.</p></div>';
    });

    videoTab.addEventListener('click', () => {
        videoTab.classList.add('bg-white', 'dark:bg-gray-700', 'text-blue-700', 'dark:text-blue-300', 'shadow-md', 'animate-glow-pulse');
        videoTab.classList.remove('text-gray-500', 'dark:text-gray-400');
        imageTab.classList.remove('bg-white', 'dark:bg-gray-700', 'text-blue-700', 'dark:text-blue-300', 'shadow-md', 'animate-glow-pulse');
        imageTab.classList.add('text-gray-500', 'dark:text-gray-400');
        videoForm.classList.remove('hidden');
        imageForm.classList.add('hidden');
        resultsContainer.classList.add('hidden');
        searchResultsBody.innerHTML = '<div class="col-span-full py-16 text-center rounded-2xl bg-gray-50/50 dark:bg-gray-800/30 border-2 border-dashed border-gray-200/60 dark:border-gray-700/40"><svg class="w-12 h-12 mx-auto mb-4 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg><p class="text-gray-500 dark:text-gray-400 font-medium">No search executed yet.</p></div>';
    });

    function showProgress(message, percent) {
        progressContainer.classList.remove('hidden');
        progressStatus.innerText = message;
        progressBar.style.width = percent + '%';
        progressPercent.innerText = percent + '%';
    }

    function hideProgress() {
        progressContainer.classList.add('hidden');
        progressBar.style.width = '0%';
        progressPercent.innerText = '0%';
    }

    function openProfileModal(url) {
        document.getElementById('modalLoader').style.display = 'flex';
        document.getElementById('profileIframe').src = url;
        document.getElementById('profileModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
    }

    function closeProfileModal() {
        document.getElementById('profileModal').classList.add('hidden');
        document.getElementById('profileIframe').src = '';
        document.body.style.overflow = '';
    }

    function displayResults(matches) {
        resultsContainer.classList.remove('hidden');
        if (!matches || matches.length === 0) {
            searchResultsBody.innerHTML = '<div class="col-span-full py-12 text-center text-gray-500 bg-gray-50 dark:bg-gray-800/50 rounded-xl border border-dashed border-gray-200 dark:border-gray-700"><i class="fas fa-fingerprint text-3xl mb-3 text-gray-300 dark:text-gray-600"></i><p>No matches found in the database.</p></div>';
            resultsCountSpan.textContent = '';
            return;
        }
        resultsCountSpan.textContent = `${matches.length} result(s) found`;
        let html = '';
        matches.forEach(m => {
            const probeImgHtml = m.probe_image 
                ? `<img src="${escapeHtml(m.probe_image)}" alt="Probe" class="w-full h-full object-cover" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\\'w-full h-full bg-slate-800 flex flex-col items-center justify-center text-slate-300\\'><i class=\\'fas fa-user-secret text-3xl mb-1\\'></i><span class=\\'text-[10px] font-bold uppercase tracking-wider\\'>Image Unavailable</span></div>';">`
                : `<div class="w-full h-full bg-slate-800 flex flex-col items-center justify-center text-slate-300"><i class="fas fa-user-secret text-3xl mb-1"></i><span class="text-[10px] font-bold uppercase tracking-wider">Image Unavailable</span></div>`;
            const suspectImgHtml = m.suspect_image 
                ? `<img src="${escapeHtml(m.suspect_image)}" alt="Suspect" class="w-full h-full object-cover" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\\'w-full h-full bg-slate-800 flex flex-col items-center justify-center text-slate-300\\'><i class=\\'fas fa-user text-3xl mb-1\\'></i><span class=\\'text-[10px] font-bold uppercase tracking-wider\\'>Image Unavailable</span></div>';">`
                : `<div class="w-full h-full bg-slate-800 flex flex-col items-center justify-center text-slate-300"><i class="fas fa-user text-3xl mb-1"></i><span class="text-[10px] font-bold uppercase tracking-wider">Image Unavailable</span></div>`;
                
            html += `
                <div class="bg-white dark:bg-gray-800 rounded-xl overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 border border-gray-200 dark:border-gray-700 flex flex-col">
                    <div class="grid grid-cols-2 h-48 bg-gray-100 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 shrink-0 overflow-hidden relative">
                        <div class="relative group h-full overflow-hidden bg-gray-900 flex items-center justify-center">
                            ${probeImgHtml}
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                                <span class="text-white text-xs font-bold uppercase tracking-wider bg-black/50 px-2 py-1 rounded">Crime Scene</span>
                            </div>
                        </div>
                        <div class="relative group h-full overflow-hidden bg-gray-800 flex items-center justify-center border-l border-gray-700">
                            ${suspectImgHtml}
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none">
                                <span class="text-white text-xs font-bold uppercase tracking-wider bg-black/50 px-2 py-1 rounded">Database</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-5 flex-grow flex flex-col">
                        <div class="flex flex-wrap justify-between items-start gap-2 mb-3">
                            <div class="min-w-0 flex-1">
                                <h4 class="text-lg font-bold text-gray-900 dark:text-white leading-tight break-words">${escapeHtml(m.name)}</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">Ref: ${escapeHtml(m.reference || 'N/A')}</p>
                            </div>
                            <div class="flex-shrink-0">
                                <span class="inline-flex items-center px-2 py-1.5 rounded-md text-xs font-bold whitespace-nowrap ${m.score >= 80 ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'}">
                                    <i class="fas fa-fingerprint mr-1"></i> ${m.score}% Match
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <div class="flex justify-between text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                <span>Confidence</span>
                                <span>${m.score}%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-gray-700">
                                <div class="h-1.5 rounded-full transition-all duration-1000 ${m.score >= 80 ? 'bg-green-500' : 'bg-yellow-500'}" style="width: ${m.score}%"></div>
                            </div>
                        </div>

                        <div class="mt-auto pt-4 border-t border-gray-100 dark:border-gray-700 flex flex-wrap gap-2 justify-between items-center">
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap"><i class="far fa-calendar-alt mr-1"></i> Added: ${m.date}</span>
                            <button onclick="openProfileModal('/persons/${m.id}?nomenu=1')" class="text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 px-3 py-1.5 rounded-lg shadow-sm shadow-blue-500/30 transition-all active:scale-95 whitespace-nowrap flex-shrink-0">
                                View Profile <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        searchResultsBody.innerHTML = html;
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    // Image search
    runImageBtn.addEventListener('click', async () => {
        if (!photoInput.files || photoInput.files.length === 0) {
            alert('Please select a reference photo first.');
            return;
        }
        const formData = new FormData();
        formData.append('file', photoInput.files[0]);
        formData.append('type', 'image');

        showProgress('Uploading and analyzing image...', 20);
        try {
            const response = await fetch('{{ route("icis.recognition.search") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: formData
            });
            showProgress('Processing matches...', 80);
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.error || 'Search failed');
            }
            showProgress('Complete!', 100);
            displayResults(data.matches);
        } catch (err) {
            alert('Error: ' + err.message);
            searchResultsBody.innerHTML = `<div class="col-span-full py-12 text-center text-red-500 bg-red-50 dark:bg-red-900/20 rounded-xl border border-red-200 dark:border-red-800"><i class="fas fa-exclamation-triangle text-3xl mb-3"></i><p>Error: ${escapeHtml(err.message)}</p></div>`;
            resultsContainer.classList.remove('hidden');
        } finally {
            setTimeout(hideProgress, 1000);
        }
    });

    // Video search
    runVideoBtn.addEventListener('click', async () => {
        if (!videoInput.files || videoInput.files.length === 0) {
            alert('Please select a video file first.');
            return;
        }
        const formData = new FormData();
        formData.append('file', videoInput.files[0]);
        formData.append('type', 'video');

        showProgress('Uploading and extracting frames...', 30);
        try {
            const response = await fetch('{{ route("icis.recognition.search") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: formData
            });
            showProgress('Analyzing frames...', 70);
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.error || 'Video search failed');
            }
            showProgress('Complete!', 100);
            displayResults(data.matches);
        } catch (err) {
            alert('Error: ' + err.message);
            searchResultsBody.innerHTML = `<div class="col-span-full py-12 text-center text-red-500 bg-red-50 dark:bg-red-900/20 rounded-xl border border-red-200 dark:border-red-800"><i class="fas fa-exclamation-triangle text-3xl mb-3"></i><p>Error: ${escapeHtml(err.message)}</p></div>`;
            resultsContainer.classList.remove('hidden');
        } finally {
            setTimeout(hideProgress, 1000);
        }
    });
</script>
@endsection