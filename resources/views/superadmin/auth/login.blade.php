@extends('layouts.superadmin')

@section('title', 'Super-admin sign in')

@section('body')
<main class="shell" style="min-height:100vh;display:grid;place-items:center;padding:24px 0;">
    <section class="panel" style="width:min(440px,100%);padding:28px;">
        <div style="margin-bottom:24px;">
            <div style="color:#f4bf32;font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;">SmartColony Platform</div>
            <h1 style="margin:8px 0 5px;font-size:28px;">Super-admin sign in</h1>
            <p class="muted" style="margin:0;font-size:14px;">Access all colonies, modules and records.</p>
        </div>

        @if (session('status'))
            <p role="status" style="color:#86efac;">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" style="margin-bottom:16px;color:#fca5a5;font-size:13px;">
                @foreach ($errors->all() as $error)
                    <p style="margin:4px 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('superadmin.login.attempt') }}">
            @csrf
            <label for="email" style="display:block;margin:14px 0 7px;font-size:13px;font-weight:700;">Email address</label>
            <input class="field" id="email" name="email" type="email" inputmode="email" autocomplete="username"
                value="{{ old('email') }}" required autofocus>

            <label for="password" style="display:block;margin:14px 0 7px;font-size:13px;font-weight:700;">Password</label>
            <input class="field" id="password" name="password" type="password" autocomplete="current-password" required>

            <label style="display:flex;align-items:center;gap:8px;margin:16px 0;color:#9ca3af;font-size:13px;">
                <input type="checkbox" name="remember" value="1">
                Keep me signed in
            </label>
            <button class="button" type="submit" style="width:100%;">Sign in securely</button>
        </form>

        <p style="margin:20px 0 0;text-align:center;font-size:12px;">
            <a class="muted" href="{{ route('login') }}">Back to resident login</a>
        </p>
    </section>
</main>
@endsection
