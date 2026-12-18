import { test, expect, request as pwRequest } from '@playwright/test';
import { ADMIN, SHOTS, adminLogin, decide, mailCount, register, uniqueEmail, waitForMail } from './helpers.js';

test.describe.configure({ mode: 'serial' });

/** Abre el detalle buscando por correo exacto. */
async function open(page, email) {
    await page.goto(`/admin/registros?q=${encodeURIComponent(email)}`);
    await page.locator('tbody tr').first().getByRole('link').first().click();
    await expect(page.getByRole('heading', { name: 'Decisión' })).toBeVisible();
}

test.describe('Panel de administrador', () => {
    test('sin sesión no se entra al panel ni se ve la foto del ticket', async ({ page, baseURL }) => {
        await page.goto('/admin/registros');
        await expect(page).toHaveURL(/\/admin\/login/);

        const anon = await pwRequest.newContext({ baseURL });
        const res = await anon.get('/admin/registros/1/ticket', { maxRedirects: 0 });
        expect(res.status()).toBe(302);
        expect(res.headers()['content-type'] ?? '').not.toContain('image');
        // Rutas públicas imaginables al disco privado
        for (const p of ['/storage/tickets/x.jpg', '/storage/app/private/tickets', '/tickets/x.jpg']) {
            expect((await anon.get(p)).status()).toBe(404);
        }
        await anon.dispose();
    });

    test('login: contraseña incorrecta falla y la correcta entra', async ({ page }) => {
        await page.goto('/admin/login');
        await page.getByLabel('Correo').fill(ADMIN.email);
        await page.getByLabel('Contraseña').fill('incorrecta');
        await page.getByRole('button', { name: 'Entrar' }).click();
        await expect(page.getByText('Correo o contraseña incorrectos')).toBeVisible();
        await adminLogin(page);
        await expect(page.getByRole('heading', { name: 'Registros' })).toBeVisible();
        await page.screenshot({ path: `${SHOTS}/escritorio-admin-lista.png`, fullPage: true });
    });

    test('la lista filtra por estado y busca por nombre', async ({ page }) => {
        await adminLogin(page);
        expect(await page.locator('tbody tr').count()).toBeGreaterThanOrEqual(12); // 12 de ejemplo + los que creen otras pruebas
        await page.getByLabel('Estado').selectOption('LISTA_DE_ESPERA');
        await page.getByRole('button', { name: 'Filtrar' }).click();
        await expect(page.locator('tbody tr')).toHaveCount(1);
        await expect(page.locator('tbody')).toContainText('Irene Ejemplo');

        await page.getByLabel('Estado').selectOption('');
        await page.getByLabel('Buscar').fill('carla');
        await page.getByRole('button', { name: 'Filtrar' }).click();
        await expect(page.locator('tbody tr')).toHaveCount(1);
    });

    test('el detalle muestra la foto, los filtros y enlaza al registro original del duplicado', async ({ page }) => {
        await adminLogin(page);
        await open(page, 'diana-ejemplo@example.com');

        const img = page.getByAltText(/Foto del ticket de Diana/);
        await expect(img).toBeVisible();
        expect(await img.evaluate((el) => el.naturalWidth)).toBeGreaterThan(100);

        const dup = page.locator('[data-check="duplicate"]');
        await expect(dup).toHaveAttribute('data-status', 'fail');
        await expect(dup).toContainText('Falla');
        await expect(page.locator('[data-check="min_amount"]')).toHaveAttribute('data-status', 'pass');
        await expect(page.locator('[data-check="coherence"]')).toHaveAttribute('data-status', 'skipped');
        await page.screenshot({ path: `${SHOTS}/escritorio-admin-detalle.png`, fullPage: true });

        // Zoom
        await page.getByRole('button', { name: 'Acercar' }).click();
        await expect(page.getByText('125%')).toBeVisible();

        await dup.getByRole('link', { name: /Ver registro original: Carla Ejemplo/ }).click();
        await expect(page.getByRole('heading', { name: 'Carla Ejemplo' })).toBeVisible();
    });

    test('APROBAR: descuenta cupo y envía el correo con instrucciones y show', async ({ page, request, browser }) => {
        await adminLogin(page);
        const publicPage = await (await browser.newContext()).newPage();
        const email = await register(publicPage, { name: 'Aprobada Prueba' });
        const mail1 = await waitForMail(request, email, 'Recibimos tu ticket');
        expect(mail1.subject).toContain('Evento Lullage (EJEMPLO)');

        await open(page, email);
        await expect(page.getByTestId('status')).toHaveText('En revisión');
        await expect(page.getByRole('button', { name: 'Pedir corrección' })).toBeDisabled(); // requiere motivo
        await decide(page, 'Aprobar');
        await expect(page.getByText('Aprobado. Se envió el correo')).toBeVisible();
        await expect(page.getByTestId('status')).toHaveText('Aprobado');

        const mail = await waitForMail(request, email, 'Tu lugar está confirmado');
        for (const text of ['Hola Aprobada', 'sede de ejemplo', 'Cómo será el show', 'Programa', 'Horario de llegada', 'Clase 1', '[por definir]', 'Qué llevar', 'Cómo entrar']) {
            expect(mail.html, text).toContain(text);
        }
        await page.screenshot({ path: `${SHOTS}/escritorio-admin-aprobado.png`, fullPage: true });
    });

    test('PEDIR CORRECCIÓN: motivo obligatorio, liga única de reenvío y vuelve a revisión', async ({ page, request, browser }) => {
        await adminLogin(page);
        const publicPage = await (await browser.newContext()).newPage();
        const email = await register(publicPage, { name: 'Corrige Prueba', ticket: 'ticket-borroso.jpg' });
        await waitForMail(request, email, 'Recibimos tu ticket');

        await open(page, email);
        await expect(page.locator('[data-check="legibility"]')).toHaveAttribute('data-status', 'fail');
        await decide(page, 'Pedir corrección', 'La foto salió borrosa, vuelve a tomarla con buena luz');
        await expect(page.getByTestId('status')).toHaveText('Falta información');

        const mail = await waitForMail(request, email, 'corrijas tu registro');
        expect(mail.html).toContain('La foto salió borrosa');
        const link = mail.html.match(/href="([^"]*\/reenviar\/[^"]+)"/)?.[1];
        expect(link).toBeTruthy();

        // La persona abre la liga y reenvía una foto nueva
        await publicPage.goto(link.replace('http://localhost', 'http://127.0.0.1:8001'));
        await expect(publicPage.getByText('La foto salió borrosa')).toBeVisible();
        await publicPage.getByLabel('Folio del ticket').fill('E2E-FIX');
        await publicPage.getByLabel('Nueva foto del ticket (opcional)').setInputFiles('e2e/fixtures/ticket-corregido.jpg');
        await publicPage.waitForTimeout(1200);
        await publicPage.getByRole('button', { name: 'Reenviar mi registro' }).click();
        await expect(publicPage.getByRole('heading', { name: 'Recibimos tu ticket' })).toBeVisible();
        await waitForMail(request, email, 'Recibimos tu corrección');

        await open(page, email);
        await expect(page.getByTestId('status')).toHaveText('En revisión');
        await expect(page.getByText('Reenvíos usados')).toBeVisible();
        await expect(page.locator('[data-check="legibility"]')).toHaveAttribute('data-status', 'pass');

        // La liga ya no sirve
        expect((await publicPage.goto(link.replace('http://localhost', 'http://127.0.0.1:8001')))?.status()).toBe(404);
    });

    test('RECHAZAR: motivo obligatorio y correo con el motivo', async ({ page, request, browser }) => {
        await adminLogin(page);
        const publicPage = await (await browser.newContext()).newPage();
        const email = await register(publicPage, { name: 'Rechazada Prueba', total: '300.00' });
        await waitForMail(request, email, 'Recibimos tu ticket');

        await open(page, email);
        await expect(page.locator('[data-check="min_amount"]')).toHaveAttribute('data-status', 'fail');
        await expect(page.getByRole('button', { name: 'Rechazar' })).toBeDisabled();
        await decide(page, 'Rechazar', 'El total del ticket está por debajo del mínimo');
        await expect(page.getByTestId('status')).toHaveText('Rechazado');

        const mail = await waitForMail(request, email, 'Sobre tu registro');
        expect(mail.html).toContain('El total del ticket está por debajo del mínimo');
    });

    test('LISTA DE ESPERA y promoción automática al liberarse un lugar', async ({ page, request, browser }) => {
        await adminLogin(page);
        const publicPage = await (await browser.newContext()).newPage();
        const email = await register(publicPage, { name: 'Espera Prueba', klass: 'Clase 2', ticket: 'ticket-6.jpg' });
        await waitForMail(request, email, 'Recibimos tu ticket');

        await open(page, email);
        await expect(page.getByText('La clase está llena (2/2)')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Aprobar', exact: true })).toHaveCount(0);
        await decide(page, 'Lista de espera');
        await expect(page.getByTestId('status')).toHaveText('Lista de espera');
        const waitMail = await waitForMail(request, email, 'lista de espera');
        expect(waitMail.html).toContain('lista de espera');

        // Se cancela a una persona aprobada de la clase 2 (Gabriela): pasa Irene (la primera), no la nueva
        await open(page, 'gabriela-ejemplo@example.com');
        await decide(page, 'Cancelar lugar', 'No podrá asistir');
        await expect(page.getByTestId('status')).toHaveText('Cancelado');

        const promoted = await waitForMail(request, 'irene-ejemplo@example.com', 'ya estás dentro');
        expect(promoted.html).toContain('Cómo será el show');
        await open(page, 'irene-ejemplo@example.com');
        await expect(page.getByTestId('status')).toHaveText('Aprobado');
        await expect(page.getByText('Promoción automática desde la lista de espera')).toBeVisible();

        await open(page, email);
        await expect(page.getByTestId('status')).toHaveText('Lista de espera');
        expect(await mailCount(request, email)).toBe(2); // recibido + lista de espera; sin correo de lugar liberado
    });

    test('exporta a CSV solo los aprobados', async ({ page }) => {
        await adminLogin(page);
        const res = await page.request.get('/admin/registros/exportar');
        expect(res.status()).toBe(200);
        expect(res.headers()['content-type']).toContain('text/csv');
        const csv = await res.text();
        expect(csv).toContain('Carla Ejemplo');
        expect(csv).toContain('Aprobada Prueba');
        expect(csv).not.toContain('Julia Ejemplo'); // rechazada
        expect(csv).not.toContain('Gabriela Ejemplo'); // cancelada
    });
});
