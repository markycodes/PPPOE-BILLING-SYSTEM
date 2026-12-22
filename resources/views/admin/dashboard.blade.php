@extends('layouts.app')
@section('title', 'Overview')
@section('content')
<div class="page-heading"><div><p class="eyebrow">OVERVIEW</p><h1>Good day, {{ auth()->user()->name }}</h1><p class="muted">Here’s what’s happening with your network billing.</p></div>@if(auth()->user()->canManageWorkspace())<a class="button primary" href="{{ route('admin.subscribers') }}">＋ Add subscriber</a>@endif</div>
<div class="metric-grid">
    <article class="metric"><div class="metric-top"><span>Total subscribers</span><span class="metric-icon blue">◎</span></div><strong>{{ number_format($subscriberCount) }}</strong><small>Across all service plans</small></article>
    <article class="metric"><div class="metric-top"><span>Active connections</span><span class="metric-icon green">↗</span></div><strong>{{ number_format($activeCount) }}</strong><small>Currently enabled accounts</small></article>
    <article class="metric"><div class="metric-top"><span>Outstanding balance</span><span class="metric-icon orange">₱</span></div><strong>{{ config('billing.currency') }} {{ number_format((float) $outstanding, 2) }}</strong><small>Unpaid invoices</small></article>
</div>
<section class="network-panel">
    <div class="network-heading"><div><p class="eyebrow">NETWORK TOPOLOGY</p><h2>Service connection</h2><p class="muted">How the internet and billing service reach your subscribers.</p></div><span class="network-live"><i></i> CONNECTION MAP</span></div>
    <div class="network-flow">
        <article class="network-node"><span class="network-symbol">↗</span><span class="network-node-copy"><b>Upstream ISP</b><small>Internet source</small></span><span class="network-node-state">WAN</span></article>
        <span class="network-link"><i></i></span>
        <article class="network-node router-node"><span class="network-symbol">⌘</span><span class="network-node-copy"><b>MikroTik</b><small>RouterOS · PPPoE</small></span><span class="network-node-state {{ config('services.mikrotik.url') && config('services.mikrotik.username') && config('services.mikrotik.password') ? 'state-ready' : 'state-pending' }}">{{ config('services.mikrotik.url') && config('services.mikrotik.username') && config('services.mikrotik.password') ? 'API READY' : 'SETUP NEEDED' }}</span></article>
        <span class="network-link"><i></i></span>
        <article class="network-node"><span class="network-symbol">⌁</span><span class="network-node-copy"><b>Access network</b><small>Switch · OLT · fiber</small></span><span class="network-node-state">LAN</span></article>
        <span class="network-link"><i></i></span>
        <article class="network-node subscriber-node"><span class="network-symbol">◎</span><span class="network-node-copy"><b>Subscribers</b><small>{{ number_format($activeCount) }} active accounts</small></span><span class="network-node-state state-ready">PPPoE</span></article>
    </div>
    <div class="network-foot"><span><i class="legend-pulse"></i> Connection path overview</span><a href="{{ route('admin.integrations') }}">Configure integrations <span>→</span></a></div>
</section>
<div class="section-heading"><div><h2>Recent invoices</h2><p class="muted">Latest billing activity</p></div><a class="text-link" href="{{ route('admin.invoices') }}">View all →</a></div>
<div class="panel table-wrap"><table><thead><tr><th>Invoice</th><th>Subscriber</th><th>Due date</th><th>Amount</th><th>Status</th></tr></thead><tbody>
@forelse($recentInvoices as $invoice)
<tr><td class="strong">{{ $invoice->invoice_number }}</td><td>{{ $invoice->subscriber->name }}</td><td>{{ $invoice->due_date->format('M j, Y') }}</td><td>{{ config('billing.currency') }} {{ number_format((float) $invoice->amount, 2) }}</td><td><span class="badge {{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span></td></tr>
@empty<tr><td colspan="5" class="empty">Invoices will appear here after your first billing run.</td></tr>@endforelse
</tbody></table></div>
<div class="section-heading"><div><h2>Recently added subscribers</h2><p class="muted">Latest customer accounts</p></div><a class="text-link" href="{{ route('admin.subscribers') }}">Manage subscribers →</a></div>
<div class="panel table-wrap"><table><thead><tr><th>Customer</th><th>PPPoE username</th><th>Plan</th><th>Status</th></tr></thead><tbody>
@forelse($subscribers as $subscriber)
<tr><td><span class="strong">{{ $subscriber->name }}</span><small class="table-sub">{{ $subscriber->email }}</small></td><td>{{ $subscriber->pppoe_username }}</td><td>{{ $subscriber->plan->name }}</td><td><span class="badge {{ $subscriber->status }}">{{ ucfirst($subscriber->status) }}</span></td></tr>
@empty<tr><td colspan="4" class="empty">Add your first subscriber to get started.</td></tr>@endforelse
</tbody></table></div>
@endsection
