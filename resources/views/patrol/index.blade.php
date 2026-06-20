@extends('layouts.app')

@section('content')
<div class="container">
    <div class="page-header" style="flex-direction: column; align-items: flex-start; gap: 0.5rem; padding-bottom: 1.5rem;">
        <h1 style="margin: 0; font-size: 1.75rem;">Patrol Management</h1>
        <p style="margin: 0;">Monitor suspect hotspots for today. Select an hour to see locations with multiple high-risk detections.</p>
    </div>

    <!-- Hour Selector -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <h3 style="margin-bottom: 1rem;">Select Timeframe (Today)</h3>
        <div style="display: flex; gap: 0.5rem; overflow-x: auto; padding-bottom: 0.5rem; scrollbar-width: thin;">
            @for($i = 0; $i < 24; $i++)
                <a href="{{ route('icis.patrol.index', ['hour' => $i]) }}" 
                   class="chip"
                   style="text-decoration: none; padding: 0.5rem 1rem; font-size: 0.9rem; border-radius: 8px; {{ $hour == $i ? 'background: var(--accent); color: white; border-color: var(--accent);' : 'background: var(--surface-muted); color: var(--text); border-color: var(--border);' }}">
                    {{ str_pad($i, 2, '0', STR_PAD_LEFT) }}:00
                </a>
            @endfor
        </div>
    </div>

    <div class="section-grid">
        @forelse($locations as $loc => $data)
            <div class="card {{ $data['is_hotspot'] ? 'hotspot-card' : '' }}" style="{{ $data['is_hotspot'] ? 'border-color: var(--danger); box-shadow: 0 0 15px rgba(180, 35, 24, 0.15);' : '' }}">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                    <h2 style="margin:0; display:flex; align-items:center; gap:0.5rem;">
                        <svg style="width:24px; height:24px; color: {{ $data['is_hotspot'] ? 'var(--danger)' : 'var(--muted)' }};" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        {{ $loc }}
                    </h2>
                    @if($data['is_hotspot'])
                        <span class="chip" style="background: #fff0ef; color: var(--danger); border-color: #f2c1bd; font-size: 0.8rem; padding: 0.3rem 0.6rem;">
                            <svg style="width:14px; height:14px; margin-right: 0.2rem;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            Hotspot: {{ $data['burst_count'] }} suspects in {{ $burstMinutes }} mins
                        </span>
                    @endif
                </div>
                
                <p style="margin-bottom: 1rem;">Total high-risk detections this hour: <strong style="color: var(--heading);">{{ count($data['detections']) }}</strong></p>
                
                <div class="table-wrap">
                    <table class="table" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Suspect</th>
                                <th>Risk Level</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($data['detections'] as $det)
                            <tr>
                                <td style="font-family: monospace; font-size: 0.85rem; padding-top: 0.85rem;">{{ $det->created_at->format('H:i') }}</td>
                                <td style="padding-top: 0.85rem; font-weight: 600;">{{ $det->knownPerson->full_name ?? 'Unknown' }}</td>
                                <td style="padding-top: 0.65rem;">
                                    <span class="chip" style="{{ $det->knownPerson->risk_level === 'critical' ? 'background: #b42318; color: #fff; border:none;' : 'background: #9a5b13; color: #fff; border:none;' }}">
                                        {{ strtoupper($det->knownPerson->risk_level) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card wide" style="text-align: center; padding: 4rem 1rem; border-style: dashed; background: transparent; box-shadow: none;">
                <svg style="width:48px; height:48px; color: var(--muted); margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <h3 class="muted" style="margin:0;">No high-risk suspect detections recorded in this hour.</h3>
                <p style="margin-top: 0.5rem; font-size: 0.9rem;">Select another hour or check back later.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
