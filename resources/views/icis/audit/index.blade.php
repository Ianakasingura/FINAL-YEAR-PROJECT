@extends('layouts.app')

@section('content')

    {{-- Page header --}}
    <div class="card">
        <div class="page-header" style="padding:0">
            <div>
                <h1>Audit Log</h1>
                <p>Security-sensitive actions recorded across enrollment, recognition, alert review, and authentication.</p>
            </div>
            <div class="page-actions">
                <button id="exportCsvBtn" class="btn-secondary" type="button">
                    <svg viewBox="0 0 24 24" style="width:1rem;height:1rem;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;fill:none;flex-shrink:0" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Export CSV
                </button>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <form class="card" method="GET" action="{{ route('icis.audit.index') }}" id="filterForm">
        <div class="grid grid-2">
            <div>
                <label for="action">Action</label>
                <select id="action" name="action">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>
                            {{ $action }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="from">From</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div>
                <label for="to">To</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
        </div>
        <div style="margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap;">
            <button type="submit">Apply Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('icis.audit.index') }}" class="btn-secondary">Clear</a>
            @endif
        </div>
    </form>

    {{-- Results table --}}
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td style="white-space:nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="chip">{{ $log->action }}</span></td>
                            <td>{{ class_basename((string) $log->entity_type) }} {{ $log->entity_id }}</td>
                            <td style="font-size:.82rem;word-break:break-all">
                                @if (is_array($log->details) && count($log->details))
                                    {{ json_encode($log->details, JSON_UNESCAPED_UNICODE) }}
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="muted" style="text-align:center;padding:2rem">
                                No audit records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($logs->total() > 0)
            <div style="margin-top:1.25rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem">

                <p style="margin:0;font-size:.84rem">
                    Showing
                    <strong style="color:var(--text)">{{ $logs->firstItem() }}</strong>
                    –
                    <strong style="color:var(--text)">{{ $logs->lastItem() }}</strong>
                    of
                    <strong style="color:var(--text)">{{ $logs->total() }}</strong>
                    results
                </p>

                <div style="display:flex;gap:.4rem">
                    {{-- Previous --}}
                    @if ($logs->onFirstPage())
                        <span class="btn-secondary" style="opacity:.45;cursor:not-allowed;pointer-events:none">← Previous</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}" class="btn-secondary">← Previous</a>
                    @endif

                    {{-- Page indicator --}}
                    <span class="btn-secondary" style="cursor:default;pointer-events:none">
                        {{ $logs->currentPage() }} / {{ $logs->lastPage() }}
                    </span>

                    {{-- Next --}}
                    @if ($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" class="btn-secondary">Next →</a>
                    @else
                        <span class="btn-secondary" style="opacity:.45;cursor:not-allowed;pointer-events:none">Next →</span>
                    @endif
                </div>

            </div>
        @endif
    </div>

    {{-- Export script: inline in @section so it renders regardless of whether
         the layout has @stack('scripts'). Uses a data attribute to avoid
         Blade/JS variable conflicts. --}}
    <div
        id="audit-export-meta"
        data-export-url="{{ route('icis.audit.export') }}"
        style="display:none"
        aria-hidden="true"
    ></div>

    <script>
        (function () {
            var btn = document.getElementById('exportCsvBtn');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var base = document.getElementById('audit-export-meta').dataset.exportUrl;
                var url  = new URL(base, window.location.origin);

                var action = document.getElementById('action');
                var from   = document.getElementById('from');
                var to     = document.getElementById('to');

                if (action && action.value) url.searchParams.set('action', action.value);
                if (from   && from.value)   url.searchParams.set('from',   from.value);
                if (to     && to.value)     url.searchParams.set('to',     to.value);

                window.location.href = url.toString();
            });
        })();
    </script>

@endsection