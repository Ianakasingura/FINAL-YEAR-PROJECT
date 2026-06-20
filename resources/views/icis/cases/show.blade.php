@extends('layouts.app')

@section('content')
    <div class="card">
        <div style="display:flex;gap:1rem;align-items:center;justify-content:space-between;flex-wrap:wrap;">
            <div>
                <h1>{{ $case->case_number }}</h1>
                <p>{{ $case->title }} | {{ ucfirst($case->status) }} | Assigned to {{ $case->assignee?->name ?? 'unassigned' }}</p>
            </div>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <a class="btn-secondary" href="{{ route('icis.cases.index') }}" style="text-decoration:none;">Back</a>
                @if ($case->status === \App\Models\IncidentCase::STATUS_OPEN)
                    <form method="POST" action="{{ route('icis.cases.close', $case) }}">
                        @csrf
                        <button type="submit" class="btn-danger">Close Case</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2>Incident Details</h2>
            <p><strong>Location:</strong> {{ $case->incident_location ?: '-' }}</p>
            <p><strong>Date:</strong> {{ $case->incident_date?->format('Y-m-d') ?: '-' }}</p>
            <p><strong>Time:</strong> {{ $case->incident_time ?: '-' }}</p>
            <p><strong>People involved:</strong> {{ $case->people_involved ?: '-' }}</p>
            @if ($case->summary)
                <p>{{ $case->summary }}</p>
            @endif
        </div>

        <div class="card">
            <h2>Case Evidence</h2>
            <p>Recognition alerts linked to this case remain candidate evidence until reviewed by a human investigator.</p>
        </div>
    </div>

    <div class="card">
        <h2>Linked Alerts</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Person</th>
                    <th>Job</th>
                    <th>Score</th>
                    <th>Status</th>
                    <th>Reviewed By</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($case->alerts as $alert)
                    <tr>
                        <td>{{ $alert->knownPerson?->full_name ?? 'Unknown' }}</td>
                        <td>
                            @if ($alert->detection?->recognitionJob)
                                <a href="{{ route('icis.recognition.show', $alert->detection->recognitionJob) }}">
                                    {{ $alert->detection->recognitionJob->job_number }}
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $alert->detection?->score === null ? '-' : number_format($alert->detection->score, 3) }}</td>
                        <td><span class="chip">{{ $alert->status }}</span></td>
                        <td>{{ $alert->reviewer?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No alerts linked to this case yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
