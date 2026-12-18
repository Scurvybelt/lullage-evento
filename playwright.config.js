// @ts-check
import { defineConfig, devices } from '@playwright/test';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const phpIni = path.join(root, 'dev');
const db = path.join(root, 'database', 'e2e.sqlite');
const storage = path.join(root, 'storage', 'e2e-private');
const mailpit = path.join(root, 'dev', 'mailpit', process.platform === 'win32' ? 'mailpit.exe' : 'mailpit');

export const BASE_URL = 'http://127.0.0.1:8001';
export const MAILPIT_URL = 'http://127.0.0.1:18025';

export default defineConfig({
    testDir: './e2e',
    testMatch: '**/*.spec.js',
    timeout: 60_000,
    expect: { timeout: 10_000 },
    fullyParallel: false,
    workers: 1,
    reporter: [['list']],
    globalSetup: './e2e/global-setup.js',
    use: {
        baseURL: BASE_URL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        locale: 'es-MX',
    },
    projects: [
        { name: 'escritorio', use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } } },
    ],
    webServer: [
        {
            command: `"${mailpit}" --smtp 127.0.0.1:11025 --listen 127.0.0.1:18025`,
            url: `${MAILPIT_URL}/api/v1/info`,
            reuseExistingServer: false,
            timeout: 30_000,
        },
        {
            command: 'php -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
            cwd: path.join(root, 'public'),
            url: `${BASE_URL}/up`,
            reuseExistingServer: false,
            timeout: 30_000,
            env: { PHPRC: phpIni, APP_ENV: 'e2e', DB_DATABASE: db, FILESYSTEM_LOCAL_ROOT: storage },
        },
    ],
});
