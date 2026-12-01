@extends('super.shell')
@section('title', 'Control center sign in')

@section('body')
    <form method="POST" action="{{ route('super.login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full bg-stone-800 border border-stone-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:ring-1 focus:ring-amber-500">
        </div>
        <div>
            <label for="password" class="block text-sm mb-1">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                class="w-full bg-stone-800 border border-stone-700 rounded-lg px-3 py-2 text-white focus:outline-none focus:ring-1 focus:ring-amber-500">
        </div>
        @error('email') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
        <button class="w-full bg-amber-500 hover:bg-amber-400 text-stone-950 font-semibold rounded-lg py-2.5">Sign in</button>
    </form>
@endsection
