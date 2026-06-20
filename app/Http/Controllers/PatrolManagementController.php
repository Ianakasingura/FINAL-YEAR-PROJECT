<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RecognitionDetection;
use Carbon\Carbon;

class PatrolManagementController extends Controller
{
    public function index(Request $request)
    {
        // Get hour parameter (0-23) or default to current hour
        $hour = (int) $request->input('hour', now()->format('H'));
        
        // Define burst window (5 minutes)
        $burstMinutes = 5;

        // Use Carbon today to get the start of the day and add hours to get the desired range
        $start = today()->addHours($hour);
        $end = $start->copy()->addHour();

        // Query detections from the selected hour today
        $detections = RecognitionDetection::with(['footageSource', 'knownPerson'])
            ->where('matched', true)
            ->whereHas('knownPerson', function($query) {
                // Focus on high or critical risk suspects
                $query->whereIn('risk_level', ['high', 'critical']);
            })
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'asc')
            ->get();

        // Group by location
        $locations = [];
        foreach ($detections as $detection) {
            $fs = $detection->footageSource;
            $locName = $fs ? ($fs->location ?: $fs->title) : 'Unknown Camera';
            if (!isset($locations[$locName])) {
                $locations[$locName] = [
                    'name' => $locName,
                    'detections' => [],
                    'is_hotspot' => false,
                    'burst_count' => 0
                ];
            }
            $locations[$locName]['detections'][] = $detection;
        }

        // Calculate bursts (hotspots)
        foreach ($locations as $loc => &$data) {
            $times = collect($data['detections'])->pluck('created_at')->map(fn($t) => $t->timestamp)->sort()->values();
            
            $maxBurst = 0;
            $timesCount = count($times);
            for ($i = 0; $i < $timesCount; $i++) {
                $burstCount = 1;
                for ($j = $i + 1; $j < $timesCount; $j++) {
                    // Check if the detection happened within the burst window
                    if (($times[$j] - $times[$i]) <= ($burstMinutes * 60)) {
                        $burstCount++;
                    } else {
                        break;
                    }
                }
                if ($burstCount > $maxBurst) {
                    $maxBurst = $burstCount;
                }
            }
            
            $data['burst_count'] = $maxBurst;
            // Hotspot if 2 or more suspects within the 5 min window
            $data['is_hotspot'] = $maxBurst >= 2;
        }

        return view('patrol.index', compact('hour', 'locations', 'burstMinutes'));
    }
}
