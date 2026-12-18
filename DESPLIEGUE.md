# Despliegue en hosting compartido (cPanel)

Esta guía asume cPanel con **PHP 8.2**, MySQL/MariaDB y correo SMTP. El servidor **no necesita Node, Composer ni SSH**: todo se compila en tu máquina.

## 0. Requisitos para confirmar con el proveedor

| Pregunta | Necesito |
|---|---|
| Versión de PHP | **8.2 o superior** (selector «MultiPHP Manager»). |
| Extensiones PHP | `gd` (o `imagick`), `mbstring`, `openssl`, `fileinfo`, `exif`, `pdo_mysql`, `ctype`, `json`, `tokenizer`, `xml`, `curl`. |
| Límites de PHP | `upload_max_filesize` ≥ **12M**, `post_max_size` ≥ **14M**, `memory_limit` ≥ **256M** (con 128M funciona para fotos normales de celular, pero no es holgado), `max_execution_time` ≥ 30 s. |
| Cron | Permite tareas cada **1 minuto**. |
| Base de datos | MySQL 5.7+ / MariaDB 10.3+ (soporte de columnas `json`). |
| Correo | Cuenta SMTP (host, puerto, usuario, contraseña) y límite de envíos por hora. |
| HTTPS | Certificado SSL (AutoSSL / Let's Encrypt) activo en el dominio. |
| Apuntar el dominio a una subcarpeta | ¿Se puede cambiar el *document root* a `.../public`? (si no, usar la opción B). |
| OCR (opcional) | Si tienen `tesseract` instalado (casi nunca). No es necesario. |

## 1. Generar el paquete (en tu máquina)

```powershell
powershell -ExecutionPolicy Bypass -File deploy/empaquetar.ps1
```

Compila los assets, instala las dependencias **sin** paquetes de desarrollo y crea `release/lullage-cpanel.zip` con dos carpetas:

```
lullage-app/    código de la aplicación (se sube FUERA de public_html); incluye su public/ original (opción A)
public_html/    opción B: copia de lo público, con index.php ya apuntando a ../lullage-app
```

## 2. Subir los archivos

### Opción A — recomendada si puedes cambiar el *document root*

1. Sube `lullage-cpanel.zip` a `/home/USUARIO/` y extráelo; usa la carpeta `lullage-app/` (ignora `public_html/` del zip).
2. En cPanel → *Dominios* → tu dominio → *Document Root* = `/home/USUARIO/lullage-app/public`.
   No hay que tocar ningún archivo: es la instalación estándar de Laravel.

### Opción B — dominio apuntando a `public_html` (lo más común)

1. En el **Administrador de archivos** sube `lullage-cpanel.zip` a `/home/USUARIO/` y extráelo. Quedará:
   - `/home/USUARIO/lullage-app/` (código, **fuera** de la web)
   - `/home/USUARIO/public_html/` (contenido público: `index.php`, `.htaccess`, `build/`, `images/`)
   Si `public_html` ya tenía algo, mueve primero esos archivos.
2. El `index.php` de `public_html` ya trae las rutas ajustadas:
   ```php
   require __DIR__.'/../lullage-app/vendor/autoload.php';
   $app = require_once __DIR__.'/../lullage-app/bootstrap/app.php';
   $app->usePublicPath(__DIR__);   // necesario: lo público vive en public_html
   ```
   Si tu carpeta se llama distinto, cambia `lullage-app` en esas líneas.
3. Si instalas en un subdominio o carpeta (`public_html/eventos`), ajusta igual las rutas relativas (`../` según la profundidad).

**Nunca** dejes `.env`, `vendor/` ni `storage/` dentro de `public_html`.

## 3. Base de datos

1. cPanel → *Bases de datos MySQL*: crea la base, un usuario y asígnalo con **todos los privilegios**.
2. Anota `host` (normalmente `localhost`), nombre, usuario y contraseña.

## 4. Archivo `.env` de producción

En `/home/USUARIO/lullage-app/` copia `.env.example` a `.env` y edítalo:

```ini
APP_NAME=Lullage
APP_ENV=production
APP_DEBUG=false
APP_URL=https://eventos.tudominio.com      # SIN barra final; con https
APP_KEY=                                   # ver abajo
APP_TIMEZONE=America/Mexico_City
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpuser_lullage
DB_USERNAME=cpuser_lullage
DB_PASSWORD=********

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database                  # la procesa el cron (paso 6)

MAIL_MAILER=smtp
MAIL_HOST=mail.tudominio.com
MAIL_PORT=465
MAIL_SCHEME=smtps                          # 465 = smtps; para 587 usa MAIL_SCHEME=null (STARTTLS)
MAIL_USERNAME=eventos@tudominio.com
MAIL_PASSWORD=********
MAIL_FROM_ADDRESS="eventos@tudominio.com"
MAIL_FROM_NAME="Lullage"

ADMIN_NAME="Nombre del administrador"
ADMIN_EMAIL=correo-real@tudominio.com
ADMIN_PASSWORD=una-contrasena-larga-y-unica

MAINTENANCE_TOKEN=                         # ver paso 5; déjalo vacío cuando termines
```

**`APP_KEY` sin SSH:** en tu máquina corre `php artisan key:generate --show` y pega el valor completo (`base64:...`).
Los valores con espacios o `#` van entre comillas. El `.env` no se sube a git ni al zip.

## 5. Crear las tablas y el administrador

Elige **una** forma:

- **Terminal de cPanel** (si existe): `cd ~/lullage-app && php artisan migrate --force && php artisan db:seed --class=AdminSeeder --force`.
- **Sin terminal:** pon en `.env` un `MAINTENANCE_TOKEN` largo y aleatorio (≥ 32 caracteres) y visita, en este orden:
  1. `https://tudominio/mantenimiento/<TOKEN>/migrar` → crea las tablas.
  2. `https://tudominio/mantenimiento/<TOKEN>/admin` → crea el administrador con `ADMIN_EMAIL` / `ADMIN_PASSWORD`.
  Después **vacía `MAINTENANCE_TOKEN`** (apaga la ruta). Otras tareas disponibles: `cache` (limpia cachés), `tareas` (`schedule:run`), `cola`.

En producción el seeder **no** carga datos de ejemplo (solo el administrador). Entra a `https://tudominio/admin`, cambia la contraseña si quieres y crea tu primer evento.

## 6. Permisos y cron

- Carpetas con permiso de escritura (755; 775 si el proveedor lo requiere): `lullage-app/storage` (y subcarpetas) y `lullage-app/bootstrap/cache`.
- Las fotos de tickets se guardan en `lullage-app/storage/app/private/tickets/` — **fuera de la web**; solo el panel de administración las sirve, con sesión. No crees `storage:link`.
- **Cron (uno solo, cada minuto)** en cPanel → *Tareas Cron*:

  ```
  * * * * * /usr/local/bin/php /home/USUARIO/lullage-app/artisan schedule:run >> /dev/null 2>&1
  ```

  (la ruta de PHP puede ser `/opt/cpanel/ea-php82/root/usr/bin/php`; pregunta al proveedor). Ese cron hace tres cosas:
  1. Procesa la cola de correos (`QUEUE_CONNECTION=database`) — **sin esto no salen correos**.
  2. Promueve a la lista de espera si hay lugares libres (red de seguridad; la promoción normal es inmediata).
  3. Rechaza por vencimiento a quien no reenvió su corrección a tiempo.

  Si el hosting no permite cron de 1 minuto, usa un servicio externo de «ping» que visite cada minuto `https://tudominio/mantenimiento/<TOKEN>/tareas` (mantén el token secreto), o pon `QUEUE_CONNECTION=sync` para que los correos salgan al instante (la página tarda un poco más al enviar y un fallo de SMTP no se reintenta).

## 7. Correo: SMTP, SPF, DKIM y DMARC

Para que los correos no caigan en spam, el **dominio remitente** debe estar autenticado:

1. **SMTP**: usa el SMTP del hosting o un servicio transaccional (Resend, Mailgun, Amazon SES, Brevo). Un servicio transaccional suele tener mejor entregabilidad que el correo del hosting.
2. **SPF** — registro TXT en el dominio (uno solo por dominio):
   - Hosting cPanel: `v=spf1 +a +mx +ip4:IP_DEL_SERVIDOR ~all` (cPanel → *Entregabilidad de correo* lo propone).
   - Con servicio externo: añade su `include:` (p. ej. `v=spf1 include:amazonses.com ~all`, o el que indique tu proveedor).
3. **DKIM** — registro TXT con la clave pública. En cPanel → *Entregabilidad de correo* → *Administrar* → instalar/«reparar» DKIM; con un servicio externo, copia los registros CNAME/TXT que te da su panel.
4. **DMARC** — TXT en `_dmarc.tudominio.com`: empieza con `v=DMARC1; p=none; rua=mailto:dmarc@tudominio.com` y endurece (`quarantine`) cuando veas que todo pasa.
5. `MAIL_FROM_ADDRESS` debe ser del mismo dominio autenticado. Opcional: PTR/rDNS correcto (lo gestiona el proveedor).
6. Verifica enviando un registro de prueba a una cuenta Gmail → *Mostrar original*: SPF, DKIM y DMARC deben decir `PASS`.

## 8. Lista de verificación después de subir

- [ ] `https://tudominio/` muestra la bienvenida con estilos (si se ve sin diseño: `APP_URL` incorrecto o falta `build/` en la carpeta pública).
- [ ] `https://tudominio/admin` permite iniciar sesión.
- [ ] Crear un evento, ver su QR y abrir la liga `/e/<token>` desde el celular.
- [ ] Registrarte con un correo tuyo: llega «Recibimos tu ticket» (revisa spam la primera vez).
- [ ] Aprobarte desde el panel: llega el correo con instrucciones y show.
- [ ] La foto del ticket **no** abre por URL pública (`https://tudominio/storage/...` → 404) y sin sesión `/admin/registros/1/ticket` redirige al login.
- [ ] El cron corre (`storage/logs/laravel.log` sin errores; los correos salen en ≤ 1 minuto).
- [ ] `MAINTENANCE_TOKEN` vacío y `APP_DEBUG=false`.

## 9. Actualizar a una versión nueva

1. Corre `deploy/empaquetar.ps1` y sube el contenido de `lullage-app/` (sin tocar `.env` ni `storage/`) y de `public_html/`.
2. Ejecuta las migraciones (paso 5) y limpia caché (`/mantenimiento/<TOKEN>/cache`).

## 10. Respaldos y datos personales

- Respalda la base de datos y `lullage-app/storage/app/private/tickets/` (cPanel → *Respaldo*). Contienen datos personales: protégelos y bórralos o anonimízalos pasado el plazo definido en el aviso de privacidad.
- No se registran datos personales en logs; con `LOG_LEVEL=warning` solo se guardan errores.

## Problemas frecuentes

| Síntoma | Causa probable |
|---|---|
| Error 500 sin detalle | Falta `APP_KEY`, permisos de `storage/` o `bootstrap/cache`, o versión de PHP < 8.2. Revisa `storage/logs/laravel.log`. |
| Página sin estilos | `APP_URL` mal escrito o no se subió `build/`. |
| «Vite manifest not found» | El `index.php` no tiene `$app->usePublicPath(__DIR__);` (solo en la opción B). |
| No llegan correos | Cron sin configurar (cola `database`), credenciales SMTP, o SPF/DKIM faltantes (llegan a spam). |
| Subida de foto falla | `upload_max_filesize`/`post_max_size` del servidor menores a 12M/14M. |
| «Demasiados intentos» | Límite por IP (10 registros/hora) o 5 intentos fallidos de login por minuto. Ajusta `RATE_REGISTER_PER_HOUR`. |
