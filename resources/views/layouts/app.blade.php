<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name', 'NetBill') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/netbill-connection-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ auth()->user()->hasAdminWorkspaceAccess() ? route('admin.dashboard') : route('portal.dashboard') }}">
            <img class="brand-mark" src="{{ asset('images/netbill-connection-mark.svg') }}" alt=""><span>{{ config('app.name', 'NetBill') }}</span>
        </a>
        <div class="nav-label">{{ auth()->user()->hasAdminWorkspaceAccess() ? 'MANAGEMENT' : 'ACCOUNT' }}</div>
        <nav class="sidebar-nav" aria-label="Main navigation">
            @if(auth()->user()->hasAdminWorkspaceAccess())
                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><span>◫</span> Overview</a>
                <a class="nav-link {{ request()->routeIs('admin.subscribers') ? 'active' : '' }}" href="{{ route('admin.subscribers') }}"><span>◎</span> Subscribers</a>
                <a class="nav-link {{ request()->routeIs('admin.plans') ? 'active' : '' }}" href="{{ route('admin.plans') }}"><span>▤</span> Plans</a>
                <a class="nav-link {{ request()->routeIs('admin.invoices') ? 'active' : '' }}" href="{{ route('admin.invoices') }}"><span>▧</span> Invoices</a>
                <a class="nav-link {{ request()->routeIs('admin.payments') ? 'active' : '' }}" href="{{ route('admin.payments') }}"><span>＄</span> Payments</a>
                <a class="nav-link {{ request()->routeIs('admin.inventory') ? 'active' : '' }}" href="{{ route('admin.inventory') }}"><span>▣</span> Inventory</a>
                <a class="nav-link {{ request()->routeIs('admin.pon') ? 'active' : '' }}" href="{{ route('admin.pon') }}"><span>⌁</span> PON management</a>
                <a class="nav-link {{ request()->routeIs('admin.coverage') ? 'active' : '' }}" href="{{ route('admin.coverage') }}"><span>⌖</span> Map coverage</a>
                <a class="nav-link {{ request()->routeIs('admin.integrations') ? 'active' : '' }}" href="{{ route('admin.integrations') }}"><span>⤳</span> Integrations</a>
                @if(auth()->user()->is_admin)
                    <span class="nav-label nav-sub-label">ADMIN TOOLS</span>
                    <a class="nav-link {{ request()->routeIs('admin.staff') ? 'active' : '' }}" href="{{ route('admin.staff') }}"><span>♙</span> Add staff</a>
                    <a class="nav-link {{ request()->routeIs('admin.backups') ? 'active' : '' }}" href="{{ route('admin.backups') }}"><span>◧</span> Router backup</a>
                @endif
            @else
                <a class="nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}" href="{{ route('portal.dashboard') }}"><span>◫</span> My account</a>
            @endif
        </nav>
        <div class="sidebar-bottom">
            <div class="user-chip"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->is_admin ? 'Administrator' : (auth()->user()->staff_role ? ucfirst(auth()->user()->staff_role) : 'Subscriber') }}</small></span></div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="logout" type="submit">Sign out <span>↗</span></button></form>
        </div>
    </aside>
    <main class="main">
        <header class="topbar"><span>{{ now()->format('l, F j, Y') }}</span><span class="secure-label"><i></i> Network operations <span class="topbar-separator">/</span> {{ auth()->user()->is_admin ? 'Administrator' : (auth()->user()->staff_role ? ucfirst(auth()->user()->staff_role) : 'Subscriber portal') }}</span></header>
        <section class="content">
            @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
            @if(session('warning'))<div class="alert warning">{{ session('warning') }}</div>@endif
            @if($errors->any())<div class="alert error"><b>Please check the information below.</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </section>
    </main>
</div>
@include('components.page-skeleton')
<script src="{{ asset('js/page-skeleton.js') }}" defer></script>
</body>
</html>
