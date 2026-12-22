@extends('layouts.app')
@section('title', 'Payment history')
@section('content')
<div class="page-heading"><div><p class="eyebrow">CUSTOMER PORTAL</p><h1>Payment history</h1><p class="muted">Your confirmed payments and receipt references.</p></div><a class="button primary" href="{{ route('portal.dashboard') }}">← My account</a></div>
<div class="metric-grid"><article class="metric"><div class="metric-top"><span>Total payments</span><span class="metric-icon blue">＄</span></div><strong>{{ number_format($payments->total()) }}</strong><small>Confirmed transactions</small></article><article class="metric"><div class="metric-top"><span>Total paid</span><span class="metric-icon green">✓</span></div><strong>{{ config('billing.currency') }} {{ number_format((float) $total, 2) }}</strong><small>All-time payment total</small></article></div>
<div class="panel table-wrap"><table><thead><tr><th>Payment date</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Amount</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->paid_at->format('M j, Y g:i A') }}</td><td class="strong">{{ $payment->invoice->invoice_number }}</td><td>{{ ucfirst($payment->method) }}</td><td>{{ $payment->reference ?: '—' }}</td><td class="strong">{{ config('billing.currency') }} {{ number_format((float) $payment->amount, 2) }}</td></tr>
@empty<tr><td colspan="5" class="empty">No confirmed payments yet.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $payments->links() }}</div>
@endsection
