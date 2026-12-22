@extends('layouts.app')
@section('title', 'My account')
@section('content')
<div class="page-heading"><div><p class="eyebrow">CUSTOMER PORTAL</p><h1>Hello, {{ $subscriber->name }}</h1><p class="muted">Your service and billing details in one place.</p></div><span class="badge {{ $subscriber->status }}">{{ ucfirst($subscriber->status) }} service</span></div>
<div class="metric-grid customer-metrics">
    <article class="metric"><div class="metric-top"><span>Your plan</span><span class="metric-icon blue">⌁</span></div><strong>{{ $subscriber->plan->name }}</strong><small>{{ $subscriber->plan->speed }}</small></article>
    <article class="metric"><div class="metric-top"><span>Monthly charge</span><span class="metric-icon green">₱</span></div><strong>{{ config('billing.currency') }} {{ number_format((float) $subscriber->plan->price, 2) }}</strong><small>Pay by the invoice due date</small></article>
    <article class="metric"><div class="metric-top"><span>PPPoE username</span><span class="metric-icon blue">◎</span></div><strong class="username">{{ $subscriber->pppoe_username }}</strong><small>Contact support to update credentials</small></article>
</div>
@if($notifications->isNotEmpty())
<div class="section-heading"><div><h2>Notifications</h2><p class="muted">Recent account updates</p></div></div>
<div class="notice-list">@foreach($notifications as $notification)<article class="notice"><span class="notice-dot"></span><div><b>{{ data_get($notification->data, 'subject') }}</b><p>{{ data_get($notification->data, 'message') }}</p><small>{{ $notification->created_at->diffForHumans() }}</small></div><form method="post" action="{{ route('portal.notifications.read', $notification->id) }}">@csrf<button class="text-link" type="submit">Mark read</button></form></article>@endforeach</div>
@endif
<div class="section-heading"><div><h2>Your invoices</h2><p class="muted">View and pay your internet service bills</p></div><a class="text-link" href="{{ route('portal.payments') }}">Payment history →</a></div>
<div class="panel table-wrap"><table><thead><tr><th>Invoice</th><th>Billing period</th><th>Due date</th><th>Amount</th><th>Status</th><th>Payment</th></tr></thead><tbody>
@forelse($invoices as $invoice)
<tr><td class="strong">{{ $invoice->invoice_number }}</td><td>{{ $invoice->period_start->format('M j') }} – {{ $invoice->period_end->format('M j, Y') }}</td><td>{{ $invoice->due_date->format('M j, Y') }}</td><td>{{ config('billing.currency') }} {{ number_format((float) $invoice->amount, 2) }}</td><td><span class="badge {{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span></td><td>
@if($invoice->status === 'paid')<span class="muted">Paid</span>@else<form method="post" action="{{ route('portal.checkout', $invoice) }}">@csrf<button class="button small primary" type="submit">Pay online</button></form>@endif
</td></tr>
@empty<tr><td colspan="6" class="empty">Your invoices will appear here.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $invoices->links() }}</div>
@endsection
