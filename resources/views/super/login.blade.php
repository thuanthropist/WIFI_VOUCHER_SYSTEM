@extends('super.shell')
@section('title', 'Control center sign in')

@section('body')
    <form method="POST" action="{{ route('super.login.store') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block skeuo-engraved mb-1.5">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full skeuo-well px-3 py-2">
        </div>
        <div>
            <label for="password" class="block skeuo-engraved mb-1.5">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                class="w-full skeuo-well px-3 py-2">
        </div>
        @error('email') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
        <button class="skeuo-btn skeuo-btn-brass w-full !py-2.5">Sign in</button>
    </form>
@endsection
