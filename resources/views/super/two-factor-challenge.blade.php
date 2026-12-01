@extends('super.shell')
@section('title', 'Two-step sign in')
@section('heading', 'Enter your code')

@section('body')
    <p class="text-sm text-stone-400">Open your authenticator app and type the 6-digit code. Lost your phone? Use one of your recovery codes.</p>
    <form method="POST" action="{{ route('super.2fa.verify') }}" class="space-y-3">
        @csrf
        <input name="code" autocomplete="one-time-code" placeholder="123456" required autofocus
            class="w-full text-center tracking-[0.3em] font-mono text-lg skeuo-well px-3 py-2">
        @error('code') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
        <button class="skeuo-btn skeuo-btn-brass w-full !py-2.5">Continue</button>
    </form>
    <form method="POST" action="{{ route('super.logout') }}">@csrf <button class="w-full text-xs text-stone-500 hover:text-white">Log out</button></form>
@endsection
