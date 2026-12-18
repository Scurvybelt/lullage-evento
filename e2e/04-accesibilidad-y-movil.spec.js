import AxeBuilder from '@axe-core/playwright';
import { test, expect } from '@playwright/test';
import { EVENT_URL, SHOTS, adminLogin, register, waitForMail } from './helpers.js';

const noOverflow = async (page) => expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBe(true);

async function axe(page, label) {
    const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa']).analyze();
    const summary = results.violations.map((v) => `${v.id}: ${v.help} (${v.nodes.length}) ${v.nodes[0]?.target}`);
    expect(summary, `Accesibilidad en ${label}`).toEqual([]);
}

test.describe('Accesibilidad básica (axe, WCAG A/AA)', () => {
    test('pantallas públicas', async ({ page, request }) => {
        for (const [url, label] of [['/', 'bienvenida'], [EVENT_URL, 'formulario'], ['/privacidad', 'privacidad']]) {
            await page.goto(url);
            await axe(page, label);
        }
        const email = await register(page, { name: 'Accesible Prueba', ticket: 'ticket-1.jpg' });
        await expect(page.getByRole('heading', { name: 'Recibimos tu ticket' })).toBeVisible();
        await axe(page, 'recibido');
        await page.getByRole('link', { name: 'Ver el estado de mi registro' }).click();
        await axe(page, 'estado');
        void email, request, waitForMail;
    });

    test('formulario con errores', async ({ page }) => {
        await register(page, { total: 'abc' });
        await expect(page.getByText('Revisa los campos marcados')).toBeVisible();
        await axe(page, 'formulario con errores');
    });

    test('panel de administrador', async ({ page }) => {
        await page.goto('/admin/login');
        await axe(page, 'login');
        await adminLogin(page);
        await axe(page, 'lista de registros');
        await page.locator('tbody tr').first().getByRole('link').first().click();
        await axe(page, 'detalle de registro');
        await page.goto('/admin/eventos');
        await axe(page, 'eventos');
        await page.getByRole('link', { name: 'Editar' }).first().click();
        await axe(page, 'formulario de evento');
    });

    test('se puede avanzar por el formulario solo con teclado y hay enlace para saltar al contenido', async ({ page }) => {
        await page.goto(EVENT_URL);
        await page.keyboard.press('Tab');
        await expect(page.getByRole('link', { name: 'Saltar al contenido' })).toBeFocused();
        await page.getByLabel('Nombre completo').focus();
        await page.keyboard.type('Teclado');
        await page.keyboard.press('Tab');
        await expect(page.getByLabel('Correo electrónico')).toBeFocused();
    });
});

test.describe('Móvil: administración y errores', () => {
    test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

    test('el panel es usable en móvil (sin desbordes) y se capturan pantallas', async ({ page }) => {
        await adminLogin(page);
        await noOverflow(page);
        await page.screenshot({ path: `${SHOTS}/movil-admin-lista.png`, fullPage: true });
        await page.locator('tbody tr').first().getByRole('link').first().click();
        const photo = page.getByAltText(/Foto del ticket de/);
        await expect(photo).toBeVisible();
        await expect.poll(() => photo.evaluate((el) => el.complete && el.naturalWidth)).toBeGreaterThan(100);
        await noOverflow(page);
        await page.screenshot({ path: `${SHOTS}/movil-admin-detalle.png`, fullPage: true });
        await page.goto('/admin/eventos');
        await noOverflow(page);
    });

    test('un error del servidor en el formulario se ve claro en móvil', async ({ page }) => {
        await register(page, { total: 'abc' });
        await expect(page.getByText('Revisa los campos marcados')).toBeVisible();
        await noOverflow(page);
        await page.screenshot({ path: `${SHOTS}/movil-formulario-error.png`, fullPage: true });
    });
});
