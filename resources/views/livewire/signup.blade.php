<form wire:submit="register" class="space-y-4">
    <div>
        <h2 class="text-lg font-semibold text-gray-900">Anzisha biashara yako ya WiFi</h2>
        <p class="text-sm text-gray-500">Start selling WiFi vouchers. @php $plan = \App\Models\SubscriptionPlan::default(); @endphp Free for {{ $plan?->trial_days ?? config('services.subscription.trial_days') }} days, then {{ number_format($plan?->price_per_site ?? config('services.subscription.price_per_site')) }} TZS per router per month. Customer payments go straight to your own mobile money account.</p>
    </div>

    @foreach ([
        'business' => ['Business name', 'text'],
        'name' => ['Your name', 'text'],
        'email' => ['Email', 'email'],
        'phone' => ['Phone (07XXXXXXXX)', 'tel'],
        'password' => ['Password', 'password'],
        'password_confirmation' => ['Confirm password', 'password'],
    ] as $field => [$label, $type])
        <div>
            <x-input-label :for="$field" :value="$label" />
            <x-text-input :id="$field" :type="$type" wire:model="{{ $field }}" class="block mt-1 w-full" required />
            <x-input-error :messages="$errors->get($field)" class="mt-2" />
        </div>
    @endforeach

    <div class="flex items-center justify-between">
        <a href="{{ route('login') }}" class="underline text-sm text-gray-600 hover:text-gray-900">Already have an account?</a>
        <x-primary-button wire:loading.attr="disabled">Create account</x-primary-button>
    </div>
</form>
