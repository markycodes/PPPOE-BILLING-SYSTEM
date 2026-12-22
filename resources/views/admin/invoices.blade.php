@extends('layouts.app')
@section('title', 'Invoices')
@section('content')
<div class="page-heading"><div><p class="eyebrow">BILLING & PAYMENTS</p><h1>Invoices</h1><p class="muted">Automated invoices, payment records, and due account balances.</p></div>@if(auth()->user()->canManageWorkspace())<form method="post" action="{{ route('admin.invoices.run') }}">@csrf<button class="button primary" type="submit">Run billing now <span>↻</span></button></form>@endif</div>
<div class="info-banner"><span class="info-icon">i</span><span>Automatic billing runs daily at 08:00. Each subscriber gets one invoice per month. Past-due unpaid accounts are suspended after the configured grace period.</span></div>
<div class="panel table-wrap"><table><thead><tr><th>Invoice</th><th>Customer</th><th>Period</th><th>Due date</th><th>Amount</th><th>Status</th><th>Record payment</th></tr></thead><tbody>
@forelse($invoices as $invoice)
<tr><td class="strong">{{ $invoice->invoice_number }}</td><td>{{ $invoice->subscriber->name }}<small class="table-sub">{{ $invoice->subscriber->pppoe_username }}</small></td><td>{{ $invoice->period_start->format('M Y') }}</td><td>{{ $invoice->due_date->format('M j, Y') }}</td><td>{{ config('billing.currency') }} {{ number_format((float) $invoice->amount, 2) }}</td><td><span class="badge {{ $invoice->status }}">{{ ucfirst($invoice->status) }}</span></td><td>
@if($invoice->status !== 'paid' && auth()->user()->canManageWorkspace())<form method="post" action="{{ route('admin.invoices.payments.store', $invoice) }}" class="payment-form">@csrf<select name="method" aria-label="Payment method"><option value="cash">Cash</option><option value="bank">Bank</option><option value="gcash">GCash</option><option value="other">Other</option></select><input name="reference" placeholder="Reference"><button class="button small primary" type="submit">Paid</button></form>@elseif($invoice->status === 'paid')<span class="muted">Settled</span>@else<span class="muted">Read only</span>@endif
</td></tr>
@empty<tr><td colspan="7" class="empty">No invoices yet. Run billing to generate this month’s invoices.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination">{{ $invoices->links() }}</div>
@endsection
