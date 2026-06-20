@extends('layouts.app')

@section('title', 'Faces Detected Today')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight">Faces Detected Today</h1>
            <p class="text-sm font-semibold text-gray-500 mt-2">Detections that matched known profiles in the database.</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('icis.detections.index') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $date }}" class="px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-semibold text-gray-700 dark:text-gray-300 shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" onchange="this.form.submit()">
                @if($date !== today()->format('Y-m-d'))
                    <a href="{{ route('icis.detections.index') }}" class="px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-sm font-semibold text-gray-700 dark:text-gray-300 transition-colors">Today</a>
                @endif
            </form>
        </div>
    </div>

    <!-- Detections Grid -->
    @if($detections->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($detections as $detection)
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden group hover:border-blue-500/50 hover:shadow-md transition-all">
                    <div class="grid grid-cols-2 h-40 bg-gray-100 dark:bg-gray-900 border-b border-gray-100 dark:border-gray-700">
                        <div class="relative overflow-hidden">
                            @if($detection->probe_image_path)
                                <img src="{{ route('storage.file', ['path' => $detection->probe_image_path]) }}" alt="Probe" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center bg-gray-800 text-gray-400">
                                    <svg class="w-8 h-8 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                </div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            <span class="absolute bottom-2 left-2 text-[10px] font-bold text-white uppercase tracking-wider bg-black/50 px-2 py-0.5 rounded">Detected</span>
                        </div>
                        <div class="relative overflow-hidden">
                            @if($detection->knownPerson && $detection->knownPerson->primary_image_path)
                                <img src="{{ route('storage.file', ['path' => $detection->knownPerson->primary_image_path]) }}" alt="Matched" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center bg-gray-800 text-gray-400">
                                    <svg class="w-8 h-8 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                </div>
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            <span class="absolute bottom-2 left-2 text-[10px] font-bold text-white uppercase tracking-wider bg-black/50 px-2 py-0.5 rounded">Database</span>
                        </div>
                    </div>
                    
                    <div class="p-5">
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white leading-tight"><a href="{{ $detection->knownPerson ? route('icis.persons.show', $detection->knownPerson) : '#' }}" class="hover:text-blue-600 transition-colors">{{ $detection->knownPerson->full_name ?? 'Unknown Match' }}</a></h3>
                                <p class="text-xs font-semibold text-gray-500 mt-1 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ $detection->created_at->format('H:i:s') }}
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-xs font-bold {{ $detection->score >= 0.8 ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' }}">
                                    {{ round($detection->score * 100, 1) }}% Match
                                </span>
                            </div>
                        </div>
                        
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $detections->links() }}
        </div>
    @else
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm p-12 text-center">
            <div class="w-16 h-16 bg-gray-50 dark:bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2">No Matches Found</h3>
            <p class="text-gray-500 dark:text-gray-400 font-medium">No biometric matches were recorded on {{ \Carbon\Carbon::parse($date)->format('F j, Y') }}.</p>
        </div>
    @endif
</div>
@endsection
