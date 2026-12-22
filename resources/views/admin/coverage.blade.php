@extends('layouts.app')
@section('title', 'Map coverage')
@section('content')
<div class="page-heading"><div><p class="eyebrow">NETWORK PLANNING</p><h1>Map coverage</h1><p class="muted">Visualize subscriber service locations and planned coverage areas.</p></div></div>
<div class="info-banner"><span class="info-icon">i</span><span>Map markers use customer coordinates entered in subscriber records. Coverage circles are planning estimates, not a signal survey or service-availability guarantee.</span></div>
@if(auth()->user()->canManageWorkspace())
<div class="panel form-panel"><div class="panel-heading"><div><h2>Add coverage area</h2><p class="muted">Place a center point and approximate radius on the map.</p></div></div>
<form method="post" action="{{ route('admin.coverage.store') }}" class="form-grid">@csrf
<label>Area name<input name="name" required maxlength="150"></label><label>Radius (meters)<input type="number" name="radius_meters" value="500" min="50" max="100000" required></label>
<label>Center latitude<input type="number" step="0.0000001" name="latitude" required min="-90" max="90"></label><label>Center longitude<input type="number" step="0.0000001" name="longitude" required min="-180" max="180"></label>
<label class="wide">Description<input name="description" maxlength="1000"></label><div class="wide form-actions"><button class="button primary">Add coverage area</button></div></form></div>
@endif
<div class="panel map-panel"><div id="coverage-map" aria-label="Subscriber and coverage map"></div></div>
<p class="map-legend"><span class="legend-dot subscriber-dot"></span> Subscriber location <span class="legend-dot coverage-dot"></span> Estimated coverage center</p>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
const subscribers = @json($subscribers);
const areas = @json($areas);
const map = L.map('coverage-map').setView([14.5995, 120.9842], 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(map);
const bounds = [];
for (const subscriber of subscribers) {
    const marker = L.circleMarker([subscriber.latitude, subscriber.longitude], {radius: 7, color: '#3269e8', fillOpacity: .85}).addTo(map);
    const label = document.createElement('span');
    label.textContent = `${subscriber.name} (${subscriber.pppoe_username}) · ${subscriber.status}`;
    marker.bindPopup(label);
    bounds.push([subscriber.latitude, subscriber.longitude]);
}
for (const area of areas) {
    L.circle([area.latitude, area.longitude], {radius: area.radius_meters, color: '#dd8d32', fillColor: '#ffc96a', fillOpacity: .16}).addTo(map);
    const marker = L.circleMarker([area.latitude, area.longitude], {radius: 5, color: '#dd8d32'}).addTo(map);
    const label = document.createElement('span');
    label.textContent = `${area.name} · ${area.radius_meters} m planning radius`;
    marker.bindPopup(label);
    bounds.push([area.latitude, area.longitude]);
}
if (bounds.length) map.fitBounds(bounds, {padding: [25, 25], maxZoom: 14});
</script>
@endsection
