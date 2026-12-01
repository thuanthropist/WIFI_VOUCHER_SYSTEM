<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} — {{ $unpaid ? 'Subscription ended' : 'Account suspended' }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen flex items-center justify-center bg-slate-950 font-sans text-slate-300 p-4">
    <div class="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center space-y-4">
        <span class="inline-flex w-12 h-12 rounded-full bg-rose-500/15 text-rose-400 items-center justify-center"><x-icon name="x-mark" class="w-6 h-6" /></span>
        <h1 class="text-lg font-bold text-white">{{ $tenant->name }}</h1>

        @if ($unpaid)
            <p>Your subscription ended on <strong class="text-white">{{ $tenant->paid_until?->format('d M Y') ?? '—' }}</strong>, so your WiFi portal has stopped selling. Vouchers already sold keep working and your data is safe.</p>
            @if ($isAdmin)
                <a href="{{ route('admin.billing') }}" class="block w-full bg-sky-500 hover:bg-sky-600 text-white font-semibold rounded-lg py-2.5">Pay now to reopen</a>
            @else
                <p class="text-sm text-slate-500">Ask your business admin to pay the subscription.</p>
            @endif
        @else
            <p>This business has been suspended by the platform. Your data is kept. Please contact the platform team to reactivate it.</p>
        @endif

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm text-slate-500 hover:text-white">Log out</button>
        </form>
    </div>
</body>
</html>
