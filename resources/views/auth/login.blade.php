@extends('layouts.app')

@section('title', 'Sign In')

@section('content')
{{-- Same one-screen layout as Create account: brand panel on desktop, the form
     alone on phones and tablets, fitted between the header and the bottom nav. --}}
<div class="pe-auth">
    @include('auth.partials.aside', ['title' => 'Welcome <em>back</em>'])

    <div class="pe-auth__main">
        <div class="pe-auth__panel">
            <header class="pe-auth__head">
                <h1 class="pe-auth__title">Sign in</h1>
                <p class="pe-auth__switch">New to Pure Elegance? <a href="{{ route('register') }}">Create an account</a></p>
            </header>

            @if(session('status'))
                <p class="pe-auth__status" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}" class="pe-auth__form">
                @csrf

                <div class="pe-field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           required autofocus autocomplete="username" inputmode="email"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')<p class="pe-field__error" id="email-error">{{ $message }}</p>@enderror
                </div>

                <div class="pe-field">
                    <div class="pe-field__labelrow">
                        <label for="password">Password</label>
                        @if(Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="pe-field__aside-link">Forgot password?</a>
                        @endif
                    </div>
                    <div class="pe-field__pw">
                        <input id="password" type="password" name="password"
                               required autocomplete="current-password"
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="pe-field__reveal" data-reveal-password aria-pressed="false" aria-controls="password">Show</button>
                    </div>
                    @error('password')<p class="pe-field__error" id="password-error">{{ $message }}</p>@enderror
                </div>

                <label class="pe-check">
                    <input type="checkbox" name="remember" @checked(old('remember'))>
                    <span>Keep me signed in</span>
                </label>

                <button type="submit" class="pe-btn pe-btn--ink pe-btn--block pe-auth__submit">Sign in</button>
            </form>
        </div>
    </div>
</div>
@endsection
