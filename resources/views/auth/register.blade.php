@extends('layouts.app')

@section('title', 'Create Account')

@section('content')
{{-- One screen, no scrolling: on desktop a brand panel beside the form, on
     phones and tablets the form alone, sized to the space between the header
     and the bottom nav. --}}
<div class="pe-auth">
    @include('auth.partials.aside', ['title' => 'Your <em>Pure Elegance</em> account'])

    <div class="pe-auth__main">
        <div class="pe-auth__panel">
            <header class="pe-auth__head">
                <h1 class="pe-auth__title">Create account</h1>
                <p class="pe-auth__switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
            </header>

            <form method="POST" action="{{ route('register') }}" class="pe-auth__form" data-auth-form>
                @csrf

                <div class="pe-auth__row">
                    <div class="pe-field">
                        <label for="first_name">First name</label>
                        <input id="first_name" type="text" name="first_name" value="{{ old('first_name') }}"
                               required autofocus autocomplete="given-name"
                               @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>
                        @error('first_name')<p class="pe-field__error" id="first_name-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="pe-field">
                        <label for="last_name">Last name</label>
                        <input id="last_name" type="text" name="last_name" value="{{ old('last_name') }}"
                               required autocomplete="family-name"
                               @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>
                        @error('last_name')<p class="pe-field__error" id="last_name-error">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="pe-field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           required autocomplete="username" inputmode="email"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')<p class="pe-field__error" id="email-error">{{ $message }}</p>@enderror
                </div>

                <div class="pe-field">
                    <label for="phone">Phone <span class="pe-field__optional">optional</span></label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}"
                           autocomplete="tel" inputmode="tel" placeholder="+94 77 123 4567"
                           @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    @error('phone')<p class="pe-field__error" id="phone-error">{{ $message }}</p>@enderror
                </div>

                <div class="pe-auth__row">
                    <div class="pe-field">
                        <label for="password">Password</label>
                        <div class="pe-field__pw">
                            <input id="password" type="password" name="password"
                                   required autocomplete="new-password" aria-describedby="password-hint @error('password') password-error @enderror"
                                   @error('password') aria-invalid="true" @enderror>
                            <button type="button" class="pe-field__reveal" data-reveal-password aria-pressed="false">Show</button>
                        </div>
                    </div>
                    <div class="pe-field">
                        <label for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation"
                               required autocomplete="new-password">
                    </div>
                </div>
                @error('password')
                    <p class="pe-field__error pe-field__error--row" id="password-error">{{ $message }}</p>
                @else
                    <p class="pe-field__hint" id="password-hint">8+ characters, with upper and lower case, a number and a symbol.</p>
                @enderror

                <button type="submit" class="pe-btn pe-btn--ink pe-btn--block pe-auth__submit">Create account</button>
            </form>
        </div>
    </div>
</div>

@endsection
