import {defineConfig} from 'vitest/config';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [react()],
    test: {
        environment: 'jsdom',
        globals: false,
        setupFiles: ['resources/js/test/setup.js'],
        include: ['resources/js/**/*.{test,spec}.{js,jsx}'],
        css: false,
    },
});
