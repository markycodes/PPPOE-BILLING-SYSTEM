@extends('layouts.app')
@section('title', 'Staff')
@section('content')
<div class="page-heading"><div><p class="eyebrow">TEAM ACCESS</p><h1>Add staff</h1><p class="muted">Create staff logins with role-based access to the management workspace.</p></div></div>
<div class="info-banner"><span class="info-icon">i</span><span>Operators can perform billing and subscriber changes. Viewers have read-only access. Only administrators can manage staff or router backups.</span></div>
<div class="panel form-panel"><div class="panel-heading"><div><h2>Create staff login</h2><p class="muted">Set a temporary password and share it securely with the new staff member.</p></div></div>
<form method="post" action="{{ route('admin.staff.store') }}" class="form-grid">@csrf
<label>Name<input name="name" required maxlength="255"></label><label>Email<input type="email" name="email" required></label>
<label>Role<select name="staff_role"><option value="operator">Operator — billing and customer changes</option><option value="viewer">Viewer — read only</option></select></label>
<label>Password (12+ characters)<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
<label>Confirm password<input type="password" name="password_confirmation" minlength="12" required autocomplete="new-password"></label>
<div class="wide form-actions"><button class="button primary">Create staff account</button></div></form></div>
<div class="panel table-wrap"><table><thead><tr><th>Staff member</th><th>Email</th><th>Role</th><th>Account created</th></tr></thead><tbody>
@forelse($staff as $member)<tr><td class="strong">{{ $member->name }}</td><td>{{ $member->email }}</td><td><span class="badge {{ $member->staff_role === 'operator' ? 'active' : 'pending' }}">{{ ucfirst($member->staff_role) }}</span></td><td>{{ $member->created_at->format('M j, Y') }}</td></tr>@empty<tr><td colspan="4" class="empty">No staff accounts yet.</td></tr>@endforelse
</tbody></table></div><div class="pagination">{{ $staff->links() }}</div>
@endsection
