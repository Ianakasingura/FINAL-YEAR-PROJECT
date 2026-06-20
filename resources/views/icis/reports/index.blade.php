@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>Evaluation Reports</h1>
        <p>Prototype metrics for recognition jobs, candidate alerts, case outcomes, and human review decisions.</p>
    </div>

    <div class="grid grid-2">
        @foreach ($stats as $label => $value)
            <div class="card">
                <p class="muted" style="margin:0 0 .35rem;">{{ ucwords(str_replace('_', ' ', $label)) }}</p>
                <h2 style="margin:0;">{{ number_format((int) $value) }}</h2>
            </div>
        @endforeach
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2>Alert Status</h2>
            <table class="table">
                <tbody>
                    @forelse ($alertStatuses as $status => $total)
                        <tr>
                            <td><span class="chip">{{ $status }}</span></td>
                            <td>{{ number_format((int) $total) }}</td>
                        </tr>
                    @empty
                        <tr><td class="muted">No alerts yet.</td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Risk Distribution</h2>
            <table class="table">
                <tbody>
                    @forelse ($riskLevels as $risk => $total)
                        <tr>
                            <td><span class="chip">{{ $risk }}</span></td>
                            <td>{{ number_format((int) $total) }}</td>
                        </tr>
                    @empty
                        <tr><td class="muted">No reviewed risk data yet.</td><td></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2>Candidate Score Summary</h2>
        <table class="table">
            <tbody>
                <tr>
                    <td>Total detections</td>
                    <td>{{ number_format((int) ($scoreSummary['total'] ?? 0)) }}</td>
                </tr>
                <tr>
                    <td>Matched detections</td>
                    <td>{{ number_format((int) ($scoreSummary['matched'] ?? 0)) }}</td>
                </tr>
                <tr>
                    <td>Highest score</td>
                    <td>{{ $scoreSummary['highest'] === null ? '-' : number_format((float) $scoreSummary['highest'], 3) }}</td>
                </tr>
                <tr>
                    <td>Average score</td>
                    <td>{{ $scoreSummary['average'] === null ? '-' : number_format((float) $scoreSummary['average'], 3) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Recent Recognition Jobs</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Job</th>
                    <th>Source</th>
                    <th>Status</th>
                    <th>Frames</th>
                    <th>Detections</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentJobs as $job)
                    <tr>
                        <td><a href="{{ route('icis.recognition.show', $job) }}">{{ $job->job_number }}</a></td>
                        <td>{{ $job->footageSource?->title ?? '-' }}</td>
                        <td><span class="chip">{{ $job->status }}</span></td>
                        <td>{{ number_format((int) $job->frames_processed) }}</td>
                        <td>{{ number_format((int) $job->detections_count) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No recognition jobs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
