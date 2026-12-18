import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import { SHOTS, adminLogin, fixture, waitForMail, register } from './helpers.js';

test.describe.configure({ mode: 'serial' });

test.describe('Eventos, QR y correos finales', () => {
    let eventLink;

    test('crear un evento con dos clases, instrucciones y show', async ({ page }) => {
        await adminLogin(page);
        await page.getByRole('link', { name: 'Eventos' }).click();
        await page.getByRole('link', { name: 'Nuevo evento' }).click();

        await page.getByLabel('Nombre del evento').fill('Masterclass de prueba E2E');
        await page.getByLabel('Fecha y hora').fill('2027-03-20T17:00');
        await page.getByLabel('Lugar').fill('Sala Aurora, CDMX (prueba)');
        await page.getByLabel('Monto mínimo de compra (MXN)').fill('999');
        await page.getByLabel('Horario de llegada').fill('16:30 hrs');
        await page.getByLabel('Cómo será el show').fill('Maquillaje en vivo y sorteo (texto de prueba)');
        await page.getByLabel('Programa').fill('17:00 Bienvenida\n18:00 Show');

        await page.locator('input[name="classes[0][name]"]').fill('Clase única E2E');
        await page.locator('input[name="classes[0][capacity]"]').fill('1');
        await page.getByRole('button', { name: '+ Agregar clase' }).click();
        await page.locator('input[name="classes[1][name]"]').fill('Clase extra E2E');
        await page.locator('input[name="classes[1][capacity]"]').fill('5');
        await page.screenshot({ path: `${SHOTS}/escritorio-admin-evento-form.png`, fullPage: true });

        await page.getByRole('button', { name: 'Crear evento' }).click();
        await expect(page.getByText('Evento creado')).toBeVisible();
        await expect(page.getByLabel('Nombre del evento')).toHaveValue('Masterclass de prueba E2E');
        await expect(page.locator('input[name="classes[1][capacity]"]')).toHaveValue('5');
    });

    test('QR: se muestra, trae la liga correcta y se puede descargar', async ({ page }) => {
        await adminLogin(page);
        await page.goto('/admin/eventos');
        await page.locator('article', { hasText: 'Masterclass de prueba E2E' }).getByRole('link', { name: 'QR y liga' }).click();

        await expect(page.getByRole('img', { name: /Código QR/ })).toBeVisible();
        eventLink = (await page.getByTestId('event-url').textContent()).trim();
        expect(eventLink).toMatch(/\/e\/[A-Za-z0-9]{32}$/);
        await page.screenshot({ path: `${SHOTS}/escritorio-admin-qr.png`, fullPage: true });

        const [download] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: /Descargar QR/ }).click()]);
        expect(download.suggestedFilename()).toMatch(/^qr-.*\.svg$/);
        const svg = fs.readFileSync(await download.path(), 'utf8');
        expect(svg).toContain('<svg');
    });

    test('la liga del evento abre su formulario; con cupo 1 el segundo registro puede ir a lista de espera', async ({ page, request, browser }) => {
        const path = new URL(eventLink).pathname;
        const fill = async (pg, name, ticket) => {
            await pg.goto(path);
            await expect(pg.getByRole('heading', { name: 'Masterclass de prueba E2E' })).toBeVisible();
            const email = `evento.${name}.${Date.now().toString(36)}@example.com`;
            await pg.getByLabel('Nombre completo').fill(name);
            await pg.getByLabel('Correo electrónico').fill(email);
            await pg.getByLabel('Teléfono (10 dígitos)').fill('5511223344');
            await pg.getByRole('radio', { name: /Clase única E2E/ }).check();
            await pg.getByLabel('Folio del ticket').fill(`EV-${name}-${Date.now().toString(36)}`);
            await pg.getByLabel('Total del ticket (MXN)').fill('1000');
            await pg.getByLabel('Tienda o sucursal').fill('Tienda E2E');
            await pg.getByLabel('Fecha de compra').fill(new Date(Date.now() - 864e5).toISOString().slice(0, 10));
            await pg.getByLabel('Foto del ticket').setInputFiles(fixture(ticket));
            await pg.getByRole('checkbox').check();
            await pg.waitForTimeout(1200);
            await pg.getByRole('button', { name: /Enviar mi registro/ }).click();
            await expect(pg.getByRole('heading', { name: 'Recibimos tu ticket' })).toBeVisible();

            return email;
        };
        const ctx = await browser.newContext();
        const p1 = await ctx.newPage();
        const a = await fill(p1, 'Primera', 'ticket-7.jpg');
        await waitForMail(request, a, 'Recibimos tu ticket');
        const b = await fill(p1, 'Segunda', 'ticket-8.jpg');
        await waitForMail(request, b, 'Recibimos tu ticket');

        await adminLogin(page);
        const open = async (email) => {
            await page.goto(`/admin/registros?q=${encodeURIComponent(email)}`);
            await page.locator('tbody tr').first().getByRole('link').first().click();
        };
        await open(a);
        await page.getByRole('button', { name: 'Aprobar', exact: true }).click();
        const mail = await waitForMail(request, a, 'confirmado');
        expect(mail.html).toContain('Sala Aurora, CDMX (prueba)');
        expect(mail.html).toContain('16:30 hrs');
        expect(mail.html).toContain('Maquillaje en vivo y sorteo (texto de prueba)');
        expect(mail.html).toContain('17:00 Bienvenida');
        expect(mail.html).toContain('[por definir]'); // "qué llevar" no se configuró

        // La segunda persona: sin cupo no se puede aprobar, solo lista de espera
        await open(b);
        await expect(page.getByText('La clase está llena (1/1)')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Aprobar', exact: true })).toHaveCount(0);
        await page.getByRole('button', { name: 'Lista de espera' }).click();
        await expect(page.getByTestId('status')).toHaveText('Lista de espera');

        // Subir el cupo desde el evento promueve automáticamente a la segunda persona
        await page.goto('/admin/eventos');
        await page.locator('article', { hasText: 'Masterclass de prueba E2E' }).getByRole('link', { name: 'Editar' }).click();
        await page.locator('input[name="classes[0][capacity]"]').fill('2');
        await page.getByRole('button', { name: 'Guardar cambios' }).click();
        await expect(page.getByText('Evento guardado')).toBeVisible();
        const promoted = await waitForMail(request, b, 'ya estás dentro');
        expect(promoted.html).toContain('Sala Aurora');
        await open(b);
        await expect(page.getByTestId('status')).toHaveText('Aprobado');
    });

    test('importar folios válidos y cerrar el evento', async ({ page }) => {
        await adminLogin(page);
        await page.goto('/admin/eventos');
        await page.locator('article', { hasText: 'Masterclass de prueba E2E' }).getByRole('link', { name: 'Editar' }).click();
        await page.getByLabel('Archivo CSV de folios').setInputFiles({ name: 'folios.csv', mimeType: 'text/csv', buffer: Buffer.from('folio,total,tienda\nAAA-1,1500,Centro\nAAA-2,900,Sur\n') });
        await page.getByRole('button', { name: 'Importar' }).click();
        await expect(page.getByText('2 folio(s) importado(s).')).toBeVisible();

        await page.getByLabel('Registro abierto al público').uncheck();
        await page.getByRole('button', { name: 'Guardar cambios' }).click();
        const res = await page.request.get(new URL(eventLink).pathname);
        expect(res.status()).toBe(403);
        expect(await res.text()).toContain('no está disponible');
    });
});
