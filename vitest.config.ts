import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

// Unit tests for frontend logic (formatters, hooks). Runs without Laravel or the Vite plugins.
export default defineConfig({
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    test: {
        include: ['resources/js/**/*.test.{ts,tsx}'],
        environment: 'node',
    },
});
