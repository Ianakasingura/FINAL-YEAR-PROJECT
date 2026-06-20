@extends('layouts.app')

@section('content')
<!-- Map Background Overlay -->
<div class="fixed inset-0 z-0 pointer-events-none" style="background-image: url('{{ asset('images/dashboard-map.png') }}'); background-size: cover; background-position: center; opacity: 0.05; mix-blend-mode: luminosity;"></div>

<div class="max-w-[1400px] mx-auto space-y-6 relative z-10">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Dashboard</h1>
            <p class="text-xs font-medium text-gray-500 mt-1 uppercase tracking-wider flex items-center gap-1.5">
                <svg class="w-4 h-4 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {{ now()->format('l, F j, Y') }}
            </p>
        </div>

    </div>

    <!-- Live Scrolling Ticker -->
    @if(isset($tickerAlerts) && count($tickerAlerts) > 0)
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl overflow-hidden shadow-sm flex items-center mb-6">
        <div class="bg-red-600 text-white px-4 py-2 font-bold text-xs uppercase tracking-widest shrink-0 flex items-center gap-2 z-10 shadow-md">
            <span class="w-2 h-2 rounded-full bg-white animate-pulse shadow-[0_0_8px_rgba(255,255,255,0.8)]"></span>
            Critical Alerts
        </div>
        <div class="flex-1 overflow-hidden relative h-8">
            <div class="absolute whitespace-nowrap flex items-center h-full pl-4" style="animation: ticker 25s linear infinite;">
                @foreach($tickerAlerts as $alert)
                    <a href="{{ route('icis.alerts.index', ['highlight' => $alert->id]) }}" class="text-sm font-bold text-red-700 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 transition-colors flex items-center gap-2 mr-12 bg-white/50 dark:bg-black/20 px-3 py-0.5 rounded-full border border-red-200/50 dark:border-red-800/50 hover:bg-white dark:hover:bg-black/40">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        @php
                            $location = 'Live Web Cam';
                            if ($alert->detection && $alert->detection->recognitionJob && $alert->detection->recognitionJob->footageSource) {
                                $location = $alert->detection->recognitionJob->footageSource->location ?: $alert->detection->recognitionJob->footageSource->name ?: 'Live Web Cam';
                            }
                        @endphp
                        {{ $alert->knownPerson->full_name ?? 'Unknown Suspect' }} detected at {{ $location }} ({{ $alert->created_at->diffForHumans() }})
                    </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Top Metrics Row -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($topMetrics as $index => $metric)
            <a href="{{ $metric['url'] }}" class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl p-6 border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] relative overflow-hidden group block hover:border-blue-500/40 transition-all hover:-translate-y-0.5 hover:shadow-lg hover:shadow-blue-500/10 active:scale-[0.99]">
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-blue-50 to-transparent dark:from-blue-900/20 dark:to-transparent rounded-bl-[100px] -z-10 transition-transform group-hover:scale-110"></div>
                <div class="flex justify-between items-start mb-4">
                    <h3 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $metric['label'] }}</h3>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ $index === 0 ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : ($index === 1 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400') }}">
                        {{ $metric['pill'] }}
                    </span>
                </div>
                <div class="flex items-baseline gap-3">
                    <span class="text-3xl lg:text-4xl font-bold text-black tracking-tight">{{ number_format($metric['value']) }}</span>
                </div>
            </a>
        @endforeach
    </div>

    <!-- 24-Hour Activity Chart -->
    <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl p-6 border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] relative overflow-hidden group hover:border-indigo-500/40 transition-all hover:shadow-lg hover:shadow-indigo-500/10">
        <div class="flex justify-between items-center mb-2">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                24-Hour Activity
            </h2>
        </div>
        <div id="activityChart" class="w-full h-[280px]"></div>
    </div>

    <!-- Main Grid Layout -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        
        <!-- Left Column (Wider) -->
        <div class="xl:col-span-2 flex flex-col gap-6">
            
            <!-- Pipeline Summary & System Health -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Recognition Pipeline -->
                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl p-6 border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)]">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                            Pipeline Summary
                        </h2>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <div class="flex justify-between text-sm font-semibold mb-2">
                                <span class="text-gray-600 dark:text-gray-300">Match Rate</span>
                                <span class="text-gray-900 dark:text-white">{{ $recognitionSummary['match_rate'] }}%</span>
                            </div>
                            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2">
                                <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $recognitionSummary['match_rate'] }}%"></div>
                            </div>
                            <p class="text-xs text-gray-500 mt-1.5">{{ number_format($recognitionSummary['matched_detections']) }} matches / {{ number_format($recognitionSummary['total_detections']) }} detections</p>
                        </div>
                        
                        <div>
                            <div class="flex justify-between text-sm font-semibold mb-2">
                                <span class="text-gray-600 dark:text-gray-300">Alert Review Rate</span>
                                <span class="text-gray-900 dark:text-white">{{ $recognitionSummary['review_rate'] }}%</span>
                            </div>
                            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2">
                                <div class="bg-emerald-500 h-2 rounded-full" style="width: {{ $recognitionSummary['review_rate'] }}%"></div>
                            </div>
                        </div>


                    </div>
                </div>

                <!-- System Health -->
                <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl p-6 border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] relative overflow-hidden">
                    <div class="absolute -right-10 -bottom-10 opacity-[0.03] dark:opacity-5">
                        <svg class="w-48 h-48" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                    </div>
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            System Health
                        </h2>
                        <span class="flex items-center gap-1.5 text-xs font-bold text-emerald-600 bg-emerald-50 dark:bg-emerald-900/30 px-2 py-1 rounded-md">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Online
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-700">
                            <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Engine</p>
                            <p class="text-base font-bold text-gray-900 dark:text-white">Active</p>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-700">
                            <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Threshold</p>
                            <p class="text-base font-bold text-gray-900 dark:text-white">70%</p>
                        </div>

                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-700">
                            <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider mb-1">Avg Time</p>
                            <p class="text-base font-bold text-gray-900 dark:text-white">~45ms</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Detections List -->
            <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] overflow-hidden flex-1 flex flex-col hover:border-blue-500/40 transition-all hover:shadow-lg hover:shadow-blue-500/10 cursor-pointer active:scale-[0.99]">
                <div class="p-5 border-b border-gray-100/50 dark:border-gray-700/50 flex justify-between items-center bg-gray-50/30 dark:bg-gray-800/30">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Live Alerts & Recent Detections
                    </h2>
                    <a href="{{ route('icis.alerts.index') }}" class="text-sm font-semibold text-blue-600 hover:text-blue-700 transition-colors">View All</a>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recentDetections as $detection)
                        <div class="p-5 hover:bg-gray-50 dark:hover:bg-gray-800/80 transition-colors flex items-center justify-between group">
                            <div class="flex items-center gap-4">
                                <div class="relative w-12 h-12 rounded-full overflow-hidden bg-gray-100 border-2 border-white shadow-sm shrink-0">
                                    @if($detection->probe_image_path)
                                        <img src="{{ route('storage.file', ['path' => $detection->probe_image_path]) }}" class="w-full h-full object-cover">
                                    @else
                                        <svg class="w-full h-full text-gray-300 p-2" fill="currentColor" viewBox="0 0 24 24"><path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                    @endif
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900 dark:text-white">{{ $detection->knownPerson->full_name ?? 'Unknown' }}</p>
                                    <p class="text-xs font-semibold text-gray-500 mt-0.5">{{ $detection->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-6">
                                <div class="hidden sm:block w-32">
                                    <div class="flex justify-between items-end mb-1">
                                        <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Match</p>
                                        <p class="text-xs font-bold text-gray-900 dark:text-white">{{ round($detection->score * 100, 1) }}%</p>
                                    </div>
                                    <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-1.5 rounded-full {{ $detection->score >= 0.8 ? 'bg-emerald-500' : 'bg-yellow-500' }}" style="width: {{ round($detection->score * 100, 1) }}%"></div>
                                    </div>
                                </div>
                                @if($detection->knownPerson)
                                <a href="{{ route('icis.persons.show', $detection->knownPerson) }}" class="p-2 rounded-lg bg-gray-100 text-gray-500 hover:bg-blue-50 hover:text-blue-600 opacity-0 group-hover:opacity-100 transition-all">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center">
                            <p class="text-gray-500 font-medium">No recent detections found.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Column (Narrower) -->
        <div class="flex flex-col gap-6">
            
            <!-- Coverage Preview Card -->
            <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl p-6 border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] relative overflow-hidden hover:border-indigo-500/40 transition-all hover:shadow-lg hover:shadow-indigo-500/10 cursor-pointer active:scale-[0.99]">
                <div class="absolute top-0 right-0 p-6 opacity-[0.03] dark:opacity-5 pointer-events-none">
                    <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                </div>
                <div class="flex items-center justify-between mb-6 relative z-10">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Coverage Preview
                    </h2>
                    <span class="text-xs font-bold text-gray-500 bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-md">{{ count($coverageLocations) }} Active</span>
                </div>
                
                <div class="space-y-4 relative z-10">
                    @forelse($coverageLocations as $location)
                        <div class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors border border-transparent hover:border-gray-100 dark:hover:border-gray-700 group">
                            <div class="flex items-center gap-3">
                                <div class="relative w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center overflow-hidden border border-indigo-100 dark:border-indigo-800">
                                    <div class="absolute inset-0 bg-indigo-400/20 origin-center" style="animation: radar-spin 2s linear infinite; clip-path: polygon(50% 50%, 100% 0, 100% 100%);"></div>
                                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 relative z-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $location->label }}</p>
                                    <p class="text-xs font-semibold text-gray-500">{{ $location->total }} connected camera{{ $location->total != 1 ? 's' : '' }}</p>
                                </div>
                            </div>
                            <span class="flex items-center gap-1.5 text-xs font-bold text-indigo-600 opacity-0 group-hover:opacity-100 transition-opacity">
                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-pulse"></span>
                                Live
                            </span>
                        </div>
                    @empty
                        <div class="text-center p-4">
                            <p class="text-sm text-gray-500">No coverage locations available.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Risk Distribution Card -->
            <div class="bg-white/80 dark:bg-gray-800/70 backdrop-blur-md rounded-2xl p-6 border border-white/40 dark:border-gray-700/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.1)] flex-1 hover:border-orange-500/40 transition-all hover:shadow-lg hover:shadow-orange-500/10 cursor-pointer active:scale-[0.99]">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Alerts by Risk
                    </h2>
                </div>
                
                @php
                    $risks = [
                        ['id' => 'critical', 'label' => 'Critical', 'color' => 'bg-red-500', 'bg' => 'bg-red-100'],
                        ['id' => 'high', 'label' => 'High', 'color' => 'bg-orange-500', 'bg' => 'bg-orange-100'],
                        ['id' => 'medium', 'label' => 'Medium', 'color' => 'bg-yellow-500', 'bg' => 'bg-yellow-100'],
                        ['id' => 'low', 'label' => 'Low', 'color' => 'bg-emerald-500', 'bg' => 'bg-emerald-100']
                    ];
                    $totalRisk = array_sum($riskCounts->toArray() ?? [0]);
                @endphp

                <div class="space-y-4">
                    @foreach($risks as $risk)
                        @php
                            $count = $riskCounts[$risk['id']] ?? 0;
                            $percent = $totalRisk > 0 ? round(($count / $totalRisk) * 100) : 0;
                        @endphp
                        <div>
                            <div class="flex justify-between items-end mb-1.5">
                                <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ $risk['label'] }} <span class="text-xs text-gray-400 ml-1">({{ $percent }}%)</span></span>
                                <span class="text-sm font-black text-gray-900 dark:text-white">{{ number_format($count) }}</span>
                            </div>
                            <div class="w-full bg-gray-100 dark:bg-gray-700 rounded-full h-2">
                                <div class="{{ $risk['color'] }} h-2 rounded-full" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Graphical Key -->
                <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/50">
                    <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-3">Confidence Score Key</p>
                    <div class="grid grid-cols-2 gap-y-2 gap-x-4 text-xs font-semibold">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.5)]"></span>
                            <span class="text-gray-700 dark:text-gray-300">Critical: &ge; 90%</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-orange-500 shadow-[0_0_8px_rgba(249,115,22,0.5)]"></span>
                            <span class="text-gray-700 dark:text-gray-300">High: 80% - 89%</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-yellow-500 shadow-[0_0_8px_rgba(234,179,8,0.5)]"></span>
                            <span class="text-gray-700 dark:text-gray-300">Medium: 70% - 79%</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.5)]"></span>
                            <span class="text-gray-700 dark:text-gray-300">Low: &lt; 70%</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<style>
@keyframes ticker {
    0% { transform: translateX(100vw); }
    100% { transform: translateX(-100%); }
}
@keyframes radar-spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
</style>

<script src="{{ asset('js/apexcharts.min.js') }}"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const hourlyData = @json($hourlyActivity);
    
    // Data is already chronological (0 to 23 of today), ensure it's an array
    const sortedData = Array.isArray(hourlyData) ? hourlyData : Object.values(hourlyData);
    
    const categories = sortedData.map(d => d.hour);
    const seriesTotal = sortedData.map(d => d.total);
    const seriesMatched = sortedData.map(d => d.matched);

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const textColor = isDark ? '#9ca3af' : '#6b7280';
    const gridColor = isDark ? '#374151' : '#f3f4f6';

    const options = {
        series: [{
            name: 'Total Detections',
            data: seriesTotal
        }, {
            name: 'Confirmed Matches',
            data: seriesMatched
        }],
        chart: {
            height: 280,
            type: 'area',
            fontFamily: 'inherit',
            toolbar: { show: false },
            zoom: { enabled: false },
            background: 'transparent',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 800,
            }
        },
        colors: ['#3b82f6', '#10b981'], // Blue and Emerald
        dataLabels: { enabled: false },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        fill: {
            type: 'gradient',
            gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.4,
                opacityTo: 0.05,
                stops: [0, 90, 100]
            }
        },
        xaxis: {
            categories: categories,
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: {
                style: { colors: textColor, fontSize: '12px', fontWeight: 600 }
            }
        },
        yaxis: {
            labels: {
                style: { colors: textColor, fontSize: '12px', fontWeight: 600 }
            }
        },
        grid: {
            borderColor: gridColor,
            strokeDashArray: 4,
            yaxis: { lines: { show: true } }
        },
        theme: { mode: isDark ? 'dark' : 'light' },
        legend: {
            position: 'top',
            horizontalAlign: 'right',
            offsetY: -20,
            labels: { colors: textColor }
        },
        tooltip: {
            theme: isDark ? 'dark' : 'light',
            y: { formatter: function (val) { return val + " faces" } }
        }
    };

    if (typeof ApexCharts !== 'undefined') {
        const chart = new ApexCharts(document.querySelector("#activityChart"), options);
        chart.render();

        // Fetch real-time data dynamically to keep the chart accurate
        setInterval(async () => {
            try {
                const response = await fetch("{{ route('icis.dashboard.stats') }}");
                if (response.ok) {
                    const data = await response.json();
                    if (data.hourlyActivity) {
                        const newSorted = Array.isArray(data.hourlyActivity) ? data.hourlyActivity : Object.values(data.hourlyActivity);
                        chart.updateSeries([{
                            name: 'Total Detections',
                            data: newSorted.map(d => d.total)
                        }, {
                            name: 'Confirmed Matches',
                            data: newSorted.map(d => d.matched)
                        }]);
                    }
                }
            } catch (err) {
                console.error("Failed to fetch dashboard stats", err);
            }
        }, 15000);
    } else {
        document.querySelector("#activityChart").innerHTML = '<div style="display:flex;height:100%;align-items:center;justify-content:center;color:var(--muted);font-weight:600;">Charts are disabled (Offline Mode)</div>';
    }
});
</script>
@endsection