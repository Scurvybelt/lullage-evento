# Sistema de gestión para tickets de evento — Lullage

Aplicación web (Laravel 12 + Blade + Tailwind CSS 4 + Alpine.js) para controlar el acceso a las clases de los eventos de Lullage: la persona se registra con su ticket de compra, el sistema lo verifica, un administrador decide y la persona recibe **siempre** un correo en cada cambio de estado.

- **Pública** (móvil primero): bienvenida en `/`, formulario por evento en `/e/<token>` (liga o QR), página de estado y reenvío de correcciones.
- **Administración** en `/admin`: registros, detalle con ticket y filtros automáticos, cuatro acciones (aprobar, pedir corrección, lista de espera, rechazar), eventos, clases y cupo, QR, importación de folios válidos y exportación CSV.
- Pensado para **hosting compartido con cPanel**: sin Node en el servidor, un solo cron, cola en base de datos. Ver [`DESPLIEGUE.md`](DESPLIEGUE.md).
- Decisiones y supuestos: [`DECISIONES.md`](DECISIONES.md).

Versión de PHP asumida en el hosting: **8.2** (Laravel 12 es la última versión estable compatible con PHP 8.2).

## Requisitos para desarrollar

- PHP 8.2+ con extensiones `gd`, `mbstring`, `openssl`, `fileinfo`, `exif`, `pdo_sqlite`, `zip`, `curl`.
- Composer 2, Node 20+ (solo en tu máquina, para compilar assets y correr Playwright).
- [Mailpit](https://github.com/axllent/mailpit/releases) para ver los correos en desarrollo (un solo `.exe`/binario).

> **Windows sin `php.ini`:** este repositorio trae `dev/php.ini` con las extensiones necesarias. Úsalo con
> `$env:PHPRC="$PWD\dev"` (PowerShell) o `export PHPRC="$PWD/dev"` (Git Bash) antes de ejecutar `php`/`composer`.
> Si tu PHP ya tiene las extensiones, no lo necesitas.

## Instalación

```bash
composer install
npm install
cp .env.example .env            # en PowerShell: Copy-Item .env.example .env
php artisan key:generate
touch database/database.sqlite  # en PowerShell: New-Item database/database.sqlite
php artisan migrate --seed      # crea el admin y datos de EJEMPLO (evento, clases, registros en cada estado)
npm run build                   # compila Tailwind + Alpine a public/build
```

## Configuración (`.env`)

| Variable | Para qué |
|---|---|
| `APP_URL` | URL pública. Se usa en las ligas de los correos y en el QR. |
| `DB_*` | SQLite en desarrollo; MySQL/MariaDB en producción. |
| `MAIL_*` | SMTP. En desarrollo apunta a Mailpit (`127.0.0.1:1025`). |
| `QUEUE_CONNECTION` | `sync` (desarrollo) o `database` (producción; la procesa el cron). |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Administrador inicial (`php artisan db:seed --class=AdminSeeder`). |
| `TICKETS_DISK` | Disco de las fotos (`local` = `storage/app/private`; compatible con `s3`). |
| `TICKET_READER`, `TESSERACT_PATH` | OCR opcional (`tesseract`). Por defecto `null`. |
| `SALES_LOOKUP` | Cruce con ventas: `csv` (folios importados en el admin) o `null`. |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET` | Captcha opcional (Cloudflare Turnstile). Vacío = solo campo trampa. |
| `RATE_REGISTER_PER_HOUR` | Registros/reenvíos permitidos por IP por hora (10). |
| `RESUBMIT_LINK_DAYS` | Vigencia de la liga de reenvío (7 días, nunca más allá de la fecha límite del evento). |
| `MAINTENANCE_TOKEN` | Habilita `/mantenimiento/<token>/<tarea>` para hostings sin SSH/cron (vacío = apagado). |

Umbrales de verificación (nitidez, resolución, distancia de hash, EXIF…) en [`config/tickets.php`](config/tickets.php).

## Correr en local

```bash
# 1) Correos: Mailpit (SMTP 1025, interfaz http://localhost:8025)
dev/mailpit/mailpit.exe          # ver nota abajo para descargarlo

# 2) Aplicación
php artisan serve                # http://localhost:8000
```

- Bienvenida: <http://localhost:8000> — formulario del evento de ejemplo: <http://localhost:8000/e/demo-evento-lullage-ejemplo>
- Administración: <http://localhost:8000/admin> con `ADMIN_EMAIL` / `ADMIN_PASSWORD` de tu `.env`.
- Correos: <http://localhost:8025> (Mailpit).
- Mientras desarrollas el CSS/JS: `npm run dev` (Vite) en otra terminal.

`dev/mailpit/` está ignorado por git; descarga el binario de Mailpit para tu sistema y colócalo ahí (o usa el que ya tengas instalado).

Los datos de ejemplo se rotulan como «(EJEMPLO)» y `[por definir]`; **no son datos reales de Lullage**. Para reiniciarlos: `php artisan migrate:fresh --seed`.

## Pruebas

Todo se ejecuta en tu máquina, nunca en el servidor.

```bash
# Unitarias y de funcionalidad (PHPUnit): 58 pruebas
php artisan test

# Extremo a extremo (Playwright + Mailpit propio): 28 pruebas, capturas en docs/capturas/
npm run e2e:install    # una sola vez: descarga Chromium
npm run test:e2e
```

Las pruebas E2E levantan por su cuenta un Mailpit (SMTP `11025`, API `18025`) y el servidor PHP en `127.0.0.1:8001` con una base y un almacenamiento propios (`database/e2e.sqlite`, `storage/e2e-private`), así que **no tocan tus datos de desarrollo**. Verifican el flujo completo con correos reales en Mailpit, el acceso privado a las fotos, el diseño móvil sin desbordes y la accesibilidad (axe, WCAG A/AA).

Para volver a generar las capturas: `npm run test:e2e` (se guardan en `docs/capturas/`).

## Cómo funciona la verificación

Cada ticket pasa por seis filtros que se muestran al administrador como **Pasa / Revisar / Falla / No disponible**. Ningún filtro aprueba solo: la decisión siempre es del administrador.

1. **No repetido** — SHA-256 del archivo, huella perceptual (misma foto recomprimida o recortada) y unicidad folio + tienda + fecha; enlaza al registro original.
2. **Monto mínimo** — total capturado ≥ mínimo del evento.
3. **Imagen legible** — formato, resolución mínima, peso y desenfoque (varianza del Laplaciano).
4. **Coherencia (opcional)** — interfaz `TicketReader`; `TesseractTicketReader` se activa con `TICKET_READER=tesseract`.
5. **Metadatos** — EXIF: software de edición y fechas incongruentes.
6. **Cruce con ventas (opcional)** — interfaz `SalesLookup`; `CsvSalesLookup` usa los folios importados desde el admin.

## Estructura útil

```
app/Services/                 RegistrationService, ReviewService (acciones y cupo), TicketIngestor, Notifier
app/Services/Verification/    filtros (Checks/), TicketReader, SalesLookup, TicketVerifier
app/Services/Images/          ImageProcessor (interfaz) + GdImageProcessor
config/tickets.php            umbrales y opciones
database/seeders/             AdminSeeder, DemoSeeder (ejemplo)
resources/views/              public/, admin/, emails/
e2e/                          pruebas Playwright
deploy/empaquetar.ps1         genera el zip para cPanel
```

Para sustituir el logo, copia tu archivo a `public/images/logo.svg` (o `logo.png`); mientras no exista se muestra el nombre en la tipografía Belleza.
