@extends('layouts.app')

@section('title', 'Enroll Suspect')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Enroll New Suspect</h1>
        <a href="{{ route('icis.dashboard') }}" class="text-blue-600 hover:underline">← Back to Dashboard</a>
    </div>

    @if(session('status'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <strong class="font-bold">Enrollment Failed:</strong>
            <ul class="mt-2 list-disc list-inside text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- LEFT: Live camera capture (unchanged) --}}
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Capture Face Angles</h2>
            <div class="relative bg-gray-900 rounded-lg overflow-hidden mb-4">
                <video id="video" class="w-full h-auto" autoplay playsinline style="transform: scaleX(-1);"></video>
                <canvas id="canvas" style="display: none;"></canvas>
                <div class="absolute bottom-2 left-2 right-2 bg-black bg-opacity-70 text-white text-sm p-2 rounded">
                    <span id="quality-message">Initializing camera...</span>
                </div>
            </div>
            <div class="flex gap-2 mb-4">
                <button id="capture-btn" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 disabled:opacity-50" disabled>
                    Capture ({{ $requiredImages }} needed)
                </button>
                <button id="reset-btn" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600">Reset</button>
            </div>
            <div id="preview-container" class="flex flex-wrap gap-2"></div>
            <p class="text-sm text-gray-500 mt-2">Captured: <span id="capture-count">0</span> / {{ $requiredImages }}</p>
        </div>

        {{-- RIGHT: Suspect details form (updated fields) --}}
        <div class="bg-white rounded-lg shadow p-6">
            <form method="POST" action="{{ route('enrollment.store') }}" id="enrollment-form">
                @csrf
                <input type="hidden" name="face_images" id="face_images" value="">

                @php
                    $autoRef = old('reference_number', 'REF-' . strtoupper(\Illuminate\Support\Str::random(10)));
                @endphp
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Reference Number *</label>
                    <input type="text" name="reference_number" value="{{ $autoRef }}" readonly class="mt-1 block w-full border-gray-300 bg-gray-100 cursor-not-allowed text-gray-600 rounded-md shadow-sm font-mono">
                    @error('reference_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Full Name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    @error('full_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Date of Birth *</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    @error('date_of_birth') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Sex *</label>
                    <select name="sex" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                        <option value="">Select</option>
                        <option value="male" {{ old('sex')=='male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ old('sex')=='female' ? 'selected' : '' }}>Female</option>
                        <option value="other" {{ old('sex')=='other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('sex') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Nationality *</label>
                    <input type="text" name="nationality" value="{{ old('nationality') }}" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    @error('nationality') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Phone Number *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    @error('phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="mb-4 border border-blue-100 bg-blue-50/50 p-4 rounded-lg">
                    <p class="text-xs font-semibold text-blue-800 mb-3 uppercase tracking-wide">Identification Required (Fill at least one)</p>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">National ID Number (NIN)</label>
                            <input type="text" name="national_id" id="national_id" value="{{ old('national_id') }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            @error('national_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Passport Number</label>
                            <input type="text" name="passport_number" id="passport_number" value="{{ old('passport_number') }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            @error('passport_number') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">Aliases (nicknames / street names)</label>
                    <input type="text" name="aliases" value="{{ old('aliases') }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    @error('aliases') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit" id="submit-btn" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700" disabled>
                        Enroll Suspect
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // JavaScript for camera capture (identical to previous version)
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const captureBtn = document.getElementById('capture-btn');
    const resetBtn = document.getElementById('reset-btn');
    const previewContainer = document.getElementById('preview-container');
    const captureCountSpan = document.getElementById('capture-count');
    const faceImagesInput = document.getElementById('face_images');
    const submitBtn = document.getElementById('submit-btn');
    const qualityMessageSpan = document.getElementById('quality-message');
    const requiredImages = {{ $requiredImages }};

    let stream = null;
    let capturedImages = [];
    let currentReady = false;
    let fetchAbortController = new AbortController();

    window.addEventListener('beforeunload', () => {
        fetchAbortController.abort();
    });

    async function initCamera() {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: true });
            video.srcObject = stream;
        } catch (err) {
            qualityMessageSpan.innerText = 'Camera access denied or not available.';
            console.error(err);
        }
    }

    function updatePreview() {
        previewContainer.innerHTML = '';
        capturedImages.forEach((imgData, idx) => {
            const img = document.createElement('img');
            img.src = imgData;
            img.className = 'w-16 h-16 object-cover rounded border';
            previewContainer.appendChild(img);
        });
        captureCountSpan.innerText = capturedImages.length;
        faceImagesInput.value = JSON.stringify(capturedImages);
        submitBtn.disabled = capturedImages.length < requiredImages;
        captureBtn.disabled = capturedImages.length >= requiredImages || !currentReady;
    }

    async function analyzeCurrentFrame() {
        if (!video.videoWidth || !video.videoHeight) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const base64 = canvas.toDataURL('image/jpeg', 0.8);

        try {
            const response = await fetch('{{ route("enrollment.analyze-frame") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ image: base64 }),
                signal: fetchAbortController.signal
            });
            const data = await response.json();
            if (data.ok && data.quality) {
                currentReady = data.quality.ready_for_capture === true;
                qualityMessageSpan.innerText = data.quality.message || (currentReady ? 'Face ready. Click Capture.' : 'Adjust position / lighting.');
                captureBtn.disabled = capturedImages.length >= requiredImages || !currentReady;
            } else {
                qualityMessageSpan.innerText = data.message || 'Face not detected.';
                currentReady = false;
                captureBtn.disabled = true;
            }
        } catch (err) {
            if (err.name === 'AbortError') return;
            qualityMessageSpan.innerText = 'Analysis error.';
            currentReady = false;
            captureBtn.disabled = true;
        }
    }

    captureBtn.addEventListener('click', async () => {
        if (capturedImages.length >= requiredImages) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const base64 = canvas.toDataURL('image/jpeg', 0.9);
        capturedImages.push(base64);
        updatePreview();
        currentReady = false;
        captureBtn.disabled = true;
        setTimeout(() => analyzeCurrentFrame(), 100);
    });

    resetBtn.addEventListener('click', () => {
        capturedImages = [];
        updatePreview();
        currentReady = false;
        captureBtn.disabled = true;
        analyzeCurrentFrame();
    });

    setInterval(analyzeCurrentFrame, 500);
    initCamera();
</script>
@endsection