@extends('layouts.app')
@section('title', 'MikroTik backup and restore')
@section('content')
<div class="page-heading"><div><p class="eyebrow">ROUTER OPERATIONS</p><h1>MikroTik backup / restore</h1><p class="muted">Save private RouterOS configuration exports and stage a configuration for operator-controlled restore.</p></div></div>
<div class="info-banner"><span class="info-icon">!</span><span>Backups are stored privately and omit sensitive secrets. Restore files are staged only: review and import them on the intended router yourself. RouterOS configuration imports can disrupt network access; take a fresh backup first.</span></div>
<div class="integration-grid">
<div class="panel form-panel"><div class="panel-heading"><h2>Create router backup</h2><p class="muted">Fetch a RouterOS text export with show-sensitive=no.</p></div><form method="post" action="{{ route('admin.backups.create') }}">@csrf<button class="button primary">Create backup now</button></form></div>
<div class="panel form-panel"><div class="panel-heading"><h2>Stage restore file</h2><p class="muted">Upload a RouterOS text export for private review and manual import.</p></div><form method="post" action="{{ route('admin.backups.restore') }}" enctype="multipart/form-data" class="form-stack">@csrf<label>RouterOS .rsc file<input type="file" name="restore_file" accept=".rsc,.txt" required></label><button class="button danger-outline">Stage restore file</button></form></div>
</div>
<div class="section-heading"><div><h2>Private backup archive</h2><p class="muted">Administrator-only downloads</p></div></div>
<div class="panel table-wrap"><table><thead><tr><th>Created</th><th>Type</th><th>Filename</th><th>Size</th><th>SHA-256</th><th>Created by</th><th>Download</th></tr></thead><tbody>
@forelse($backups as $backup)<tr><td>{{ $backup->created_at->format('M j, Y g:i A') }}</td><td><span class="badge {{ $backup->kind === 'backup' ? 'active' : 'pending' }}">{{ $backup->kind === 'backup' ? 'Router export' : 'Restore staged' }}</span></td><td>{{ $backup->original_name }}</td><td>{{ number_format($backup->file_size / 1024, 1) }} KB</td><td><code>{{ substr($backup->sha256, 0, 16) }}…</code></td><td>{{ $backup->creator->name }}</td><td><a class="text-link" href="{{ route('admin.backups.download', $backup) }}">Download</a></td></tr>@empty<tr><td colspan="7" class="empty">No router backups or restore files yet.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $backups->links() }}</div>
@endsection
