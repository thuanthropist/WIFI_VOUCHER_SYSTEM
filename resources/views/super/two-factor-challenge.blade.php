@extends('super.shell')
@section('title', 'Two-step sign in')
@section('heading', 'Enter your code')

@section('body')
    <p class="text-sm text-stone-400">Open your authenticator app and type the 6-digit code. Lost your phone? Use one of your recovery codes.</p>
    <form method="POST" action="{{ route('super.2fa.verify') }}" class="space-y-3">
        @csrf
        <input name="code" autocomplete="one-time-code" placeholder="123456" required autofocus
            class="w-full text-center tracking-[0.3em] font-mono text-lg bg-stone-800 border border-stone-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:ring-1 focus:ring-amber-500">
        @error('code') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
        <button class="w-full bg-amber-500 hover:bg-amber-400 text-stone-950 font-semibold rounded-lg py-2.5">Continue</button>
    </form>
    <form method="POST" action="{{ route('super.logout') }}">@csrf <button class="w-full text-xs text-stone-500 hover:text-white">Log out</button></form>
@endsection
