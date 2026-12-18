# Decisiones y supuestos

Lo que no estaba definido en el encargo y cómo se resolvió. Si alguna decisión no te convence, es fácil de cambiar: se indica dónde vive.

## Plataforma

- **Laravel 12 + PHP 8.2.** Laravel 12 es la última versión estable que corre en PHP 8.2 (la siguiente exige una versión más nueva). Blade + Tailwind CSS 4 + Alpine.js, todo en una sola aplicación.
- **Assets compilados en local** (`public/build`, versionado en git). El servidor no usa Node.
- **PHPUnit** (no Pest) para pruebas unitarias y de funcionalidad; **Playwright** para E2E.
- **No se probó contra MySQL/MariaDB** (en esta máquina solo hay SQLite). Las migraciones usan tipos estándar (`string`, `text`, `decimal`, `json`, `foreignId`) y no hay SQL específico de SQLite, pero la primera migración real en el hosting es la prueba definitiva: ver la lista de verificación en `DESPLIEGUE.md`.
- **Imágenes: solo GD.** La lógica está tras la interfaz `ImageProcessor` y GD existe en casi todo cPanel; **no se escribió un adaptador de Imagick** porque no se pudo probar. Si GD no está, la app falla con un mensaje claro.
- **Cola:** `database` procesada por el cron (`queue:work --stop-when-empty`); `sync` en desarrollo. Los correos son `ShouldQueue` con 3 intentos. Sin cron, no salen correos (documentado).
- **Zona horaria** `America/Mexico_City` (`APP_TIMEZONE`). Todas las fechas del admin se capturan y muestran en esa zona.

## Datos y estados

- **Se añadió el estado `CANCELADO`** (además de los seis del encargo) para poder liberar un lugar aprobado: «cancelación» se mencionaba como causa de liberar cupo pero no había forma de registrarla. Cancelar pide motivo, envía correo y promueve a la lista de espera.
- **Tienda y fecha de compra son obligatorias** en el formulario (el encargo pedía unicidad de folio + tienda + fecha, que exige esos datos). El teléfono se normaliza (10–13 dígitos).
- **Un correo, un registro activo por evento**; «activo» = todo menos `RECHAZADO` y `CANCELADO`. El correo se compara sin distinguir mayúsculas.
- **Folio y tienda se normalizan** para comparar (mayúsculas, solo letras/números; espacios colapsados), así `a-100` y `A 100` son el mismo folio.
- **Cada envío es un registro propio** (`ticket_submissions`): al reenviar, el envío anterior se conserva (hashes, imagen y resultados de filtros), también para detectar duplicados. Si la persona corrige solo datos sin nueva foto, se reutiliza la imagen anterior.
- **Historial** (`registration_histories`): quién (nombre del admin o «Sistema»/«Participante»), cuándo, de qué estado a cuál y el motivo.

## Reglas de negocio

- **Aprobar** exige cupo. Si la clase está llena el botón no aparece y el servidor lo rechaza. **Lista de espera** solo se permite cuando la clase está llena (si hay cupo, se aprueba directo). El cupo se calcula por clase = aprobados < capacidad, con bloqueo de fila en la transacción para evitar sobrecupo.
- **Única aprobación automática:** pasar de *lista de espera* a *aprobado* cuando se libera un lugar (cancelación, cupo aumentado o el cron), en orden de llegada a la lista. Es la que pide el encargo; esas personas ya habían sido validadas por el administrador. Fuera de eso, ningún filtro ni proceso aprueba a nadie (hay una prueba que lo verifica).
- **Reenvíos:** máximo **2** por registro (`tickets.max_resubmits`). La liga de reenvío es de un solo uso, dura **7 días** (`RESUBMIT_LINK_DAYS`) y **nunca más allá de la fecha límite del evento**. Pasado el límite no se puede pedir ni enviar una corrección (el admin recibe un aviso y puede aprobar, mandar a espera o rechazar).
- **Vencimiento:** el cron rechaza automáticamente («Venció el plazo para enviar la corrección que te pedimos») a quien dejó vencer su liga o pasó la fecha límite, con correo. Es una decisión mía: la alternativa es dejarlos en «Falta información» para siempre. Se cambia en `ReviewService::expireResubmissions()`.
- **Acciones permitidas por estado:** En revisión → las cuatro; Lista de espera → aprobar (si hay cupo) o rechazar; Falta información → rechazar; Aprobado → cancelar; Rechazado/Cancelado son finales.
- **Aumentar el cupo** en el formulario del evento promueve de inmediato a quien esté en espera. Una clase con registros no se puede borrar (pon su cupo en 0).

## Verificación de tickets

- Los filtros **se ejecutan al recibir el registro** (dentro de la misma petición; son rápidos) y el admin puede volver a correrlos. Guardan el resultado en el envío.
- **Se guarda una copia reducida (JPEG, lado mayor 1600 px, calidad 82, orientación corregida, sin EXIF) y no el archivo original.** El SHA-256, la huella perceptual, el desenfoque y el resumen EXIF se calculan del **original** antes de reducirlo. Así se ahorra disco y se reduce la información personal almacenada (EXIF puede traer GPS).
- **Huella perceptual** (`GdImageProcessor::perceptualHash`): 13 dHash de 1024 bits (imagen completa y recortes simétricos de 1 a 12 % por lado); `PerceptualHash::bestDistance` compara completa vs. completa y completa vs. recortes. Umbrales: distancia ≤ 64 → **Falla**, 65–80 → **Revisar**. Calibrado con tickets sintéticos: recompresión (calidad 55 %, 70 % de tamaño) ≈ 5–51 bits, PNG 0, recortes simétricos de 3–11 % ≤ 11 bits, tickets distintos ≥ 93 bits.
  - **Límite conocido:** los recortes **asimétricos** (solo por un lado) o muy grandes (> 12 %) no se detectan. Esos casos los cubren el SHA-256, la unicidad folio + tienda + fecha y el criterio del administrador. Los umbrales se afinan en `config/tickets.php` con tickets reales; los de prueba son generados y más uniformes que fotos reales.
- **Desenfoque:** varianza del Laplaciano sobre la imagen en grises normalizada a 640 px de ancho. Umbrales: < 60 Falla, < 150 Revisar. Calibrados con imágenes sintéticas (nítida ≈ 4 000+, borrosa ≈ 50); **hay que recalibrarlos con fotos reales de tickets térmicos** (suelen dar valores más bajos).
- **Legibilidad:** resolución mínima 480×640, peso mínimo 30 KB (Revisar), formato JPG/PNG/WEBP, máximo 10 MB, y se rechaza lo que supere 40 megapíxeles (protege la memoria del hosting).
- **Metadatos:** sin EXIF = «No disponible» (no penaliza: WhatsApp y las capturas de pantalla lo borran). Se marca «Revisar» por software de edición, fecha futura, foto anterior a la compra o de hace más de 90 días.
- **OCR (`TicketReader`):** interfaz + `NullTicketReader` (por defecto) + `TesseractTicketReader` (activable con `TICKET_READER=tesseract`). **No se pudo probar con Tesseract real** (no hay en esta máquina); la comparación se prueba con un lector falso y el parser de montos con texto de ejemplo.
- **Cruce con ventas (`SalesLookup`):** interfaz + `NullSalesLookup` + `CsvSalesLookup`. Con CSV importado: folio inexistente → Falla; total distinto → Revisar; sin CSV cargado → «No disponible». Formato del CSV: `folio,total,tienda` (cabecera, `;` y columnas opcionales soportadas).

## Seguridad y privacidad

- Fotos en `storage/app/private` (disco `local`, con `serve=false`: ni siquiera existe la ruta `/storage`). Solo el admin con sesión las ve en `/admin/registros/{id}/ticket` con `Cache-Control: no-store`. Nombres de archivo aleatorios.
- Tipo real del archivo verificado con `finfo` y decodificación de la imagen, no por extensión. Se rechazan PDF, texto y archivos disfrazados.
- Anti-spam: campo trampa (`website`), tiempo mínimo de llenado (3 s) con token firmado, y Cloudflare Turnstile **opcional** (si defines las claves). Rate limiting: 10 registros/reenvíos por hora por IP; 60 consultas de estado por minuto; 5 intentos de login **fallidos** por minuto por correo+IP.
- Ligas de estado (48 caracteres aleatorios) caducan 60 días después del evento (mínimo 30 días desde el registro); las de reenvío, como se indicó arriba. Páginas con token y panel van con `Cache-Control: no-store`.
- Cabeceras: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`. No se definió CSP (se usan Google Fonts y, opcionalmente, Turnstile).
- Sin datos personales en logs: los errores de correo solo registran id de registro, tipo y clase de excepción.
- El CSV exportado neutraliza fórmulas (celdas que empiezan por `= + - @` se prefijan con `'`) y lleva BOM para Excel.
- **Aviso de privacidad:** es un **texto base de ejemplo** (rotulado así en la página) que Lullage/su abogado deben completar (razón social, domicilio, contacto ARCO, plazos). El formulario exige la casilla de consentimiento y guarda la fecha y hora (`consent_at`).
- Las fuentes se cargan desde Google Fonts (como pidió el encargo); eso implica que el navegador de cada visitante contacta a Google. Si eso es un problema de privacidad, se pueden alojar localmente.

## Interfaz y correos

- **Raíz `/`:** bienvenida con la marca. Con exactamente un evento abierto muestra el botón «Registrar mi ticket» a su liga; con varios, los lista (así que las ligas de eventos abiertos son visibles; cierra el evento en el admin para ocultarlo); sin eventos, «Pronto anunciaremos…».
- **Un solo Mailable** (`RegistrationNotification`) parametrizado por tipo, con una vista por correo. Correos: recibido, **corrección recibida** (extra), aprobado, falta información, lista de espera, lugar liberado, rechazado y **cancelado** (extra). Texto en español, con la paleta de marca.
- **Logo:** no se inventó. Mientras no exista `public/images/logo.svg|png` se muestra «LULLAGE» en Belleza. En los correos es texto (los logos en imagen se bloquean a menudo en clientes de correo).
- Los botones naranja llevan **texto en tinta** (no blanco) porque blanco sobre `#F0671A` no llega a contraste AA (3,2:1).
- **Datos de ejemplo:** todo se rotula «(EJEMPLO)» o `[por definir]`. No se usó ningún dato real de Lullage. En producción el seeder solo crea al administrador.
- **Mantenimiento por URL** (`/mantenimiento/<token>/<tarea>`): apagado si `MAINTENANCE_TOKEN` está vacío; compara con `hash_equals`; con límite de 10 peticiones/minuto. Es la salida para hostings sin SSH.

## Pruebas

- 58 pruebas PHPUnit + 28 E2E (ver README). Las imágenes de prueba (ticket nítido, borroso, repetido, recortado, recomprimido, de monto bajo) las genera `Database\Factories\TicketImageFactory` con GD.
- **Qué no se probó:** MySQL real, Imagick, Tesseract real, envío por un SMTP real (SPF/DKIM) y el comportamiento con fotos reales de celular (EXIF con GPS/orientación). Ver «Falta definir y verificar».

## Falta definir y verificar con Lullage

1. **Monto mínimo real** y **cupo real** por clase (hoy: $1,200 y 10, de ejemplo).
2. **Textos reales** de instrucciones, cómo entrar, horario de llegada, programa, qué llevar y cómo será el show (hoy `[por definir]`).
3. **Fecha, lugar y clases** reales de cada evento, y la **fecha límite de reenvíos**.
4. **Cómo cruzar folios con ventas:** ¿pueden exportar un CSV de folios (con total, tienda y fecha) o hay un sistema/API de punto de venta? Con eso se completa `SalesLookup`.
5. **Dominio, remitente de correo y proveedor SMTP** (y acceso al DNS para SPF/DKIM/DMARC).
6. **Logotipo** (SVG/PNG) y confirmar la tipografía de marca.
7. **Aviso de privacidad** definitivo (razón social, domicilio, contacto ARCO, plazo de conservación) y política de borrado de fotos.
8. **Reglas finas:** ¿qué pasa con quien no reenvía a tiempo (hoy: rechazo automático)? ¿un ticket sirve para una sola persona o se permiten tickets compartidos? ¿máximo de personas por ticket?
9. **Datos del hosting:** versión de PHP, extensiones (GD), límites de subida, cron cada minuto, MySQL (lista de verificación en `DESPLIEGUE.md`).
10. **Calibración con tickets reales:** umbrales de nitidez y de huella perceptual con ~20 fotos reales (buenas, malas y repetidas).
