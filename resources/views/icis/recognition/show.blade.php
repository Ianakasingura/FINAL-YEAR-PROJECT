@extends('layouts.app')

@section('content')
    <div class="card">
        <div style="display:flex;gap:1rem;align-items:center;justify-content:space-between;flex-wrap:wrap;">
            <div>
                <h1>{{ $job->job_number }}</h1>
                <p>{{ $job->footageSource?->title }} | {{ ucfirst($job->status) }} | {{ number_format($job->frames_processed) }} frames</p>
            </div>
            <a class="btn-secondary" href="{{ route('icis.recognition.create') }}" style="text-decoration:none;">New Scan</a>
        </div>
        @if ($job->error_message)
            <div class="status error" style="display:block;">{{ $job->error_message }}</div>
        @endif
    </div>

    <div class="card">
        <h2>Candidate Scores</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Watchlist Profile</th>
                    <th>Score</th>
                    <th>Threshold</th>
                    <th>Matched</th>
                    <th>Alert</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($job->detections as $detection)
                    <tr>
                        <td>
                            @if ($detection->knownPerson)
                                <a href="{{ route('icis.persons.show', $detection->knownPerson) }}">{{ $detection->knownPerson->full_name }}</a>
                                <div class="muted">{{ $detection->knownPerson->reference_number }}</div>
                            @else
                                Unknown
                            @endif
                        </td>
                        <td>{{ $detection->score === null ? '-' : number_format($detection->score, 3) }}</td>
                        <td>{{ $detection->threshold === null ? '-' : number_format($detection->threshold, 3) }}</td>
                        <td><span class="chip">{{ $detection->matched ? 'yes' : 'no' }}</span></td>
                        <td>{{ $detection->alert?->status ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No detections recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
