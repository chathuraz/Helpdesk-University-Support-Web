@extends('layouts.helpdesk')

@section('title', 'Admin Login · University Helpdesk')

@section('nav')
    <a href="{{ route('helpdesk') }}">Back to Helpdesk</a>
@endsection

@section('content')
    <section class="landing" aria-labelledby="login-title">
        @include('partials.sky-illustration')

        <div class="landing-panel">
            <div class="panel-inner">
                <h1 id="login-title">Admin Login</h1>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" novalidate>
                    @csrf

                    <div class="field">
                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                               autocomplete="username" maxlength="50" required autofocus
                               @if ($errors->has('username')) data-invalid="true" @endif>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password"
                               maxlength="255" required @if ($errors->has('password')) data-invalid="true" @endif>
                    </div>

                    <div class="button-stack">
                        <button class="btn btn-primary" type="submit">Log In</button>
                        <a class="btn btn-outline" href="{{ route('helpdesk') }}">Back to Helpdesk</a>
                    </div>

                    <p class="notice">
                        This area is restricted to authorised helpdesk staff. Log in to review, update and
                        resolve support tickets submitted by students and staff.
                    </p>
                </form>
            </div>
        </div>
    </section>
@endsection
