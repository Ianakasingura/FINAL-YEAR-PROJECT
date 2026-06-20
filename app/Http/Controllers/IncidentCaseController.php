<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\IncidentCase;
use App\Models\RecognitionAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IncidentCaseController extends Controller
{
    public function index()
    {
        $cases = IncidentCase::query()
            ->with(['assignee'])
            ->withCount('alerts')
            ->latest()
            ->paginate(20);

        return view('icis.cases.index', ['cases' => $cases]);
    }

    public function create()
    {
        $this->requireRole(request(), ['admin', 'investigator']);

        return view('icis.cases.create');
    }

    public function store(Request $request)
    {
        $this->requireRole($request, ['admin', 'investigator']);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'incident_location' => ['nullable', 'string', 'max:255'],
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable', 'date_format:H:i'],
            'people_involved' => ['nullable', 'string', 'max:5000'],
            'summary' => ['nullable', 'string', 'max:10000'],
        ]);

        $case = IncidentCase::create([
            ...$validated,
            'case_number' => $this->nextCaseNumber(),
            'assigned_to' => $request->user()?->id,
            'status' => IncidentCase::STATUS_OPEN,
        ]);

        AuditLog::record($request->user(), 'CASE_CREATED', $case, [
            'case_number' => $case->case_number,
            'title' => $case->title,
        ], $request->ip(), $request->userAgent());

        return redirect()
            ->route('icis.cases.show', $case)
            ->with('status', 'Incident case '.$case->case_number.' created.');
    }

    public function show(IncidentCase $case)
    {
        $case->load([
            'assignee',
            'alerts.knownPerson',
            'alerts.detection.recognitionJob.footageSource',
            'alerts.reviewer',
        ]);

        return view('icis.cases.show', ['case' => $case]);
    }

    public function close(Request $request, IncidentCase $case)
    {
        $this->requireRole($request, ['admin', 'investigator']);

        $case->status = IncidentCase::STATUS_CLOSED;
        $case->closed_at = now();
        $case->save();

        AuditLog::record($request->user(), 'CASE_CLOSED', $case, [
            'case_number' => $case->case_number,
        ], $request->ip(), $request->userAgent());

        return back()->with('status', 'Incident case closed.');
    }

    public function linkAlert(Request $request, IncidentCase $case, RecognitionAlert $alert)
    {
        $this->requireRole($request, ['admin', 'investigator', 'analyst']);

        $request->validate([
            'status' => ['nullable', Rule::in([
                RecognitionAlert::STATUS_NEW,
                RecognitionAlert::STATUS_REVIEWING,
                RecognitionAlert::STATUS_CONFIRMED,
                RecognitionAlert::STATUS_REJECTED,
                RecognitionAlert::STATUS_ARCHIVED,
            ])],
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $alert->incident_case_id = $case->id;
        if ($request->filled('status')) {
            $alert->status = (string) $request->input('status');
            $alert->reviewed_by = $request->user()?->id;
            $alert->reviewed_at = now();
        }
        if ($request->filled('review_notes')) {
            $alert->review_notes = (string) $request->input('review_notes');
        }
        $alert->save();

        AuditLog::record($request->user(), 'ALERT_LINKED_TO_CASE', $alert, [
            'case_number' => $case->case_number,
            'alert_id' => $alert->id,
        ], $request->ip(), $request->userAgent());

        return back()->with('status', 'Alert linked to '.$case->case_number.'.');
    }

    private function nextCaseNumber(): string
    {
        do {
            $number = 'VIS-'.now()->format('Y').'-'.Str::upper(Str::random(5));
        } while (IncidentCase::query()->where('case_number', $number)->exists());

        return $number;
    }
}
