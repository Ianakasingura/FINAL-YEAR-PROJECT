@extends('layouts.app')

@section('title', 'Enroll Watchlist Profile')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header Section -->
    <div class="mb-8">
        <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 dark:text-white tracking-tight">Enroll Suspect Profile</h1>
        <p class="text-sm font-semibold text-gray-500 mt-2">Add a new suspect identity to the database for biometric recognition.</p>
    </div>

    <!-- Main Form Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                Subject Details
            </h2>
        </div>

        <form method="POST" action="{{ route('icis.persons.store') }}" enctype="multipart/form-data" class="p-6 space-y-8">
            @csrf

            <!-- Grid: Personal Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="reference_number" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Reference Number <span class="text-red-500">*</span></label>
                    <input type="text" id="reference_number" name="reference_number" value="{{ old('reference_number') }}" required
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">
                </div>
                <div>
                    <label for="full_name" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">
                </div>
                <div>
                    <label for="aliases" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Aliases / Nicknames</label>
                    <input type="text" id="aliases" name="aliases" value="{{ old('aliases') }}"
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">
                </div>
                <div>
                    <label for="consent_reference" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Consent Reference</label>
                    <input type="text" id="consent_reference" name="consent_reference" value="{{ old('consent_reference') }}"
                           class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">
                </div>
                <div>
                    <label for="risk_level" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Risk Level</label>
                    <select id="risk_level" name="risk_level" class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">
                        @foreach (['low', 'medium', 'high', 'critical'] as $level)
                            <option value="{{ $level }}" @selected(old('risk_level', 'medium') === $level)>{{ ucfirst($level) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Status</label>
                    <select id="status" name="status" class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">
                        @foreach (['active', 'inactive', 'archived'] as $status)
                            <option value="{{ $status }}" @selected(old('status', 'active') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Face Images Upload -->
            <div class="pt-6 border-t border-gray-100 dark:border-gray-700">
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Biometric Templates <span class="text-red-500">*</span>
                </h3>
                
                <div class="flex items-center justify-center w-full">
                    <label for="face_images" class="flex flex-col items-center justify-center w-full h-48 rounded-xl cursor-pointer bg-gray-50/50 dark:bg-gray-800/30 border-2 border-dashed border-gray-300 dark:border-gray-600 hover:border-blue-500 hover:bg-blue-50/30 dark:hover:border-blue-400 dark:hover:bg-blue-900/20 transition-all group">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <div class="p-3 bg-white dark:bg-gray-700 rounded-full shadow-sm group-hover:scale-110 transition-transform mb-3 border border-gray-100 dark:border-gray-600">
                                <svg class="w-8 h-8 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                </svg>
                            </div>
                            <p class="mb-2 text-sm text-gray-700 dark:text-gray-300"><span class="font-bold text-blue-600 dark:text-blue-400">Click to upload</span> or drag and drop</p>
                            <p class="text-xs text-gray-500">Minimum required images: <span class="font-bold">{{ $requiredImages ?? 1 }}</span></p>
                        </div>
                        <input id="face_images" type="file" name="face_images[]" accept="image/*" multiple required class="hidden" />
                    </label>
                </div>
            </div>

            <!-- Notes -->
            <div class="pt-6 border-t border-gray-100 dark:border-gray-700">
                <label for="notes" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Additional Notes</label>
                <textarea id="notes" name="notes" rows="4" class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors shadow-sm">{{ old('notes') }}</textarea>
            </div>

            <!-- Submit -->
            <div class="pt-6 flex justify-end">
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-8 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-sm shadow-lg shadow-blue-500/30 hover:shadow-xl hover:shadow-blue-500/40 transition-all duration-300">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    Enroll Profile
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
