@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
<div class="py-10">
    <h1 class="mb-10 text-center font-heading text-3xl font-bold text-black">Forgot password?</h1>

    @include('pages.user.partials.alert')

    <form action="{{ route('password.email') }}" method="POST" class="space-y-5"
          onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Mengirim...';">
        @csrf
        <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-brand">✉️</span>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email address" class="input pl-12" required>
        </div>

        <p class="text-center text-sm text-gray-600">
            <span class="text-brand">*</span> We will send you a message to set or reset your new password
        </p>

        <div class="text-center">
            <button type="submit" class="btn-primary w-52">Submit</button>
        </div>
    </form>
</div>
@endsection
