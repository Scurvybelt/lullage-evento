import { execFileSync } from 'node:child_process';
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

/** Base y almacenamiento limpios, con datos de ejemplo, antes de cada corrida. No toca la base de desarrollo. */
export default async function globalSetup() {
    const db = path.join(root, 'database', 'e2e.sqlite');
    const storage = path.join(root, 'storage', 'e2e-private');
    fs.writeFileSync(db, '');
    fs.rmSync(storage, { recursive: true, force: true });
    fs.mkdirSync(storage, { recursive: true });

    const env = { ...process.env, PHPRC: path.join(root, 'dev'), APP_ENV: 'e2e', DB_DATABASE: db, FILESYSTEM_LOCAL_ROOT: storage };
    execFileSync('php', ['artisan', 'migrate:fresh', '--seed', '--force', '--no-interaction'], { cwd: root, env, stdio: 'pipe' });
    execFileSync('php', ['e2e/make-fixtures.php'], { cwd: root, env, stdio: 'pipe' });
}
