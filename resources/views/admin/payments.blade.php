@extends('layouts.app')
@section('title', 'Payment details')
@section('content')
<div class="page-heading"><div><p class="eyebrow">COLLECTIONS</p><h1>Payment details</h1><p class="muted">Payment methods, transaction references, and customer receipts.</p></div></div>
<div class="metric-grid"><article class="metric"><div class="metric-top"><span>Payments recorded</span><span class="metric-icon blue">＄</span></div><strong>{{ number_format($payments->total()) }}</strong><small>Settled transactions</small></article><article class="metric"><div class="metric-top"><span>Total collected</span><span class="metric-icon green">↗</span></div><strong>{{ config('billing.currency') }} {{ number_format((float) $total, 2) }}</strong><small>Recorded payments</small></article></div>
<div class="panel table-wrap"><table><thead><tr><th>Paid on</th><th>Customer</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Amount</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td>{{ $payment->paid_at->format('M j, Y g:i A') }}</td><td><span class="strong">{{ $payment->invoice->subscriber->name }}</span><small class="table-sub">{{ $payment->invoice->subscriber->email }}</small></td><td class="strong">{{ $payment->invoice->invoice_number }}</td><td><span class="badge active">{{ ucfirst($payment->method) }}</span></td><td>{{ $payment->reference ?: '—' }}</td><td class="strong">{{ config('billing.currency') }} {{ number_format((float) $payment->amount, 2) }}</td></tr>
@empty<tr><td colspan="6" class="empty">Settled payments will appear here.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $payments->links() }}</div>
@endsection
