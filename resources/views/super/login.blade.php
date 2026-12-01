<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Control center sign in</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-amber-950 via-stone-950 to-stone-950 font-sans text-stone-300 p-4">
    <form method="POST" action="{{ route('super.login.store') }}" class="w-full max-w-sm bg-stone-900/80 ring-1 ring-amber-900/50 rounded-2xl p-8 space-y-4">
        @csrf
        <div class="text-center mb-2">
            <span class="inline-flex w-12 h-12 rounded-xl bg-amber-500 items-center justify-center text-stone-950 mb-3"><x-icon name="building" class="w-6 h-6" /></span>
            <h1 class="text-lg font-bold text-white">Control center</h1>
            <p class="text-xs text-amber-400 uppercase tracking-wider">Platform admins only</p>
        </div>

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
</body>
</html>
