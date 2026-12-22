<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Initial setup · {{ config('app.name', 'NetBill') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/netbill-connection-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
    <div class="login-card">
        <a class="brand login-brand" href="{{ route('setup') }}"><img class="brand-mark" src="{{ asset('images/netbill-connection-mark.svg') }}" alt=""><span>{{ config('app.name', 'NetBill') }}</span></a>
        <p class="eyebrow">ONE-TIME INITIAL SETUP</p>
        <h1>Create your administrator</h1>
        <p class="muted">Set up the first administrator account for this billing system. Public account creation closes after setup.</p>
        @if($errors->any())<div class="alert error"><b>Please check the information below.</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('setup.store') }}" class="form-stack">
            @csrf
            <label>Administrator name<input name="name" value="{{ old('name') }}" required maxlength="255" autofocus autocomplete="name"></label>
            <label>Email address<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label>Password (12+ characters)<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
            <label>Confirm password<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label>
            <button class="button primary full" type="submit">Create administrator <span>→</span></button>
        </form>
        <p class="login-foot"><a class="text-link" href="{{ route('login') }}">Back to sign in</a></p>
    </div>
    @include('components.page-skeleton', ['variant' => 'auth'])
    <script src="{{ asset('js/page-skeleton.js') }}" defer></script>
</body>
</html>
