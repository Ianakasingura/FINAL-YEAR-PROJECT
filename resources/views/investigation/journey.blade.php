@extends('layouts.app')

@section('content')
<style>
    .timeline-container {
        position: relative;
        padding-left: 2rem;
        margin-top: 2rem;
    }
    .timeline-container::before {
        content: '';
        position: absolute;
        top: 0;
        bottom: 0;
        left: 0;
        width: 4px;
        background: var(--border-strong);
        border-radius: 999px;
    }
    .timeline-node {
        position: relative;
        margin-bottom: 2.5rem;
    }
    .timeline-node::before {
        content: '';
        position: absolute;
        left: -2.35rem;
        top: 0.25rem;
        width: 1.1rem;
        height: 1.1rem;
        background: var(--accent);
        border: 3px solid var(--surface);
        border-radius: 50%;
        box-shadow: 0 0 0 3px rgba(36, 84, 214, 0.2);
        z-index: 2;
    }
    .timeline-content {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: var(--shadow);
        transition: transform 0.2s;
    }
    .timeline-content:hover {
        transform: translateX(5px);
        border-color: var(--accent);
    }
    .timeline-time {
        font-weight: 800;
        color: var(--accent);
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .timeline-location {
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--heading);
        margin-bottom: 0.75rem;
    }
    .timeline-image {
        width: 100%;
        max-width: 320px;
        border-radius: 8px;
        border: 1px solid var(--border);
        aspect-ratio: 16/9;
        object-fit: cover;
    }
</style>

<div class="container">
    <div class="page-header" style="flex-direction: column; align-items: flex-start; gap: 0.5rem; padding-bottom: 1.5rem;">
        <div class="mb-2">
            <a href="{{ route('icis.persons.show', $person) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-accent transition-colors">
                <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Suspect Profile
            </a>
        </div>
        <h1 style="margin: 0; font-size: 1.75rem; display:flex; align-items:center; gap:0.5rem;">
            📍 Suspect Journey Timeline
        </h1>
        <p style="margin: 0;">Tracking movements for <strong>{{ $person->full_name }}</strong> over the last 72 hours.</p>
    </div>

    @if($detections->isEmpty())
        <div class="card wide" style="text-align: center; padding: 4rem 1rem; border-style: dashed; background: transparent; box-shadow: none;">
            <svg style="width:48px; height:48px; color: var(--muted); margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h3 class="muted" style="margin:0;">No tracking data available</h3>
            <p style="margin-top: 0.5rem; font-size: 0.9rem;">This suspect has not been detected by any cameras in the last 72 hours.</p>
        </div>
    @else
        <div class="timeline-container">
            @foreach($detections as $detection)
                <div class="timeline-node">
                    <div class="timeline-content">
                        <div class="timeline-time">
                            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            {{ $detection->created_at->format('l, F j, Y - H:i:s') }}
                        </div>
                        <div class="timeline-location">
                            @php
                                $fs = $detection->recognitionJob->footageSource ?? null;
                                $cameraName = $fs ? ($fs->location ?: $fs->title) : 'Unknown Camera';
                                if (!$fs && isset($detection->metadata['source']) && $detection->metadata['source'] === 'live_camera') {
                                    $cameraName = $detection->metadata['location'] ?? 'Live Camera Feed';
                                }
                            @endphp
                            📸 {{ $cameraName }}
                        </div>
                        @if($detection->probe_image_path)
                            <img src="{{ route('storage.file', ['path' => $detection->probe_image_path]) }}" alt="Probe Image" class="timeline-image" onerror="this.style.display='none'">
                        @endif
                        <div style="margin-top: 0.75rem;">
                            <span class="chip" style="background: var(--surface-muted);">Match Score: {{ number_format($detection->score * 100, 1) }}%</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
