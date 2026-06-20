<?php

namespace App\Http\Controllers;

use App\Models\IncidentCase;
use App\Models\KnownPerson;
use App\Models\RecognitionAlert;
use App\Models\RecognitionDetection;
use App\Models\RecognitionJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IcisReportController extends Controller
{
    public function index(Request $request)
    {
        $this->requireRole($request, ['admin', 'investigator', 'analyst']);

        $alertStatuses = RecognitionAlert::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderBy('status')
            ->pluck('total', 'status');

        $riskLevels = RecognitionAlert::query()
            ->select('risk_level', DB::raw('COUNT(*) as total'))
            ->groupBy('risk_level')
            ->orderByDesc('total')
            ->pluck('total', 'risk_level');

        $recentJobs = RecognitionJob::query()
            ->with('footageSource')
            ->latest()
            ->limit(10)
            ->get();

        $scoreSummary = [
            'highest' => RecognitionDetection::query()->whereNotNull('score')->max('score'),
            'average' => RecognitionDetection::query()->whereNotNull('score')->avg('score'),
            'matched' => RecognitionDetection::query()->where('matched', true)->count(),
            'total' => RecognitionDetection::query()->count(),
        ];

        return view('icis.reports.index', [
            'stats' => [
                'known_persons' => KnownPerson::query()->count(),
                'active_cases' => IncidentCase::query()->where('status', IncidentCase::STATUS_OPEN)->count(),
                'closed_cases' => IncidentCase::query()->where('status', IncidentCase::STATUS_CLOSED)->count(),
                'recognition_jobs' => RecognitionJob::query()->count(),
                'alerts' => RecognitionAlert::query()->count(),
                'confirmed_alerts' => RecognitionAlert::query()->where('status', RecognitionAlert::STATUS_CONFIRMED)->count(),
                'rejected_alerts' => RecognitionAlert::query()->where('status', RecognitionAlert::STATUS_REJECTED)->count(),
            ],
            'alertStatuses' => $alertStatuses,
            'riskLevels' => $riskLevels,
            'recentJobs' => $recentJobs,
            'scoreSummary' => $scoreSummary,
        ]);
    }
}
