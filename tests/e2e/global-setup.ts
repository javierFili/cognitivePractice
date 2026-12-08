import { execFileSync } from 'node:child_process';
import { existsSync } from 'node:fs';
import { E2E_ENV } from '../../playwright.config';
import { E2E_USER } from './support';

/** Fresh E2E database with the real content bank and one verified learner (no fake learning data). */
export default function globalSetup(): void {
    if (existsSync('public/hot')) {
        throw new Error(
            'Stop the Vite dev server (public/hot exists) and run `npm run build` before E2E tests.',
        );
    }
    const env = { ...process.env, ...E2E_ENV };
    const artisan = (...args: string[]) =>
        execFileSync('php', ['artisan', ...args], { env, stdio: 'inherit' });

    artisan('migrate:fresh', '--seed', '--force');
    artisan(
        'tinker',
        '--execute',
        [
            `$u = app(App\\Domain\\Identity\\UserProvisioner::class)->create(['name' => '${E2E_USER.name}', 'email' => '${E2E_USER.email}', 'password' => '${E2E_USER.password}'], App\\Models\\User::ROLE_LEARNER);`,
            `$u->forceFill(['email_verified_at' => now()])->save();`,
        ].join(' '),
    );
}
