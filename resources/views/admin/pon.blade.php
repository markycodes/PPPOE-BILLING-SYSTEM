@extends('layouts.app')
@section('title', 'PON management')
@section('content')
<div class="page-heading"><div><p class="eyebrow">ACCESS NETWORK</p><h1>PON management</h1><p class="muted">Maintain a vendor-neutral OLT and PON endpoint register.</p></div></div>
<div class="info-banner"><span class="info-icon">i</span><span>Generic inventory only: no OLT vendor API or optical signal polling is configured. Add a PON port/splitter reference on each subscriber record.</span></div>
@if(auth()->user()->canManageWorkspace())
<div class="panel form-panel"><div class="panel-heading"><div><h2>Register PON device</h2><p class="muted">Record the OLT location, model, address, and port capacity.</p></div></div>
<form method="post" action="{{ route('admin.pon.store') }}" class="form-grid">@csrf
<label>Device name<input name="name" required placeholder="OLT Main Office"></label><label>Vendor<input name="vendor" value="Generic" required></label>
<label>Model<input name="model"></label><label>Management IP<input name="management_ip" placeholder="192.0.2.10"></label>
<label>Port count<input type="number" name="port_count" min="1" max="4096" value="16" required></label><label>Status<select name="status"><option value="active">Active</option><option value="maintenance">Maintenance</option><option value="offline">Offline</option></select></label>
<label class="wide">Location<input name="location"></label><div class="wide form-actions"><button class="button primary">Add PON device</button></div>
</form></div>
@endif
<div class="panel table-wrap"><table><thead><tr><th>Device</th><th>Vendor / model</th><th>Management IP</th><th>Location</th><th>PON ports</th><th>Status</th></tr></thead><tbody>
@forelse($devices as $device)<tr><td class="strong">{{ $device->name }}</td><td>{{ $device->vendor }} {{ $device->model }}</td><td>{{ $device->management_ip ?: '—' }}</td><td>{{ $device->location ?: '—' }}</td><td>{{ $device->port_count }}</td><td><span class="badge {{ $device->status === 'active' ? 'active' : 'pending' }}">{{ ucfirst($device->status) }}</span></td></tr>@empty<tr><td colspan="6" class="empty">No PON devices have been registered.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $devices->links() }}</div>
@endsection
