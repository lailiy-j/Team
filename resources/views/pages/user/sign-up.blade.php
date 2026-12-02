@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')
<h1 class="mb-8 text-center font-heading text-3xl font-bold text-black">Create an account</h1>

@include('pages.user.partials.alert')

<form action="{{ route('register.post') }}" method="POST" class="space-y-4"
      onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Memproses...';">
    @csrf
    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">👤</span>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="Email" class="input pl-12">
    </div>

    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">🔒</span>
        <input type="password" name="password" id="password" required minlength="8" placeholder="Password (min. 8, huruf + angka)" class="input pl-12 pr-12">
        <button type="button" onclick="togglePassword('password')" class="absolute right-4 top-1/2 -translate-y-1/2 text-brand">👁</button>
    </div>

    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">🔒</span>
        <input type="password" name="password_confirmation" id="password_confirmation" required placeholder="Confirm Password" class="input pl-12 pr-12">
        <button type="button" onclick="togglePassword('password_confirmation')" class="absolute right-4 top-1/2 -translate-y-1/2 text-brand">👁</button>
    </div>

    <p class="text-center text-xs text-gray-500">
        By clicking the <span class="text-brand">Register</span> button, you agree to the public offer
    </p>

    <div class="text-center">
        <button type="submit" class="btn-primary w-48">Register</button>
    </div>
</form>


<p class="mt-8 text-center text-sm text-gray-600">
    I Already Have an Account <a href="{{ route('login') }}" class="font-semibold text-brand underline">Login</a>
</p>

@include('pages.user.partials.toggle-password')
@endsection
