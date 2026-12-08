@extends('layouts.superadmin')

@section('title', 'Colony admin sign in')

@section('body')
<main style="min-height:100vh;display:grid;place-items:center;padding:24px;">
    <section class="panel" style="width:min(440px,100%);padding:28px;">
        <div style="margin-bottom:24px;">
            <div style="color:#f4bf32;font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;">SmartColony</div>
            <h1 style="margin:8px 0 5px;font-size:28px;">Colony admin sign in</h1>
            <p class="muted" style="margin:0;font-size:14px;">Manage records for your colony only.</p>
        </div>
        @if ($errors->any())
            <div role="alert" style="margin-bottom:16px;color:#fca5a5;font-size:13px;">
                @foreach ($errors->all() as $error)
                    <p style="margin:4px 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('tenantadmin.login.attempt') }}">
            @csrf
            <label for="email" class="field-label" style="margin-top:14px;">Colony admin email</label>
            <input class="field" id="email" name="email" type="email" autocomplete="username"
                value="{{ old('email') }}" required autofocus>
            <label for="password" class="field-label" style="margin-top:14px;">Password</label>
            <input class="field" id="password" name="password" type="password" autocomplete="current-password" required>
            <label style="display:flex;align-items:center;gap:8px;margin:16px 0;color:#9ca3af;font-size:13px;">
                <input type="checkbox" name="remember" value="1"> Keep me signed in
            </label>
            <button class="button" type="submit" style="width:100%;">Sign in</button>
        </form>
        <p style="margin:20px 0 0;text-align:center;font-size:12px;">
            <a class="muted" href="{{ route('superadmin.login') }}">Platform super-admin login</a>
        </p>
    </section>
</main>
@endsection
