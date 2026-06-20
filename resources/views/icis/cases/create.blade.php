@extends('layouts.app')

@section('content')
    <div class="card">
        <h1>New Incident Case</h1>
        <p>Create an investigation record before linking recognition alerts and evidence.</p>
    </div>

    <form class="card" method="POST" action="{{ route('icis.cases.store') }}">
        @csrf
        <div class="grid grid-2">
            <div>
                <label for="title">Case Title</label>
                <input id="title" name="title" value="{{ old('title') }}" required>
            </div>
            <div>
                <label for="incident_location">Incident Location</label>
                <input id="incident_location" name="incident_location" value="{{ old('incident_location') }}">
            </div>
            <div>
                <label for="incident_date">Incident Date</label>
                <input id="incident_date" type="date" name="incident_date" value="{{ old('incident_date') }}">
            </div>
            <div>
                <label for="incident_time">Incident Time</label>
                <input id="incident_time" type="time" name="incident_time" value="{{ old('incident_time') }}">
            </div>
        </div>

        <label for="people_involved">People Involved</label>
        <textarea id="people_involved" name="people_involved" rows="3">{{ old('people_involved') }}</textarea>

        <label for="summary">Case Summary</label>
        <textarea id="summary" name="summary" rows="5">{{ old('summary') }}</textarea>

        <div style="margin-top:1rem;">
            <button type="submit">Create Case</button>
        </div>
    </form>
@endsection
