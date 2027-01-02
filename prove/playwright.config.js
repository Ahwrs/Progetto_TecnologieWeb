const { defineConfig } = require('@playwright/test');

const inCi = Boolean(process.env.CI);

module.exports = defineConfig({
    testDir: __dirname,
    globalTeardown: './pulizia.js',
    fullyParallel: true,
    workers: 4,
    forbidOnly: inCi, // un test.only dimenticato salterebbe tutte le altre prove
    reporter: inCi ? [['list'], ['github'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL: process.env.INDIRIZZO_SITO || 'http://localhost:8080/',
        channel: process.env.CHROMIUM_INCLUSO ? undefined : 'chrome', // il Chrome già installato
        viewport: { width: 1280, height: 900 },
        locale: 'it-IT',
        timezoneId: 'Europe/Rome',
        contextOptions: { reducedMotion: 'reduce' },
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
});
