<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · {{ config('app.name', 'NetBill') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/netbill-connection-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
    <div class="login-card">
        <a class="brand login-brand" href="{{ route('login') }}"><img class="brand-mark" src="{{ asset('images/netbill-connection-mark.svg') }}" alt=""><span>{{ config('app.name', 'NetBill') }}</span></a>
        <p class="eyebrow">PPPoE BILLING PORTAL</p>
        <h1>Welcome back</h1>
        <p class="muted">Sign in to manage your internet account.</p>
        @if($turnstileEnabled && ! $turnstileConfigured)
            <div class="alert error">Cloudflare Turnstile is only partially configured. Set both site and secret keys in the server environment.</div>
        @endif
        @if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('login.store') }}" class="form-stack">
            @csrf
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
            <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
            <label class="check-label"><input type="checkbox" name="remember"> Remember me</label>
            @if($turnstileConfigured)
                <div class="turnstile-widget">
                    <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="dark" data-size="flexible"></div>
                    @error('turnstile')<p class="turnstile-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <button class="button primary full" type="submit">Sign in <span>→</span></button>
        </form>
        @if($setupAvailable)
            <p class="login-foot">First time here? <a class="text-link" href="{{ route('setup') }}">Create the administrator account</a></p>
        @else
            <p class="login-foot">Need account access? Contact your internet provider.</p>
        @endif
        @if(session('setup_closed'))<p class="login-foot">{{ session('setup_closed') }}</p>@endif
    </div>
    @include('components.page-skeleton', ['variant' => 'auth'])
    @if($turnstileEnabled)
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <script src="{{ asset('js/page-skeleton.js') }}" defer></script>
</body>
</html>
