<?php

namespace App\Http\Controllers;

use App\Models\RecognitionDetection;
use Illuminate\Http\Request;

class RecognitionDetectionController extends Controller
{
    public function index(Request $request)
    {
        // Get date from request or default to today
        $date = $request->query('date', today()->format('Y-m-d'));
        
        $detections = RecognitionDetection::with(['knownPerson', 'alert'])
            ->where('matched', true)
            ->whereNotNull('known_person_id')
            ->whereDate('created_at', $date)
            ->latest()
            ->paginate(20);

        return view('icis.detections.index', compact('detections', 'date'));
    }
}
