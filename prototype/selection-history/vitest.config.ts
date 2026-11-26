import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: { include: ['prototype/selection-history/*.test.ts'], testTimeout: 60000 },
});
