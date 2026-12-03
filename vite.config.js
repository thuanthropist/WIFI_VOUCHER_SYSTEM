import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/portal.css'], // no JS bundle: Livewire ships its own (with Alpine)
            refresh: true,
        }),
    ],
});
