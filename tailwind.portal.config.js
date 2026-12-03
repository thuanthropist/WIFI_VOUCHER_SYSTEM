import base from './tailwind.config.js';

/** The captive portal only: phones load it over slow hotspot links before paying, so it ships just its own classes. */
export default {
    ...base,
    content: [
        './resources/views/portal/**/*.blade.php',
        './resources/views/livewire/portal/**/*.blade.php',
        './resources/views/components/icon.blade.php',
        './app/Livewire/Portal/**/*.php',
    ],
};
