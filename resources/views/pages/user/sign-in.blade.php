@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
<h1 class="mb-8 text-center font-heading text-3xl font-bold text-black">Welcome Back!</h1>

@include('pages.user.partials.alert')

<form action="{{ route('login.post') }}" method="POST" class="space-y-4"
      onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Memproses...';">
    @csrf
    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">👤</span>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="Email" class="input pl-12">
    </div>

    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">🔒</span>
        <input type="password" name="password" id="password" required placeholder="Password" class="input pl-12 pr-12">
        <button type="button" onclick="togglePassword('password')" class="absolute right-4 top-1/2 -translate-y-1/2 text-brand">👁</button>
    </div>

    <div class="text-right">
        <a href="{{ route('password.request') }}" class="text-sm text-brand hover:underline">Forgot Password?</a>
    </div>

    <div class="pt-2 text-center">
        <button type="submit" class="btn-primary w-48">Login</button>
    </div>
</form>

<p class="mt-8 text-center text-sm text-gray-600">
    Create An Account <a href="{{ route('register') }}" class="font-semibold text-brand underline">Sign Up</a>
</p>

@include('pages.user.partials.toggle-password')
@endsection
