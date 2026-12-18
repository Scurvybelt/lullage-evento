import { test, expect } from '@playwright/test';
import { EVENT_URL, SHOTS, fixture, mailCount, register, uniqueEmail, waitForMail } from './helpers.js';

test.describe('Registro público', () => {
    test('la raíz es una página de bienvenida con la marca y el botón de registro', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByRole('heading', { level: 1 })).toContainText('Lullage');
        await expect(page.getByText('te avisamos por correo')).toBeVisible();
        await expect(page.getByRole('link', { name: 'Registrar mi ticket' })).toBeVisible();
        await page.screenshot({ path: `${SHOTS}/escritorio-bienvenida.png`, fullPage: true });
    });

    test('el formulario valida en el cliente: archivo que no es imagen', async ({ page }) => {
        await page.goto(EVENT_URL);
        await page.getByLabel('Foto del ticket').setInputFiles({ name: 'doc.pdf', mimeType: 'application/pdf', buffer: Buffer.from('%PDF-1.4') });
        await expect(page.getByRole('alert').filter({ hasText: 'JPG, PNG o WEBP' })).toBeVisible();
    });

    test('muestra vista previa del ticket al elegir la foto', async ({ page }) => {
        await page.goto(EVENT_URL);
        await page.getByLabel('Foto del ticket').setInputFiles(fixture('ticket-1.jpg'));
        await expect(page.getByAltText('Vista previa del ticket')).toBeVisible();
    });

    test('no deja enviar sin aceptar el aviso de privacidad (validación del navegador)', async ({ page }) => {
        await register(page, { submit: false });
        await page.getByRole('checkbox').uncheck();
        await page.getByRole('button', { name: /Enviar mi registro/ }).click();
        await expect(page).toHaveURL(new RegExp(EVENT_URL));
        expect(await page.getByRole('checkbox').evaluate((el) => el.validity.valueMissing)).toBe(true);
    });

    test('el servidor rechaza un total inválido y conserva lo escrito', async ({ page }) => {
        const email = await register(page, { total: 'mucho dinero' });
        await expect(page.getByText('Escribe el total como número')).toBeVisible();
        await expect(page.getByLabel('Correo electrónico')).toHaveValue(email);
        await expect(page.getByText('Revisa los campos marcados')).toBeVisible();
    });

    test('registro exitoso: pantalla de recibido, correo en Mailpit y página de estado', async ({ page, request }) => {
        const email = await register(page, { name: 'Valeria Prueba', ticket: 'ticket-2.jpg' });

        await expect(page.getByRole('heading', { name: 'Recibimos tu ticket' })).toBeVisible();
        const mail = await waitForMail(request, email, 'Recibimos tu ticket');
        expect(mail.html).toContain('en revisión');
        expect(mail.html).toContain('Hola Valeria');
        expect(mail.html).toContain('/estado/');

        await page.getByRole('link', { name: 'Ver el estado de mi registro' }).click();
        await expect(page.getByText('En revisión').first()).toBeVisible();
    });

    test('el mismo correo no puede tener dos registros activos', async ({ page, request }) => {
        const email = await register(page, { ticket: 'ticket-3.jpg' });
        await expect(page.getByRole('heading', { name: 'Recibimos tu ticket' })).toBeVisible();
        await register(page, { email, ticket: 'ticket-4.jpg' });
        await expect(page.getByText('Ya existe un registro activo')).toBeVisible();
        expect(await mailCount(request, email)).toBe(1);
    });

    test('un evento inexistente da 404 y una liga de estado falsa también', async ({ page }) => {
        expect((await page.goto('/e/token-que-no-existe'))?.status()).toBe(404);
        expect((await page.goto('/estado/liga-falsa'))?.status()).toBe(404);
    });
});

test.describe('Móvil', () => {
    test.use({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });

    test('las pantallas públicas caben en el ancho del móvil y se capturan', async ({ page }) => {
        const noOverflow = async () => expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBe(true);

        await page.goto('/');
        await noOverflow();
        await page.screenshot({ path: `${SHOTS}/movil-bienvenida.png`, fullPage: true });

        const email = await register(page, { submit: false, ticket: 'ticket-5.jpg' });
        await expect(page.getByAltText('Vista previa del ticket')).toBeVisible();
        await noOverflow();
        await page.screenshot({ path: `${SHOTS}/movil-formulario.png`, fullPage: true });

        await page.waitForTimeout(1200);
        await page.getByRole('button', { name: /Enviar mi registro/ }).click();
        await expect(page.getByRole('heading', { name: 'Recibimos tu ticket' })).toBeVisible();
        await noOverflow();
        await page.screenshot({ path: `${SHOTS}/movil-recibido.png`, fullPage: true });

        await page.getByRole('link', { name: 'Ver el estado de mi registro' }).click();
        await noOverflow();
        await page.screenshot({ path: `${SHOTS}/movil-estado.png`, fullPage: true });
        void email;
    });
});
