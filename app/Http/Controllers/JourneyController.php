<?php

namespace App\Http\Controllers;

use App\Models\KnownPerson;
use App\Models\RecognitionDetection;
use Illuminate\Http\Request;

class JourneyController extends Controller
{
    public function show(KnownPerson $person)
    {
        // Get the detections for this person over the last 72 hours, sorted chronologically
        $detections = RecognitionDetection::with(['recognitionJob.footageSource'])
            ->where('known_person_id', $person->id)
            ->where('matched', true)
            ->where('created_at', '>=', now()->subHours(72))
            ->orderBy('created_at', 'asc')
            ->get();

        return view('investigation.journey', compact('person', 'detections'));
    }
}
