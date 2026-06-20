<?php

namespace App\Http\Controllers;

use App\Models\RecognitionDetection;
use Illuminate\Http\Request;

class AdvancedSearchController extends Controller
{
    public function index(Request $request)
    {
        $query = RecognitionDetection::with(['recognitionJob.footageSource', 'knownPerson'])
            ->where(function($q) {
                $q->whereNull('recognition_job_id')
                  ->orWhereHas('recognitionJob.footageSource', function($subQ) {
                      $subQ->whereNotIn('source_type', ['image_batch', 'video_search']);
                  });
            })
            ->orderBy('created_at', 'desc');

        // Apply date filter (default to today if no filters have been submitted yet)
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        } elseif (!$request->has('date') && empty($request->all())) {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('location')) {
            $loc = $request->location;
            $query->where(function($q) use ($loc) {
                $q->whereHas('recognitionJob.footageSource', function($subQ) use ($loc) {
                    $subQ->where('location', 'like', '%' . $loc . '%')
                         ->orWhere('title', 'like', '%' . $loc . '%');
                });
                $q->orWhere(function($liveQ) use ($loc) {
                    $liveQ->where('metadata->source', 'live_camera')
                          ->where('metadata->location', 'like', '%' . $loc . '%');
                });
                if (stripos('live camera feed', $loc) !== false || stripos('live', $loc) !== false) {
                    $q->orWhere(function($liveQ) {
                        $liveQ->where('metadata->source', 'live_camera')
                              ->whereNull('metadata->location');
                    });
                }
            });
        }

        // Apply filters based on JSON metadata
        if ($request->filled('gender')) {
            $query->where('metadata->gender', $request->gender);
        }

        if ($request->has('glasses') && $request->glasses == '1') {
            $query->where('metadata->glasses', true);
        }

        if ($request->has('mask') && $request->mask == '1') {
            $query->where('metadata->mask', true);
        }

        if ($request->has('beard') && $request->beard == '1') {
            $query->where('metadata->beard', true);
        }

        if ($request->has('headwear') && $request->headwear == '1') {
            $query->where('metadata->headwear', true);
        }

        if ($request->filled('min_age')) {
            $query->where('metadata->age', '>=', (int) $request->min_age);
        }

        if ($request->filled('max_age')) {
            $query->where('metadata->age', '<=', (int) $request->max_age);
        }

        if ($request->filled('top_type')) {
            $query->where('metadata->top_type', $request->top_type);
        }
        if ($request->filled('top_color')) {
            $query->where('metadata->top_color', $request->top_color);
        }
        if ($request->filled('bottom_type')) {
            $query->where('metadata->bottom_type', $request->bottom_type);
        }
        if ($request->filled('bottom_color')) {
            $query->where('metadata->bottom_color', $request->bottom_color);
        }

        $detections = $query->paginate(24)->withQueryString();

        return view('investigation.search', compact('detections'));
    }
}
