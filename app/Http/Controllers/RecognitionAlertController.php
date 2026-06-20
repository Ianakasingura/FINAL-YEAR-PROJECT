<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\IncidentCase;
use App\Models\RecognitionAlert;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class RecognitionAlertController extends Controller
{
    /**
     * Display a paginated list of alerts.
     */
    public function index()
    {
        $alerts = RecognitionAlert::query()
            ->with(['knownPerson', 'detection.recognitionJob.footageSource', 'reviewer', 'incidentCase'])
            ->latest()
            ->paginate(20);

        return view('icis.alerts.index', [
            'alerts' => $alerts,
            'openCases' => IncidentCase::query()
                ->where('status', IncidentCase::STATUS_OPEN)
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    /**
     * Display a paginated list of confirmed alerts for investigator review.
     */
    public function confirmed()
    {
        $this->requireRole(request(), ['admin', 'investigator']);

        $alerts = RecognitionAlert::query()
            ->with(['knownPerson', 'detection.recognitionJob.footageSource', 'reviewer', 'incidentCase'])
            ->where('status', RecognitionAlert::STATUS_CONFIRMED)
            ->latest()
            ->paginate(20);

        return view('icis.investigator.alerts', [
            'alerts' => $alerts,
        ]);
    }

    /**
     * Update the review details of an alert (status, case link, notes).
     */
    public function review(Request $request, RecognitionAlert $alert)
    {
        $this->requireRole($request, ['admin', 'investigator', 'analyst']);

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                RecognitionAlert::STATUS_NEW,
                RecognitionAlert::STATUS_REVIEWING,
                RecognitionAlert::STATUS_CONFIRMED,
                RecognitionAlert::STATUS_REJECTED,
                RecognitionAlert::STATUS_ARCHIVED,
            ])],
            'incident_case_id' => ['nullable', 'integer', 'exists:incident_cases,id'],
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $alert->status = $validated['status'];
        $alert->incident_case_id = $validated['incident_case_id'] ?? null;
        $alert->review_notes = $validated['review_notes'] ?? null;
        $alert->reviewed_by = $request->user()?->id;
        $alert->reviewed_at = now();
        $alert->save();

        AuditLog::record($request->user(), 'ALERT_REVIEWED', $alert, [
            'status' => $alert->status,
            'incident_case_id' => $alert->incident_case_id,
        ], $request->ip(), $request->userAgent());

        return back()->with('status', 'Alert review status updated.');
    }

    /**
     * Return recent unread alerts as JSON (for dashboard polling).
     */
    public function recent(Request $request)
    {
        // Release session lock to prevent blocking navigation during polling
        $request->session()->save();

        $alerts = RecognitionAlert::query()
            ->with(['knownPerson'])
            ->whereIn('status', [RecognitionAlert::STATUS_NEW, RecognitionAlert::STATUS_REVIEWING])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn ($alert) => [
                'id' => $alert->id,
                'suspect_name' => $alert->knownPerson?->full_name ?? 'Unknown',
                'risk_level' => $alert->risk_level,
                'message' => $alert->message,
                'created_at' => $alert->created_at->diffForHumans(),
                'url' => route('icis.alerts.index', ['alert' => $alert->id]),
            ]);

        return response()->json([
            'count' => $alerts->count(),
            'alerts' => $alerts,
        ]);
    }

    /**
     * Mark an alert as useful (confirmed).
     */
    public function markUseful(RecognitionAlert $alert)
    {
        $this->requireRole(request(), ['admin', 'investigator', 'analyst']);

        $alert->update([
            'status' => RecognitionAlert::STATUS_CONFIRMED,
            'reviewed_at' => now(),
            'reviewed_by' => Auth::id(),
        ]);

        AuditLog::record(Auth::user(), 'ALERT_MARKED_USEFUL', $alert, [
            'alert_id' => $alert->id,
        ], request()->ip(), request()->userAgent());

        return back()->with('status', 'Alert marked as useful.');
    }

    /**
     * Escalate an alert to critical risk level for serious recognition.
     */
    public function escalate(RecognitionAlert $alert)
    {
        $this->requireRole(request(), ['admin', 'investigator', 'analyst']);

        // Escalate the alert
        $alert->update([
            'risk_level' => 'critical',
            'status' => RecognitionAlert::STATUS_REVIEWING,
        ]);

        // Escalate the underlying suspect if available
        if ($alert->knownPerson) {
            $alert->knownPerson->update([
                'risk_level' => 'critical',
            ]);
        }

        AuditLog::record(Auth::user(), 'ALERT_ESCALATED', $alert, [
            'alert_id' => $alert->id,
            'person_id' => $alert->known_person_id,
        ], request()->ip(), request()->userAgent());

        return back()->with('status', 'Alert escalated to CRITICAL successfully.');
    }

    /**
     * Permanently delete an alert.
     */
    public function destroy(RecognitionAlert $alert)
    {
        $this->requireRole(request(), ['admin', 'investigator', 'analyst']);

        $alert->delete();

        AuditLog::record(Auth::user(), 'ALERT_DELETED', $alert, [
            'alert_id' => $alert->id,
        ], request()->ip(), request()->userAgent());

        return back()->with('status', 'Alert deleted.');
    }
}