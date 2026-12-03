<x-guest-layout>
    <h1 class="text-lg font-bold text-stone-800">{{ __('Sign in to your business') }}</h1>
    <p class="mt-1 text-sm text-stone-600">{{ __('Every business signs in at its own address. Enter yours and we will take you there.') }}</p>

    <form method="POST" action="{{ route('login.find') }}" class="mt-5">
        @csrf

        <x-input-label for="business" :value="__('Business address')" />
        <div class="mt-1 flex items-stretch">
            <x-text-input id="business" name="business" class="block w-full !rounded-r-none" :value="old('business')"
                          required autofocus autocapitalize="none" autocomplete="organization" placeholder="{{ __('your-business') }}" />
            <span class="skeuo-field !rounded-l-none border-l-0 px-3 flex items-center text-sm text-stone-500 whitespace-nowrap">.{{ config('app.tenant_domain') }}</span>
        </div>
        <x-input-error :messages="$errors->get('business')" class="mt-2" />

        <x-primary-button class="mt-5 w-full justify-center">{{ __('Continue') }}</x-primary-button>
    </form>

    <p class="mt-5 text-sm text-stone-600">
        {{ __('Your address was shown when you signed up, for example') }} <span class="font-mono">lynx.{{ config('app.tenant_domain') }}</span>.
    </p>
    <p class="mt-2 text-sm text-gray-600">
        New WiFi business? <a href="{{ route('signup') }}" class="underline hover:text-gray-900">Create an account</a>
    </p>
</x-guest-layout>
