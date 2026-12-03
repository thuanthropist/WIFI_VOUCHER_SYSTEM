@extends('super.shell')
@section('title', 'Recovery codes')
@section('heading', 'Save your recovery codes')

@section('body')
    <p class="text-sm text-stone-400">Two-step sign in is on. If you lose your phone, each of these codes lets you in once. They are shown <strong class="text-white">only now</strong>: write them down or keep them in a password manager.</p>
    <ul class="skeuo-lcd grid grid-cols-2 gap-2 text-sm !p-4">
        @foreach ($codes as $code)
            <li>{{ $code }}</li>
        @endforeach
    </ul>
    <a href="{{ route('super.dashboard') }}" class="skeuo-btn skeuo-btn-brass w-full !py-2.5">I saved them, continue</a>
@endsection
