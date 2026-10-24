import {defineConfig, devices} from '@playwright/test';

/**
 * E2E scaffold for Phase 4/5. Browsers must be installed separately:
 *   npx playwright install chromium firefox webkit
 * Do not run against production data.
 */
export default defineConfig({
    testDir: 'e2e',
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: 0,
    workers: 1,
    reporter: [['list']],
    use: {
        baseURL: process.env.SELO_E2E_BASE_URL || 'http://127.0.0.1:8080',
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },
    projects: [
        {name: 'chromium', use: {...devices['Desktop Chrome']}},
        {name: 'firefox', use: {...devices['Desktop Firefox']}},
        {name: 'webkit', use: {...devices['Desktop Safari']}},
        {name: 'mobile-chrome', use: {...devices['Pixel 5']}},
    ],
});
