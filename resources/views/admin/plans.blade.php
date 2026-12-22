@extends('layouts.app')
@section('title', 'Plans')
@section('content')
<div class="page-heading"><div><p class="eyebrow">SERVICE CATALOG</p><h1>Internet plans</h1><p class="muted">Set plan pricing and router-enforced upload/download speeds.</p></div></div>
@if(auth()->user()->canManageWorkspace())
<div class="panel form-panel"><div class="panel-heading"><div><h2>Create a plan</h2><p class="muted">When a subscriber is created with this plan, NetBill applies these limits to the matching MikroTik PPPoE profile.</p></div></div>
<form method="post" action="{{ route('admin.plans.store') }}" class="form-grid plan-form">@csrf
    <label>Plan name<input name="name" value="{{ old('name') }}" placeholder="Home Fiber" required></label>
    <label>Upload limit (Mbps)<input type="number" name="upload_mbps" value="{{ old('upload_mbps') }}" placeholder="20" min="0.01" max="100000" step="0.01" required></label>
    <label>Download limit (Mbps)<input type="number" name="download_mbps" value="{{ old('download_mbps') }}" placeholder="100" min="0.01" max="100000" step="0.01" required></label>
    <label>Monthly price ({{ config('billing.currency') }})<input type="number" name="price" value="{{ old('price') }}" step="0.01" min="0.01" required></label>
    <div class="form-actions"><button class="button primary" type="submit">Add plan</button></div>
</form></div>
@endif
<div class="section-heading"><div><h2>Available plans</h2><p class="muted">Monthly pricing</p></div></div>
<div class="plan-grid">@forelse($plans as $plan)<article class="plan-card"><span class="plan-icon">⌁</span><p class="eyebrow">↑ {{ $plan->upload_mbps ?? 'Not configured' }} Mbps upload · ↓ {{ $plan->download_mbps ?? 'Not configured' }} Mbps download</p><h2>{{ $plan->name }}</h2><div class="plan-price">{{ config('billing.currency') }} {{ number_format((float) $plan->price, 2) }}<small> / month</small></div><div class="plan-footer"><span>{{ $plan->subscribers_count }} subscribers</span><span class="badge active">Active</span></div></article>@empty<div class="panel empty">Create a plan before adding subscribers.</div>@endforelse</div>
@endsection
