<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\FootageSource;
use App\Models\IncidentCase;
use App\Models\KnownPerson;
use App\Models\RecognitionAlert;
use App\Models\RecognitionDetection;
use App\Models\RecognitionJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class IcisDashboardController extends Controller
{
    public function index()
    {
        // ... (unchanged) ...
        $data = \Illuminate\Support\Facades\Cache::remember('dashboard_index', 30, function () {
            $stats = [
                'known_persons' => KnownPerson::query()->count(),
                'active_persons' => KnownPerson::query()->where('status', KnownPerson::STATUS_ACTIVE)->count(),
                'footage_sources' => FootageSource::query()->count(),
                'recognition_jobs' => RecognitionJob::query()->count(),
                'candidate_detections' => RecognitionDetection::query()->where('matched', true)->count(),
                'open_cases' => IncidentCase::query()->where('status', IncidentCase::STATUS_OPEN)->count(),
                'open_alerts' => RecognitionAlert::query()->whereIn('status', [
                    RecognitionAlert::STATUS_NEW,
                    RecognitionAlert::STATUS_REVIEWING,
                ])->count(),
                'audit_events' => AuditLog::query()->count(),
            ];

            $totalDetections = RecognitionDetection::query()->count();
            $matchedDetections = (int) $stats['candidate_detections'];
            $totalAlerts = RecognitionAlert::query()->count();
            $reviewedAlerts = RecognitionAlert::query()->whereNotNull('reviewed_at')->count();
            $completedJobs = RecognitionJob::query()->where('status', RecognitionJob::STATUS_COMPLETED)->count();

            $recentDetections = RecognitionDetection::query()
                ->with(['knownPerson'])
                ->where('matched', true)
                ->whereNotNull('known_person_id')
                ->latest()
                ->limit(3)
                ->get();

            $riskCounts = RecognitionAlert::query()
                ->selectRaw('risk_level, COUNT(*) as total')
                ->groupBy('risk_level')
                ->pluck('total', 'risk_level');

            $sixDaysAgo = now()->subDays(6)->startOfDay();

            $jobsByDate = RecognitionJob::query()
                ->where('created_at', '>=', $sixDaysAgo)
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $alertsByDate = RecognitionAlert::query()
                ->where('created_at', '>=', $sixDaysAgo)
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $detectionsByDate = RecognitionDetection::query()
                ->where('created_at', '>=', $sixDaysAgo)
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $dailyActivity = collect(range(6, 0))->map(function (int $daysBack) use ($jobsByDate, $alertsByDate, $detectionsByDate) {
                $dateObj = now()->subDays($daysBack);
                $dateStr = $dateObj->format('Y-m-d');
                $jobs = $jobsByDate->get($dateStr, 0);
                $alerts = $alertsByDate->get($dateStr, 0);
                $detections = $detectionsByDate->get($dateStr, 0);
                return [
                    'label' => $dateObj->format('D'),
                    'jobs' => $jobs,
                    'alerts' => $alerts,
                    'detections' => $detections,
                    'total' => $jobs + $alerts + $detections,
                ];
            });

            // Generate 24-hour activity array from 12.00am to 11.59pm of the current day
            $todayStart = today();
            $todayEnd = today()->endOfDay();

            $hourlyDetections = RecognitionDetection::query()
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->selectRaw('HOUR(created_at) as hour, count(*) as total, SUM(CASE WHEN matched = 1 AND known_person_id IS NOT NULL THEN 1 ELSE 0 END) as matched')
                ->groupBy('hour')
                ->get()
                ->keyBy('hour');

            $hourlyActivity = collect(range(0, 23))->map(function (int $hour) use ($hourlyDetections) {
                $start = today()->addHours($hour);
                $data = $hourlyDetections->get($hour);
                return [
                    'hour' => $start->format('ha'), // e.g. "3pm"
                    'total' => $data ? (int) $data->total : 0,
                    'matched' => $data ? (int) $data->matched : 0,
                ];
            });

            // Live Alerts Ticker: Fetch detections from today with score > 77% (High/Critical)
            $tickerAlerts = RecognitionAlert::query()
                ->whereHas('detection', function ($query) {
                    $query->where('score', '>', 0.77)->whereDate('created_at', today());
                })
                ->with(['knownPerson', 'detection'])
                ->latest()
                ->limit(5)
                ->get();

            $coverageLocations = $this->coverageLocations();

            $recognitionSummary = [
                'total_detections' => $totalDetections,
                'matched_detections' => $matchedDetections,
                'match_rate' => $totalDetections === 0 ? 0 : round(($matchedDetections / $totalDetections) * 100),
                'review_rate' => $totalAlerts === 0 ? 0 : round(($reviewedAlerts / $totalAlerts) * 100),
                'job_completion_rate' => ((int) $stats['recognition_jobs']) === 0 ? 0 : round(($completedJobs / (int) $stats['recognition_jobs']) * 100),
            ];

            $topMetrics = [
                ['label' => 'Active Alerts', 'value' => (int) $stats['open_alerts'], 'pill' => 'needs review', 'url' => route('icis.alerts.index')],
                ['label' => 'Faces Detected Today', 'value' => RecognitionDetection::query()->whereDate('created_at', today())->where('matched', true)->whereNotNull('known_person_id')->count(), 'pill' => 'matched', 'url' => route('icis.detections.index')],
                ['label' => 'Registered Suspects', 'value' => (int) $stats['known_persons'], 'pill' => 'total', 'url' => route('icis.persons.index')],
            ];

            return [
                'title' => 'Dashboard',
                'stats' => $stats,
                'topMetrics' => $topMetrics,
                'recognitionSummary' => $recognitionSummary,
                'recentDetections' => $recentDetections,
                'dailyActivity' => $dailyActivity,
                'coverageLocations' => $coverageLocations,
                'riskCounts' => $riskCounts,
                'hourlyActivity' => $hourlyActivity,
                'tickerAlerts' => $tickerAlerts,
            ];
        });

        return view('icis.dashboard', $data);
    }

    /**
     * Return real-time dashboard metrics for AJAX polling.
     */
    public function stats(): JsonResponse
    {
        // Release session lock to prevent blocking navigation during polling
        request()->session()->save();

        $data = \Illuminate\Support\Facades\Cache::remember('dashboard_stats', 15, function () {
            $activeAlerts = RecognitionAlert::query()
                ->whereIn('status', [RecognitionAlert::STATUS_NEW, RecognitionAlert::STATUS_REVIEWING])
                ->count();

            $facesDetectedToday = RecognitionDetection::query()
                ->whereDate('created_at', today())
                ->where('matched', true)
                ->whereNotNull('known_person_id')
                ->count();

            $registeredSuspects = KnownPerson::query()->count();

            $riskCounts = RecognitionAlert::query()
                ->selectRaw('risk_level, COUNT(*) as total')
                ->groupBy('risk_level')
                ->pluck('total', 'risk_level');

            $recentDetections = RecognitionDetection::query()
                ->with(['knownPerson'])
                ->where('matched', true)
                ->whereNotNull('known_person_id')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn($d) => [
                    'id' => $d->id,
                    'name' => $d->knownPerson->full_name,
                    'score' => round($d->score * 100, 1),
                    'time' => $d->created_at->diffForHumans(),
                    'image' => $d->probe_image_path ? asset('storage/' . $d->probe_image_path) : null
                ]);

            $sixDaysAgo = now()->subDays(6)->startOfDay();

            $jobsByDate = RecognitionJob::query()
                ->where('created_at', '>=', $sixDaysAgo)
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $alertsByDate = RecognitionAlert::query()
                ->where('created_at', '>=', $sixDaysAgo)
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $detectionsByDate = RecognitionDetection::query()
                ->where('created_at', '>=', $sixDaysAgo)
                ->selectRaw('DATE(created_at) as date, count(*) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $dailyActivity = collect(range(6, 0))->map(function (int $daysBack) use ($jobsByDate, $alertsByDate, $detectionsByDate) {
                $dateObj = now()->subDays($daysBack);
                $dateStr = $dateObj->format('Y-m-d');
                $jobs = $jobsByDate->get($dateStr, 0);
                $alerts = $alertsByDate->get($dateStr, 0);
                $detections = $detectionsByDate->get($dateStr, 0);
                return [
                    'label' => $dateObj->format('D'),
                    'jobs' => $jobs,
                    'alerts' => $alerts,
                    'detections' => $detections,
                    'total' => $jobs + $alerts + $detections,
                ];
            });

            $watchlistRiskCounts = KnownPerson::query()
                ->selectRaw('risk_level, COUNT(*) as total')
                ->groupBy('risk_level')
                ->pluck('total', 'risk_level');

            $coverageLocations = $this->coverageLocations();

            $totalDetections = RecognitionDetection::query()->count();
            $matchedDetections = RecognitionDetection::query()->where('matched', true)->count();
            $totalAlerts = RecognitionAlert::query()->count();
            $reviewedAlerts = RecognitionAlert::query()->whereNotNull('reviewed_at')->count();
            $totalJobs = RecognitionJob::query()->count();
            $completedJobs = RecognitionJob::query()->where('status', RecognitionJob::STATUS_COMPLETED)->count();

            $recognitionSummary = [
                'match_rate' => $totalDetections === 0 ? 0 : round(($matchedDetections / $totalDetections) * 100),
                'review_rate' => $totalAlerts === 0 ? 0 : round(($reviewedAlerts / $totalAlerts) * 100),
                'job_completion_rate' => $totalJobs === 0 ? 0 : round(($completedJobs / $totalJobs) * 100),
                'total_detections' => $totalDetections,
                'matched_detections' => $matchedDetections,
            ];

            $stats = [
                'footage_sources' => FootageSource::query()->count(),
                'recognition_jobs' => $totalJobs,
                'candidate_detections' => $matchedDetections,
                'open_alerts' => $activeAlerts,
                'open_cases' => IncidentCase::query()->where('status', IncidentCase::STATUS_OPEN)->count(),
            ];

            $todayStart = today();
            $todayEnd = today()->endOfDay();

            $hourlyDetections = RecognitionDetection::query()
                ->whereBetween('created_at', [$todayStart, $todayEnd])
                ->selectRaw('HOUR(created_at) as hour, count(*) as total, SUM(CASE WHEN matched = 1 AND known_person_id IS NOT NULL THEN 1 ELSE 0 END) as matched')
                ->groupBy('hour')
                ->get()
                ->keyBy('hour');

            $hourlyActivity = collect(range(0, 23))->map(function (int $hour) use ($hourlyDetections) {
                $start = today()->addHours($hour);
                $data = $hourlyDetections->get($hour);
                return [
                    'hour' => $start->format('ha'), // e.g. "3pm"
                    'total' => $data ? (int) $data->total : 0,
                    'matched' => $data ? (int) $data->matched : 0,
                ];
            });

            return [
                'activeAlerts' => $activeAlerts,
                'facesDetectedToday' => $facesDetectedToday,
                'registeredSuspects' => $registeredSuspects,
                'riskCounts' => $riskCounts,
                'recentDetections' => $recentDetections,
                'dailyActivity' => $dailyActivity,
                'watchlistRiskCounts' => $watchlistRiskCounts,
                'coverageLocations' => $coverageLocations,
                'recognitionSummary' => $recognitionSummary,
                'stats' => $stats,
                'hourlyActivity' => $hourlyActivity,
            ];
        });

        return response()->json($data);
    }

    private function coverageLocations(): Collection
    {
        $footageLocations = FootageSource::query()
            ->whereNotNull('location')
            ->where('location', '<>', '')
            ->selectRaw('location as label, COUNT(*) as total')
            ->groupBy('location')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        if ($footageLocations->isNotEmpty()) {
            return $footageLocations;
        }

        return IncidentCase::query()
            ->whereNotNull('incident_location')
            ->where('incident_location', '<>', '')
            ->selectRaw('incident_location as label, COUNT(*) as total')
            ->groupBy('incident_location')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
    }
}