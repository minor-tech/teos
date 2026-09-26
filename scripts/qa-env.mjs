// scripts/qa-env.mjs
// Reads the QA logins (TEOS_QA_TEACHER_PHONE / _PASSWORD, TEOS_QA_ADMIN_PHONE / _PASSWORD) from .env,
// so the QA scripts can sign in. The values are never printed or saved.
import { readFileSync, existsSync } from 'node:fs';

export function qaLogin(who) {
    const env = existsSync('.env') ? readFileSync('.env', 'utf8') : '';
    const value = (key) => {
        const match = env.match(new RegExp('^' + key + '=(.*)$', 'm'));
        return (process.env[key] ?? (match ? match[1] : '')).trim().replace(/^["']|["']$/g, '');
    };
    const prefix = who === 'admin' ? 'TEOS_QA_ADMIN' : 'TEOS_QA_TEACHER';

    return { phone: value(prefix + '_PHONE'), password: value(prefix + '_PASSWORD') };
}

export async function signIn(context, base, who) {
    const { phone, password } = qaLogin(who);

    if (!phone || !password) {
        return false;
    }

    const page = await context.newPage();
    await page.goto(base + '/login');
    await page.fill('input[name="login"]', phone);
    await page.fill('input[name="password"]', password);
    // The login form saves in the background, then goes to the next page: wait for that.
    await page.click('button[type="submit"]');
    const ok = await page
        .waitForURL((url) => !url.pathname.startsWith('/login'), { timeout: 20000 })
        .then(() => true)
        .catch(() => false);
    await page.waitForLoadState('networkidle');
    await page.close();

    return ok;
}
