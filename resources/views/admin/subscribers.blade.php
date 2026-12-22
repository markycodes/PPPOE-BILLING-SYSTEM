@extends('layouts.app')
@section('title', 'Subscribers')
@section('content')
<div class="page-heading"><div><p class="eyebrow">CUSTOMER MANAGEMENT</p><h1>Subscribers</h1><p class="muted">Manage customer accounts and PPPoE connection status.</p></div></div>
@if(auth()->user()->canManageWorkspace())
<div class="panel form-panel"><div class="panel-heading"><div><h2>Add subscriber</h2><p class="muted">Customer PPPoE credentials must already exist on your MikroTik router. The selected plan's upload and download limits are applied automatically when the router API is configured.</p></div></div>
<form method="post" action="{{ route('admin.subscribers.store') }}" class="form-grid">@csrf
    <label>Customer name<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
    <label>Email address<input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Phone number<input name="phone" value="{{ old('phone') }}"></label>
    <label>Service plan<select name="plan_id" required><option value="">Select a plan</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected(old('plan_id') == $plan->id)>{{ $plan->name }} · ↑ {{ $plan->upload_mbps ?? 'Unset' }} Mbps / ↓ {{ $plan->download_mbps ?? 'Unset' }} Mbps · {{ config('billing.currency') }} {{ number_format((float) $plan->price, 2) }}</option>@endforeach</select></label>
    <label>PPPoE username<input name="pppoe_username" value="{{ old('pppoe_username') }}" required></label>
    <label>PON port / splitter reference<input name="pon_port" value="{{ old('pon_port') }}" placeholder="OLT-1 / PON 1 / 1:12"></label>
    <label>Telegram chat ID (optional)<input name="telegram_chat_id" value="{{ old('telegram_chat_id') }}"></label>
    <label>Latitude (optional)<input type="number" name="latitude" value="{{ old('latitude') }}" step="0.0000001" min="-90" max="90"></label>
    <label>Longitude (optional)<input type="number" name="longitude" value="{{ old('longitude') }}" step="0.0000001" min="-180" max="180"></label>
    <label>PPPoE password<input name="pppoe_password" required autocomplete="new-password"></label>
    <label>Portal password (12+ characters)<input type="password" name="portal_password" required minlength="12" autocomplete="new-password"></label>
    <label>Confirm portal password<input type="password" name="portal_password_confirmation" required minlength="12" autocomplete="new-password"></label>
    <label class="wide">Service address<textarea name="address" rows="2">{{ old('address') }}</textarea></label>
    <div class="wide form-actions"><button class="button primary" type="submit">Create subscriber</button></div>
</form></div>
@endif
<div class="section-heading"><div><h2>All subscribers</h2><p class="muted">{{ $subscribers->total() }} customer accounts</p></div></div>
<div class="panel table-wrap"><table><thead><tr><th>Customer</th><th>PPPoE login</th><th>PON port</th><th>Plan and speed</th><th>Status</th><th>Connection</th></tr></thead><tbody>
@forelse($subscribers as $subscriber)
<tr><td><span class="strong">{{ $subscriber->name }}</span><small class="table-sub">{{ $subscriber->email }}</small></td><td>{{ $subscriber->pppoe_username }}</td><td>{{ $subscriber->pon_port ?: '—' }}</td><td><span class="strong">{{ $subscriber->plan->name }}</span><small class="table-sub">↑ {{ $subscriber->plan->upload_mbps ?? 'Unset' }} / ↓ {{ $subscriber->plan->download_mbps ?? 'Unset' }} Mbps</small>
@if(auth()->user()->canManageWorkspace())<form method="post" action="{{ route('admin.subscribers.plan.update', $subscriber) }}" class="plan-change-form">@csrf @method('PATCH')<select name="plan_id" aria-label="Change plan for {{ $subscriber->name }}" required>@foreach($plans as $plan)<option value="{{ $plan->id }}" @selected($subscriber->plan_id === $plan->id)>{{ $plan->name }} · ↑ {{ $plan->upload_mbps ?? 'Unset' }} / ↓ {{ $plan->download_mbps ?? 'Unset' }} Mbps</option>@endforeach</select><button class="button small" type="submit">Apply</button></form>@endif
</td><td><span class="badge {{ $subscriber->status }}">{{ ucfirst($subscriber->status) }}</span></td><td>
@if(auth()->user()->canManageWorkspace())@if($subscriber->status === 'active')<form method="post" action="{{ route('admin.subscribers.suspend', $subscriber) }}">@csrf<button class="button small danger-outline" type="submit">Suspend</button></form>@else<form method="post" action="{{ route('admin.subscribers.reconnect', $subscriber) }}">@csrf<button class="button small success-outline" type="submit">Reconnect</button></form>@endif @else<span class="muted">Read only</span>@endif
</td></tr>
@empty<tr><td colspan="6" class="empty">No subscribers yet.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $subscribers->links() }}</div>
@endsection
