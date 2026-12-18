import { expect } from '@playwright/test';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
export const fixture = (name) => path.join(here, 'fixtures', name);
export const MAILPIT = 'http://127.0.0.1:18025';
export const EVENT_URL = '/e/demo-evento-lullage-ejemplo';
export const ADMIN = { email: 'admin@lullage.example', password: 'e2e-password-123' };
export const SHOTS = path.join(here, '..', 'docs', 'capturas');

let counter = 0;
export const uniqueEmail = (prefix = 'e2e') => `${prefix}.${Date.now().toString(36)}${counter++}@example.com`;

/** Espera un correo en Mailpit para un destinatario cuyo asunto contenga el texto. Devuelve {subject, html, text}. */
export async function waitForMail(request, to, subjectPart) {
    let found;
    await expect
        .poll(
            async () => {
                const res = await request.get(`${MAILPIT}/api/v1/search`, { params: { query: `to:${to}` } });
                const list = (await res.json()).messages ?? [];
                found = list.find((m) => m.Subject.includes(subjectPart));
                return Boolean(found);
            },
            { message: `Correo "${subjectPart}" para ${to}`, timeout: 15_000 },
        )
        .toBe(true);
    const detail = await (await request.get(`${MAILPIT}/api/v1/message/${found.ID}`)).json();

    return { subject: detail.Subject, html: detail.HTML, text: detail.Text, to: detail.To };
}

export async function mailCount(request, to) {
    const res = await request.get(`${MAILPIT}/api/v1/search`, { params: { query: `to:${to}` } });

    return ((await res.json()).messages ?? []).length;
}

/** Llena y envía el formulario público. */
export async function register(page, { email = uniqueEmail(), name = 'Persona E2E', klass = 'Clase 1', ticket = 'ticket-1.jpg', folio, total = '1,800.00', submit = true } = {}) {
    await page.goto(EVENT_URL);
    await page.getByLabel('Nombre completo').fill(name);
    await page.getByLabel('Correo electrónico').fill(email);
    await page.getByLabel('Teléfono (10 dígitos)').fill('55 1234 5678');
    await page.getByRole('radio', { name: new RegExp(klass) }).check();
    await page.getByLabel('Folio del ticket').fill(folio ?? `F-${Date.now().toString(36)}${counter++}`);
    await page.getByLabel('Total del ticket (MXN)').fill(total);
    await page.getByLabel('Tienda o sucursal').fill('Tienda Centro');
    await page.getByLabel('Fecha de compra').fill(new Date(Date.now() - 2 * 864e5).toISOString().slice(0, 10));
    await page.getByLabel('Foto del ticket').setInputFiles(fixture(ticket));
    await page.getByRole('checkbox').check();
    if (submit) {
        await page.waitForTimeout(1300); // tiempo mínimo anti-spam
        await page.getByRole('button', { name: /Enviar mi registro/ }).click();
    }

    return email;
}

export async function adminLogin(page) {
    await page.goto('/admin/login');
    await page.getByLabel('Correo').fill(ADMIN.email);
    await page.getByLabel('Contraseña').fill(ADMIN.password);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/admin\/registros/);
}

/** Abre el detalle del registro buscando por correo. */
export async function openRegistration(page, email) {
    await page.goto(`/admin/registros?q=${encodeURIComponent(email)}`);
    await page.getByRole('link', { name: /Persona E2E|.+/ }).filter({ hasText: /./ }).first();
    await page.locator('tbody a', { hasText: /.+/ }).first().click();
    await expect(page.getByRole('heading', { name: 'Decisión' })).toBeVisible();
}

/** Espera a que Alpine haya inicializado la página (antes, los botones aún no están enlazados). */
export async function alpineReady(page) {
    await page.waitForFunction(() => window.Alpine && [...document.querySelectorAll('[x-data]')].every((el) => el._x_dataStack));
}

export async function decide(page, button, reason) {
    await alpineReady(page);
    if (reason) await page.getByLabel('Motivo / mensaje para la persona').fill(reason);
    await page.getByRole('button', { name: button, exact: true }).click();
}
