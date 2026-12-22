@extends('layouts.app')
@section('title', 'Inventory')
@section('content')
<div class="page-heading"><div><p class="eyebrow">FIELD OPERATIONS</p><h1>Inventory</h1><p class="muted">Track network equipment and subscriber assignments.</p></div></div>
@if(auth()->user()->canManageWorkspace())
<div class="panel form-panel"><div class="panel-heading"><div><h2>Add inventory item</h2><p class="muted">Record routers, ONTs, cables, and other ISP equipment.</p></div></div>
<form method="post" action="{{ route('admin.inventory.store') }}" class="form-grid">@csrf
<label>Item name<input name="name" required maxlength="150" placeholder="Wi-Fi 6 router"></label><label>Category<input name="category" required maxlength="100" placeholder="Router"></label>
<label>Serial number<input name="serial_number" maxlength="150"></label><label>Status<select name="status"><option value="available">Available</option><option value="maintenance">Maintenance</option><option value="retired">Retired</option></select></label>
<label>Assign to subscriber<select name="subscriber_id"><option value="">Unassigned</option>@foreach($subscribers as $subscriber)<option value="{{ $subscriber->id }}">{{ $subscriber->name }}</option>@endforeach</select></label>
<label>Notes<input name="notes" maxlength="2000"></label><div class="wide form-actions"><button class="button primary">Save inventory item</button></div></form></div>
@endif
<div class="panel table-wrap"><table><thead><tr><th>Equipment</th><th>Category</th><th>Serial</th><th>Assigned subscriber</th><th>Status</th><th>Update</th></tr></thead><tbody>
@forelse($items as $item)<tr><td class="strong">{{ $item->name }}<small class="table-sub">{{ $item->notes }}</small></td><td>{{ $item->category }}</td><td>{{ $item->serial_number ?: '—' }}</td><td>{{ $item->subscriber?->name ?: 'Unassigned' }}</td><td><span class="badge {{ $item->status === 'assigned' ? 'active' : 'pending' }}">{{ ucfirst($item->status) }}</span></td><td>@if(auth()->user()->canManageWorkspace())<form class="payment-form" method="post" action="{{ route('admin.inventory.update', $item) }}">@csrf @method('PATCH')<select name="status" aria-label="Inventory status"><option value="available" @selected($item->status === 'available')>Available</option><option value="assigned" @selected($item->status === 'assigned')>Assigned</option><option value="maintenance" @selected($item->status === 'maintenance')>Maintenance</option><option value="retired" @selected($item->status === 'retired')>Retired</option></select><select name="subscriber_id" aria-label="Assigned subscriber"><option value="">No subscriber</option>@foreach($subscribers as $subscriber)<option value="{{ $subscriber->id }}" @selected($item->subscriber_id === $subscriber->id)>{{ $subscriber->name }}</option>@endforeach</select><button class="button small primary">Save</button></form>@else Read only @endif</td></tr>
@empty<tr><td colspan="6" class="empty">No inventory has been recorded.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $items->links() }}</div>
@endsection
