@extends('layouts.app')
@section('title', 'Integrations')
@section('content')
<div class="page-heading"><div><p class="eyebrow">CONNECTED SERVICES</p><h1>Integration settings</h1><p class="muted">Configure provider credentials in the server environment, then test SMS and Telegram delivery.</p></div></div>
<div class="info-banner"><span class="info-icon">i</span><span>Secrets are read from server environment variables and are never displayed or saved in this browser. PayMongo remains the only online payment gateway.</span></div>
<div class="integration-grid">
@foreach($status as $name => $connected)<article class="integration-card"><div class="integration-title"><span>{{ $name }}</span><span class="badge {{ $connected ? 'active' : 'pending' }}">{{ $connected ? 'Configured' : 'Not configured' }}</span></div>
@if($name === 'PayMongo')<p>Online invoice checkout and signed payment webhook handling.</p><small>Set PAYMONGO_SECRET_KEY and PAYMONGO_WEBHOOK_SECRET.</small>
@elseif($name === 'MikroTik')<p>RouterOS REST integration for PPPoE suspension, reconnect, and export backups.</p><small>Set MIKROTIK_URL, MIKROTIK_USERNAME, and MIKROTIK_PASSWORD.</small>
@elseif($name === 'Semaphore SMS')<p>Optional subscriber SMS billing notifications using Semaphore.</p><small>Set SEMAPHORE_API_KEY; provide customer phone numbers.</small>
@elseif($name === 'Telegram')<p>Optional subscriber Telegram billing notifications.</p><small>Set TELEGRAM_BOT_TOKEN and subscriber Telegram chat IDs.</small>
@else<p>Standalone SMS-provider integration is disabled until a provider is selected.</p><small>Semaphore is the configured SMS integration.</small>@endif
</article>@endforeach
</div>
@if(auth()->user()->canManageWorkspace())
<div class="section-heading"><div><h2>Test notification delivery</h2><p class="muted">Send a one-time message using the credentials configured on the server.</p></div></div>
<div class="integration-grid">
<div class="panel form-panel"><div class="panel-heading"><h2>Semaphore SMS</h2><p class="muted">Enter a phone number in international format.</p></div><form method="post" action="{{ route('admin.integrations.semaphore.test') }}" class="form-stack">@csrf<label>Test phone number<input name="phone" placeholder="+639171234567" required></label><button class="button primary">Send test SMS</button></form></div>
<div class="panel form-panel"><div class="panel-heading"><h2>Telegram</h2><p class="muted">Enter a chat ID where the bot is allowed to send messages.</p></div><form method="post" action="{{ route('admin.integrations.telegram.test') }}" class="form-stack">@csrf<label>Test chat ID<input name="chat_id" required></label><button class="button primary">Send test message</button></form></div>
</div>
@endif
@endsection
