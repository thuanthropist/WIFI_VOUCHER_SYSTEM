@extends('super.shell')
@section('title', 'Set up two-step sign in')
@section('heading', 'Set up two-step sign in')

@section('body')
    <p class="text-sm text-stone-400">Required for the control center. Scan this with Google Authenticator, Microsoft Authenticator or Authy, then type the 6-digit code it shows.</p>
    <div class="bg-white rounded-xl p-3 mx-auto w-48 [&_svg]:w-full [&_svg]:h-auto">{!! $qr !!}</div>
    <p class="text-center text-xs text-stone-500">Can't scan? Enter this key:<br><code class="text-amber-300 text-sm tracking-wider">{{ $secret }}</code></p>

    <form method="POST" action="{{ route('super.2fa.confirm') }}" class="space-y-3">
        @csrf
        <input name="code" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" required autofocus
            class="w-full text-center tracking-[0.5em] font-mono text-lg bg-stone-800 border border-stone-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:ring-1 focus:ring-amber-500">
        @error('code') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
        <button class="w-full bg-amber-500 hover:bg-amber-400 text-stone-950 font-semibold rounded-lg py-2.5">Turn on</button>
    </form>
    <form method="POST" action="{{ route('super.logout') }}">@csrf <button class="w-full text-xs text-stone-500 hover:text-white">Log out</button></form>
@endsection
