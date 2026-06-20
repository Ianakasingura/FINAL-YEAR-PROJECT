@extends('layouts.app')

@section('title', $person->full_name . ' — Suspect Profile')

@section('content')
<style>
    .profile-hero {
        background: rgba(255, 255, 255, 0.65);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        position: relative;
        overflow: hidden;
    }
    .profile-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(circle at top right, rgba(59, 130, 246, 0.08), transparent 40%),
                    radial-gradient(circle at bottom left, rgba(147, 51, 234, 0.05), transparent 40%);
        z-index: -1;
    }
    .profile-avatar {
        width: 140px;
        height: 140px;
        border-radius: 1.25rem;
        object-fit: cover;
        border: 4px solid #ffffff;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    }
    .profile-avatar-placeholder {
        width: 140px;
        height: 140px;
        border-radius: 1.25rem;
        border: 4px solid #ffffff;
        box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        background: linear-gradient(135deg, #f8fafc, #e2e8f0);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .risk-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.3rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    .risk-critical { background: rgba(220,38,38,0.15); color: #fca5a5; border: 1px solid rgba(220,38,38,0.3); }
    .risk-high { background: rgba(249,115,22,0.15); color: #fdba74; border: 1px solid rgba(249,115,22,0.3); }
    .risk-medium { background: rgba(234,179,8,0.15); color: #fde047; border: 1px solid rgba(234,179,8,0.3); }
    .risk-low { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }
    .status-active { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }
    .status-inactive { background: rgba(156,163,175,0.15); color: #d1d5db; border: 1px solid rgba(156,163,175,0.3); }
    .status-archived { background: rgba(107,114,128,0.15); color: #9ca3af; border: 1px solid rgba(107,114,128,0.3); }
    .info-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 1rem;
        padding: 1.5rem;
        transition: all 0.3s ease;
    }
    .info-card:hover {
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        transform: translateY(-1px);
    }
    .face-grid-item {
        border-radius: 0.75rem;
        overflow: hidden;
        border: 2px solid #e5e7eb;
        aspect-ratio: 1;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
    }
    .face-grid-item:hover {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
        transform: scale(1.03);
    }
    .face-grid-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .face-grid-item .face-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(0,0,0,0.6), transparent);
        opacity: 0;
        transition: opacity 0.3s;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        padding-bottom: 0.75rem;
    }
    .face-grid-item:hover .face-overlay {
        opacity: 1;
    }
    .detection-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        padding: 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.3s ease;
    }
    .detection-card:hover {
        box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        border-color: #3b82f6;
    }
    .detection-probe {
        width: 56px;
        height: 56px;
        border-radius: 0.5rem;
        object-fit: cover;
        border: 2px solid #e5e7eb;
        flex-shrink: 0;
    }
    .stat-mini {
        text-align: center;
        padding: 1rem;
        border-radius: 0.75rem;
        background: #f8fafc;
        border: 1px solid #e5e7eb;
    }
    .stat-mini .stat-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
    }
    .stat-mini .stat-label {
        font-size: 0.7rem;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 600;
        margin-top: 0.35rem;
    }
    .alert-row {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        border: 1px solid #e5e7eb;
        transition: all 0.2s;
    }
    .alert-row:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .score-bar {
        height: 6px;
        border-radius: 999px;
        background: #e5e7eb;
        overflow: hidden;
    }
    .score-bar-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.6s ease;
    }
</style>

{{-- ===== HERO SECTION ===== --}}
<div class="profile-hero px-4 sm:px-8 py-10">
    <div class="container mx-auto relative z-10">
        {{-- Breadcrumb and Actions --}}
        <div class="mb-6 flex justify-between items-center">
            <a href="{{ route('icis.persons.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-blue-600 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Suspect Database
            </a>
            <a href="{{ route('icis.persons.journey', $person) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg transition-colors shadow-sm">
                📍 Generate Journey Timeline
            </a>
        </div>

        <div class="flex flex-col md:flex-row gap-6 items-start">
            {{-- Avatar --}}
            @if($person->primary_image_path)
                <img src="{{ route('storage.file', ['path' => $person->primary_image_path]) }}" alt="{{ $person->full_name }}" class="profile-avatar">
            @else
                <div class="profile-avatar-placeholder">
                    <svg class="w-16 h-16 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
            @endif

            {{-- Info --}}
            <div class="flex-1">
                <div class="flex flex-wrap items-center gap-3 mb-2">
                    <h1 class="text-3xl font-black text-gray-900 tracking-tight">{{ $person->full_name }}</h1>
                    <span class="risk-badge risk-{{ $person->risk_level }}">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        {{ ucfirst($person->risk_level) }} Risk
                    </span>
                    <span class="risk-badge status-{{ $person->status }}">{{ ucfirst($person->status) }}</span>
                </div>

                <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-600 font-medium mt-3">
                    <span class="flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Enrolled {{ $person->created_at->diffForHumans() }}
                    </span>
                </div>

                @if($person->notes)
                <p class="mt-4 text-sm text-gray-700 leading-relaxed max-w-2xl bg-gray-50/80 rounded-xl px-5 py-4 border border-gray-100 shadow-sm">
                    {{ $person->notes }}
                </p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="container mx-auto px-4 sm:px-8 py-8">
    {{-- ===== QUICK STATS TRACKERS ===== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="group bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:shadow-lg hover:border-blue-500 transition-all cursor-pointer relative overflow-hidden">
            <div class="absolute right-0 top-0 w-16 h-16 bg-blue-50 rounded-bl-full -z-10 group-hover:bg-blue-100 transition-colors"></div>
            <div class="text-3xl font-black text-gray-900 group-hover:text-blue-600 transition-colors">{{ $person->faceImages->count() }}</div>
            <div class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Face Samples</div>
        </div>
        <div class="group bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:shadow-lg hover:border-indigo-500 transition-all cursor-pointer relative overflow-hidden">
            <div class="absolute right-0 top-0 w-16 h-16 bg-indigo-50 rounded-bl-full -z-10 group-hover:bg-indigo-100 transition-colors"></div>
            <div class="text-3xl font-black text-gray-900 group-hover:text-indigo-600 transition-colors">{{ $person->detections->count() }}</div>
            <div class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Total Detections</div>
        </div>
        <div class="group bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:shadow-lg hover:border-green-500 transition-all cursor-pointer relative overflow-hidden">
            <div class="absolute right-0 top-0 w-16 h-16 bg-green-50 rounded-bl-full -z-10 group-hover:bg-green-100 transition-colors"></div>
            <div class="text-3xl font-black text-gray-900 group-hover:text-green-600 transition-colors">{{ $person->detections->where('matched', true)->count() }}</div>
            <div class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Confirmed Matches</div>
        </div>
        <div class="group bg-white border border-gray-200 rounded-xl p-5 shadow-sm hover:shadow-lg hover:border-red-500 transition-all cursor-pointer relative overflow-hidden">
            <div class="absolute right-0 top-0 w-16 h-16 bg-red-50 rounded-bl-full -z-10 group-hover:bg-red-100 transition-colors"></div>
            <div class="text-3xl font-black text-gray-900 group-hover:text-red-600 transition-colors">{{ $person->alerts->count() }}</div>
            <div class="text-xs font-bold text-gray-500 uppercase tracking-widest mt-1">Alerts Triggered</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- ===== LEFT COLUMN: PERSONAL INFO ===== --}}
        <div class="space-y-6">
            {{-- ===== PERSONAL INFO ===== --}}
            <div class="info-card h-full shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] border-white/40 dark:border-gray-700/50 bg-white/80 dark:bg-gray-800/70 backdrop-blur-md">
                <h2 class="text-lg font-black text-gray-900 dark:text-white flex items-center gap-2 mb-4 tracking-tight">
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/></svg>
                    Subject Details
                </h2>
                <dl class="space-y-4 text-base">
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Reference Number</dt>
                        <dd class="text-gray-900 dark:text-white font-mono font-bold bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-md">{{ $person->reference_number }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Full Name</dt>
                        <dd class="text-gray-900 dark:text-white font-black">{{ $person->full_name }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Date of Birth</dt>
                        <dd class="text-gray-900 dark:text-white font-bold">{{ $person->date_of_birth ? $person->date_of_birth->format('d/m/Y') : 'Not Provided' }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Sex</dt>
                        <dd class="text-gray-900 dark:text-white font-bold">{{ $person->sex ? ucfirst($person->sex) : 'Not Provided' }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Nationality</dt>
                        <dd class="text-gray-900 dark:text-white font-bold">{{ $person->nationality ?? 'Not Provided' }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Phone Number</dt>
                        <dd class="text-gray-900 dark:text-white font-bold">{{ $person->phone ?? 'Not Provided' }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">National ID Number</dt>
                        <dd class="text-gray-900 dark:text-white font-mono font-bold">{{ $person->national_id ?? 'Not Provided' }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Passport Number</dt>
                        <dd class="text-gray-900 dark:text-white font-mono font-bold">{{ $person->passport_number ?? 'Not Provided' }}</dd>
                    </div>
                    <div class="flex justify-between items-center py-2.5 border-b border-gray-100 dark:border-gray-700/50">
                        <dt class="text-gray-600 dark:text-gray-400 font-bold uppercase tracking-wider text-xs">Aliases</dt>
                        <dd class="text-gray-900 dark:text-white font-bold">{{ $person->aliases ?? 'Not Provided' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- ===== RIGHT COLUMN: FACE GALLERY ===== --}}
        <div class="space-y-6">
            <div class="info-card h-full">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Enrolled Face Samples
                    </h2>
                    <span class="text-xs font-bold text-gray-500 bg-gray-100 px-2.5 py-1 rounded-full">{{ $person->faceImages->count() }} Images</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @forelse ($person->faceImages as $image)
                        <div class="face-grid-item group">
                            <img src="{{ route('storage.file', ['path' => $image->image_path]) }}" alt="Face {{ $loop->iteration }}" loading="lazy" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\\'w-full h-full bg-slate-100 flex flex-col items-center justify-center text-slate-400\\'><i class=\\'fas fa-image text-2xl mb-1\\'></i><span class=\\'text-[10px] font-bold uppercase tracking-wider\\'>Image Broken</span></div>';">
                            <div class="face-overlay">
                                <span class="text-white text-[10px] font-bold tracking-widest uppercase bg-black/70 backdrop-blur-md px-2 py-1 rounded">Sample {{ $loop->iteration }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-12 text-center text-gray-400">
                            <svg class="w-10 h-10 mx-auto mb-2 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <p class="text-sm font-medium">No face samples stored.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>


    </div>
</div>
@endsection
