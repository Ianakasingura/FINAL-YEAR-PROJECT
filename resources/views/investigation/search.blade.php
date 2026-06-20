@extends('layouts.app')

@section('content')
<div class="container">
    <div class="page-header" style="flex-direction: column; align-items: flex-start; gap: 0.5rem; padding-bottom: 1.5rem;">
        <h1 style="margin: 0; font-size: 1.75rem;">🔍 Advanced Attribute Search</h1>
        <p style="margin: 0;">Filter raw camera detections by physical attributes, even if a face match was not found.</p>
    </div>

    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 1.5rem;">
        <!-- Filter Sidebar -->
        <div>
            <form action="{{ route('icis.investigation.search') }}" method="GET" class="card" style="position: sticky; top: 90px;">
                <h3 style="margin-bottom: 1rem;">Filters</h3>
                
                <label for="date">Date</label>
                <input type="date" name="date" id="date" value="{{ request('date', request()->has('date') ? '' : now()->toDateString()) }}" style="width: 100%; margin-bottom: 1rem; padding: 0.5rem; border: 1px solid var(--border); border-radius: 6px;">

                <label for="location">Camera / Location</label>
                <input type="text" name="location" id="location" placeholder="e.g. Main Gate, Live..." value="{{ request('location') }}" style="width: 100%; margin-bottom: 1rem; padding: 0.5rem; border: 1px solid var(--border); border-radius: 6px;">

                <label for="gender">Gender</label>
                <select name="gender" id="gender">
                    <option value="">Any</option>
                    <option value="male" {{ request('gender') == 'male' ? 'selected' : '' }}>Male</option>
                    <option value="female" {{ request('gender') == 'female' ? 'selected' : '' }}>Female</option>
                </select>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 0.5rem;">
                    <div>
                        <label for="min_age">Min Age</label>
                        <input type="number" name="min_age" id="min_age" value="{{ request('min_age') }}" min="0" max="100">
                    </div>
                    <div>
                        <label for="max_age">Max Age</label>
                        <input type="number" name="max_age" id="max_age" value="{{ request('max_age') }}" min="0" max="100">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 1rem;">
                    <div>
                        <label for="top_type">Top Type</label>
                        <select name="top_type" id="top_type">
                            <option value="">Any</option>
                            <option value="shirt" {{ request('top_type') == 'shirt' ? 'selected' : '' }}>Shirt/T-Shirt</option>
                            <option value="jacket" {{ request('top_type') == 'jacket' ? 'selected' : '' }}>Jacket/Coat</option>
                            <option value="sweater" {{ request('top_type') == 'sweater' ? 'selected' : '' }}>Sweater</option>
                            <option value="dress" {{ request('top_type') == 'dress' ? 'selected' : '' }}>Dress</option>
                        </select>
                    </div>
                    <div>
                        <label for="top_color">Top Color</label>
                        <select name="top_color" id="top_color">
                            <option value="">Any</option>
                            <option value="black" {{ request('top_color') == 'black' ? 'selected' : '' }}>Black</option>
                            <option value="white" {{ request('top_color') == 'white' ? 'selected' : '' }}>White</option>
                            <option value="red" {{ request('top_color') == 'red' ? 'selected' : '' }}>Red</option>
                            <option value="blue" {{ request('top_color') == 'blue' ? 'selected' : '' }}>Blue</option>
                            <option value="green" {{ request('top_color') == 'green' ? 'selected' : '' }}>Green</option>
                            <option value="yellow" {{ request('top_color') == 'yellow' ? 'selected' : '' }}>Yellow</option>
                            <option value="brown" {{ request('top_color') == 'brown' ? 'selected' : '' }}>Brown</option>
                            <option value="grey" {{ request('top_color') == 'grey' ? 'selected' : '' }}>Grey</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 1rem;">
                    <div>
                        <label for="bottom_type">Bottom Type</label>
                        <select name="bottom_type" id="bottom_type">
                            <option value="">Any</option>
                            <option value="trousers" {{ request('bottom_type') == 'trousers' ? 'selected' : '' }}>Trousers</option>
                            <option value="skirt" {{ request('bottom_type') == 'skirt' ? 'selected' : '' }}>Skirt</option>
                            <option value="shorts" {{ request('bottom_type') == 'shorts' ? 'selected' : '' }}>Shorts</option>
                            <option value="jeans" {{ request('bottom_type') == 'jeans' ? 'selected' : '' }}>Jeans</option>
                        </select>
                    </div>
                    <div>
                        <label for="bottom_color">Bottom Color</label>
                        <select name="bottom_color" id="bottom_color">
                            <option value="">Any</option>
                            <option value="black" {{ request('bottom_color') == 'black' ? 'selected' : '' }}>Black</option>
                            <option value="white" {{ request('bottom_color') == 'white' ? 'selected' : '' }}>White</option>
                            <option value="blue" {{ request('bottom_color') == 'blue' ? 'selected' : '' }}>Blue/Denim</option>
                            <option value="grey" {{ request('bottom_color') == 'grey' ? 'selected' : '' }}>Grey</option>
                            <option value="brown" {{ request('bottom_color') == 'brown' ? 'selected' : '' }}>Brown/Khaki</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-top: 1.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="glasses" value="1" {{ request('glasses') == '1' ? 'checked' : '' }} style="width: auto; min-height: auto;">
                        Wearing Glasses
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="mask" value="1" {{ request('mask') == '1' ? 'checked' : '' }} style="width: auto; min-height: auto;">
                        Wearing Mask
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="beard" value="1" {{ request('beard') == '1' ? 'checked' : '' }} style="width: auto; min-height: auto;">
                        Facial Hair / Beard
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="headwear" value="1" {{ request('headwear') == '1' ? 'checked' : '' }} style="width: auto; min-height: auto;">
                        Headwear (Hat/Helmet)
                    </label>
                </div>

                <button type="submit" style="width: 100%; margin-top: 1.5rem;">Search Detections</button>
                <a href="{{ route('icis.investigation.search') }}" class="btn-secondary" style="width: 100%; margin-top: 0.5rem; text-decoration: none;">Clear Filters</a>
            </form>
        </div>

        <!-- Results Gallery -->
        <div>
            @if($detections->isEmpty())
                <div class="card wide" style="text-align: center; padding: 4rem 1rem; border-style: dashed; background: transparent; box-shadow: none;">
                    <svg style="width:48px; height:48px; color: var(--muted); margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <h3 class="muted" style="margin:0;">No detections found</h3>
                    <p style="margin-top: 0.5rem; font-size: 0.9rem;">Try adjusting your filters.</p>
                </div>
            @else
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
                    @foreach($detections as $detection)
                        <div class="card" style="padding: 0; overflow: hidden; display: flex; flex-direction: column;">
                            @if($detection->probe_image_path)
                                <img src="{{ route('storage.file', ['path' => $detection->probe_image_path]) }}" alt="Probe Image" style="width: 100%; height: 160px; object-fit: cover; border-bottom: 1px solid var(--border);" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'160\'><rect width=\'200\' height=\'160\' fill=\'%23eee\'/><text x=\'50%\' y=\'50%\' dominant-baseline=\'middle\' text-anchor=\'middle\' font-family=\'sans-serif\' font-size=\'14\' fill=\'%23999\'>No Image</text></svg>'">
                            @endif
                            <div style="padding: 0.75rem;">
                                <div style="font-size: 0.75rem; color: var(--muted); margin-bottom: 0.25rem;">
                                    {{ $detection->created_at->format('M j, Y H:i') }}
                                </div>
                                <div style="font-weight: 600; font-size: 0.85rem; margin-bottom: 0.5rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    @php
                                        $fs = $detection->recognitionJob->footageSource ?? null;
                                        $cameraName = $fs ? ($fs->location ?: $fs->title) : 'Unknown Camera';
                                        if (!$fs && isset($detection->metadata['source']) && $detection->metadata['source'] === 'live_camera') {
                                            $cameraName = $detection->metadata['location'] ?? 'Live Camera Feed';
                                        }
                                    @endphp
                                    📸 {{ $cameraName }}
                                </div>
                                
                                <div style="display: flex; flex-wrap: wrap; gap: 0.25rem;">
                                    @if(isset($detection->metadata['gender']))
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem;">{{ ucfirst($detection->metadata['gender']) }}</span>
                                    @endif
                                    @if(isset($detection->metadata['age']))
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem;">~{{ $detection->metadata['age'] }} yrs</span>
                                    @endif
                                    @if(isset($detection->metadata['glasses']) && $detection->metadata['glasses'])
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: var(--accent); color: white; border: none;">👓 Glasses</span>
                                    @endif
                                    @if(isset($detection->metadata['mask']) && $detection->metadata['mask'])
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: var(--danger); color: white; border: none;">😷 Mask</span>
                                    @endif
                                    @if(isset($detection->metadata['beard']) && $detection->metadata['beard'])
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: var(--warning); color: white; border: none;">🧔 Beard</span>
                                    @endif
                                    @if(isset($detection->metadata['headwear']) && $detection->metadata['headwear'])
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: var(--success); color: white; border: none;">🧢 Headwear</span>
                                    @endif
                                    @if(isset($detection->metadata['top_type']))
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: var(--surface-muted); border: 1px solid var(--border);">👚 {{ ucfirst($detection->metadata['top_color'] ?? '') }} {{ ucfirst($detection->metadata['top_type']) }}</span>
                                    @endif
                                    @if(isset($detection->metadata['bottom_type']))
                                        <span class="chip" style="font-size: 0.65rem; padding: 0.1rem 0.4rem; background: var(--surface-muted); border: 1px solid var(--border);">👖 {{ ucfirst($detection->metadata['bottom_color'] ?? '') }} {{ ucfirst($detection->metadata['bottom_type']) }}</span>
                                    @endif
                                </div>

                                @if($detection->matched && $detection->known_person_id)
                                    <div style="margin-top: 0.75rem; padding-top: 0.5rem; border-top: 1px solid var(--border); text-align: center;">
                                        <a href="{{ route('icis.persons.journey', $detection->known_person_id) }}" style="font-size: 0.75rem; font-weight: 800; color: var(--accent); text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 0.25rem;">
                                            📍 View Suspect Journey
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                
                <div style="margin-top: 1.5rem;">
                    {{ $detections->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
