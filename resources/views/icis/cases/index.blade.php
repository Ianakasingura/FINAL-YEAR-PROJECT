@extends('layouts.app')

@section('content')
    <div class="card">
        <div style="display:flex;gap:1rem;align-items:center;justify-content:space-between;flex-wrap:wrap;">
            <div>
                <h1>Incident Cases</h1>
                <p>Group confirmed or review-worthy recognition alerts into investigation records.</p>
            </div>
            <a class="btn-secondary" href="{{ route('icis.cases.create') }}" style="text-decoration:none;">New Case</a>
        </div>
    </div>

    <div class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>Case</th>
                    <th>Status</th>
                    <th>Location</th>
                    <th>Alerts</th>
                    <th>Assigned</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cases as $case)
                    <tr>
                        <td>
                            <a href="{{ route('icis.cases.show', $case) }}">{{ $case->case_number }}</a>
                            <div class="muted">{{ $case->title }}</div>
                        </td>
                        <td><span class="chip">{{ ucfirst($case->status) }}</span></td>
                        <td>{{ $case->incident_location ?: '-' }}</td>
                        <td>{{ number_format((int) $case->alerts_count) }}</td>
                        <td>{{ $case->assignee?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No incident cases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $cases->links() }}
    </div>
@endsection
