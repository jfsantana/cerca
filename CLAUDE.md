# CERCA — Identificación NFC para personas y mascotas

El nombre de la aplicación es **CERCA** (carpeta `c:\wamp64\www\cerca`; el wordmark visual del prototipo es «cerca.»).
Nació para dar identificación a un niño con condiciones especiales, pero sirve para **personas con condición especial, niños, adultos mayores, adultos y mascotas**
(tabla `profile_types`, ampliable desde el admin).

Servicio de pago anual: un **cliente responsable** registra N fichas; cada ficha se publica en `/f/<token>` y se entrega un tag NFC.
Cobro: **paquetes anuales** de publicación y mantenimiento, con precios gestionados desde el admin.

### Principio: todo el contenido vive en la BD
No se crean archivos por cliente, ficha, tenant ni sesión. Textos de la ficha (por tipo: `profile_types`; globales: `site_content` `ficha_*`),
landing, legales, planes, plantillas de mensajes, catálogos y configuración se editan desde el admin. Los vCard se generan al vuelo.
Si necesitas un texto nuevo en una vista pública: agrégalo a `site_content` (migración) y léelo con `Content::get()`; no lo escribas fijo en la plantilla.

## Stack y entorno
- PHP 8.2 plano (sin framework, sin Composer), PDO + MySQL 9 (utf8mb4), Apache de WAMP.
- Local: `http://localhost/cerca/` · BD `cerca_db` · usuario `root` sin clave (ver `.env`, no versionado).
- PHP CLI: `C:\wamp64\bin\php\php8.2.36\php.exe` · MySQL: `C:\wamp64\bin\mysql\mysql9.1.0\bin\mysql.exe`.
- Ojo: el sistema tiene variables `DB_USER/DB_PASS` de otras apps; `config/config.php` da prioridad al `.env` del proyecto.
- Idioma: toda la UI, textos y comentarios en **español**. Código (identificadores) en inglés.

## Instalación / reinstalación
```
php database/install.php --admin-pass="<clave>" [--admin-user=jsantana]
```
Crea la BD, aplica `schema.sql` (línea base v1, **no se edita más**) + `seed.sql` + `migrations/NNN_*.sql` pendientes (registradas en `schema_migrations`) y crea/actualiza al super admin.
**Nunca escribir claves en archivos ni en este documento.** Todo cambio de esquema o dato inicial nuevo = una migración nueva `NNN_descripcion.sql` (un statement por `;` + salto de línea).

## Mapa del proyecto
| Ruta | Qué es |
|---|---|
| `index.php`, `registro.php`, `gracias.php` | Landing con paquetes (desde BD), registro público multi-ficha (individual: 1 paquete por ficha; familiar: 1 paquete con rango), confirmación con métodos de pago |
| `f.php` + `templates/public/ficha.php` | Ficha pública dinámica (derivada de `prototype/`). Solo `status='active'`; si no, 410/404. Registra escaneos y avisa al cliente |
| `vcard.php` | `.vcf` por contacto generado desde BD |
| `admin/index.php` | Router del panel (lista blanca de módulos + roles). Módulos en `src/admin/<modulo>.php` |
| `src/` | `Db`, `Auth`, `Settings`, `Content`, `ProfileService`, `Billing`, `Notifier`, `Mailer`, `helpers.php` |
| `templates/` | Vistas públicas y el formulario de ficha compartido (`profile_form.php`, admite prefijo `persons[i]`; lo usan admin y registro; `assets/js/profile-form.js` oculta campos según persona/mascota) |
| `bin/cron.php` | Tarea periódica: avisos de vencimiento, gracia, suspensión, envío de correos |
| `database/` | `schema.sql`, `seed.sql`, `install.php`, `migrations/` |
| `prototype/` | Prototipo estático original. **Solo referencia, no editar** |

`.htaccess` bloquea por web `src/ config/ database/ storage/ templates/ bin/ prototype/ .env` y desactiva MultiViews
(necesario para que `/f/<token>` llegue a la regla de reescritura). Mantener así.

## Modelo de datos (resumen)
- `customers` = responsable que contrata y paga (contacto, facturación, canal preferido y consentimientos). Puede tener N fichas.
- `profiles` = persona o mascota, de un `profile_types` (que trae los textos de su ficha y el `subject` person/pet). `profile_contacts` (contactos en orden de llamada),
  `profile_conditions` ↔ `condition_types`, `profile_medical` ↔ `medical_fields`; ambos catálogos tienen `applies_to` (all/person/pet) y son editables.
- **Paquetes**: `plans` (`plan_kind` individual|family, `min_profiles`..`max_profiles`, precio/moneda/duración/gracia, `contact_only`) → `subscriptions` (el paquete del cliente; **precio congelado al contratar**) → `payments`.
  Una ficha pertenece a un paquete vía `profiles.subscription_id`. Individual = 1 ficha por paquete (N fichas ⇒ N paquetes). Familiar = una suscripción que cubre varias fichas hasta `max_profiles` (`Billing::freeSlots`).
  **Precio por ficha (decisión del dueño, migración 008):** `plans.price_per_profile=1` ⇒ `price` es por ficha y el paquete **se paga completo**: precio × `max_profiles` (`Billing::planTotal`), aunque se registren menos fichas (el resto se agrega después). Ej.: 2–4 a 18 ⇒ 72 USD; 5–10 a 16 ⇒ 160 USD. Escalas vigentes: Individual 20 USD · Familiar 2–4 = 18 c/u · 5–10 = 16 c/u · más de 10 = `contact_only` (cotiza el administrador). Los planes 11–15 y 16–20 quedan ocultos. El total no depende del nº de fichas registradas, así que agregar fichas a un paquete con cupo no cambia el cobro.
- `notification_templates` (código+canal; variables `{{nombre}} {{ficha}} {{plan}} {{monto}} {{moneda}} {{vence}} {{dias}} {{metodos_pago}} {{url_ficha}}`) → `notifications` (cola).
- `site_content` (CMS de textos), `settings` (clave/valor, incl. SMTP), `audit_log`, `scan_events`.

## Reglas de negocio que no se deben romper
1. **Campo médico vacío = «Pendiente de confirmar»**, jamás «sin alergias». Se mantiene en `ProfileService::load` y la vista.
2. Una ficha solo es pública con `profiles.status='active'`. Confirmar el pago de un paquete activa **todas** sus fichas (`Billing::confirmPayment`).
3. Ciclo del paquete: `active` → vence → `grace` (días de gracia del plan) → `expired` (suspende todas sus fichas). Lo mueve `Billing::runDaily()`.
4. Renovar usa el **precio vigente del plan**; las suscripciones existentes conservan su precio hasta renovar.
5. El token público es aleatorio (32 hex). No usar IDs secuenciales en URLs públicas. No indexar (`noindex`).
6. Privacidad: no guardar IP en claro (solo hash en `scan_events`); no pedir dirección de casa ni documentos de la persona.
7. Respetar `customers.notify_*` y `status='blocked'` antes de encolar avisos (ya lo hace `Notifier::queue`).

## Notificaciones
- Correo: automático (SMTP en Admin > Configuración, o `mail()` si no hay SMTP). Reintenta 3 veces.
- WhatsApp/SMS: **no hay proveedor integrado**. Quedan en cola y el admin los envía con enlace `wa.me` y los marca enviados.
  Para automatizar, implementar el envío en `Notifier` (WhatsApp Cloud API/Twilio) junto a `sendPendingEmails`.
- Programar `php bin/cron.php` cada hora (Programador de tareas de Windows en local; cron en producción).

## Seguridad (checklist al tocar código)
- Consultas solo con `Db::run/all/one` y parámetros `?`. Nombres de tabla/columna únicamente desde listas fijas.
- Salida siempre con `e()`. Todo POST con `csrf_field()`; el router admin ya llama `csrf_check()`.
- Autorización por rol en `admin/index.php` (`$modules`). Acciones destructivas solo `superadmin` (`Auth::can()`).
- Login con bloqueo tras 5 intentos fallidos, `session_regenerate_id`, cookies `HttpOnly` + `SameSite`.
- Registrar acciones sensibles con `Auth::audit(...)`.
- **Sin JavaScript en línea**: la CSP (`bootstrap.php`) solo permite `script-src 'self'`. Nada de `<script>` ni `onclick=` en las vistas; usa archivos en `assets/js/` y `data-confirm="…"` / `data-open="id"` (ver `guard.js`).
- `csrf_check()` rechaza token vacío (403). Módulos del admin con lista de roles **vacía `[]` = solo superadmin** (`Auth::requireSuperadmin()`); nunca dejar un módulo sin lista.
- Entradas de una línea (nombres, relaciones, teléfonos) pasan por `clean_line()` y las de varias líneas por `clean_text()` (evita inyección en vCard/correo/logs). `vcard.php` vuelve a limpiar.
- Límites de intentos en BD con `RateLimit::attempt(bucket, sujeto, máx, segundos)` (login admin, login cuenta, canje de enlace, sondeo de `/f/` y `/a/`, correo duplicado en registro). No usar la sesión como límite: el atacante borra la cookie.
- IP: nunca en claro para datos de clientes → `ip_hash()` (HMAC con `APP_KEY`). `client_ip()` solo confía en `X-Forwarded-For` si la conexión viene de un proxy listado en `TRUSTED_PROXIES`. (`audit_log.ip` del personal sí queda en claro para forense.)
- Admin: captcha + límite por IP en el login, mismo mensaje para usuario inexistente/clave mala/bloqueado, caducidad por inactividad (30 min) y absoluta (12 h). Enlace de acceso del cliente: el GET solo muestra un botón; el canje es POST.
- Imágenes subidas (artículos y fotos de la landing) se re-codifican con GD (sin metadatos ni contenido ajeno). Fotos de la landing: solo con consentimiento marcado.
- `Regenerar enlace` en la ficha (admin) invalida el `/f/<token>` anterior.
- Antes de producción (checklist): 1) raíz web = solo los PHP públicos y `assets/` (mover `src/ config/ database/ storage/ templates/ bin/` fuera de la raíz o conservar los `.htaccess` + `AllowOverride All`); 2) `APP_ENV=production`, `APP_URL=https://…` (activa redirección a HTTPS, HSTS y cookie `Secure`); 3) `APP_KEY` de 64 hex aleatorios, `TRUSTED_PROXIES` si hay proxy/CDN; 4) usuario de BD propio con permisos mínimos (SELECT/INSERT/UPDATE/DELETE) — no `root`; cifrado en disco y backups cifrados (datos de salud de menores); 5) Apache: `TraceEnable Off`, `ServerTokens Prod`, `expose_php=Off`; 6) cambiar la clave inicial del super admin, SMTP real; 7) sustituir el captcha propio por Cloudflare Turnstile/hCaptcha si hay abuso; 8) correr `php database/hash_ips.php` solo si se restauran datos antiguos con IP en claro.

## Pendientes conocidos
- Área de cliente (login para que el responsable agregue/edite fichas y vea sus pagos): hoy solo edita el admin (Clientes → «+ Agregar ficha»); un correo ya registrado no puede volver a usar `registro.php`.
- Foto de la ficha (sobre todo mascotas) y precios por tipo de ficha si se quisieran.
- Subida de comprobantes de pago (hoy solo se registra la referencia).
- WhatsApp/SMS automático; pasarela de pagos; tasa BCV si se cobra en Bs.
- Escritura del tag NFC (URL `/f/<token>`) y QR de respaldo.
- Páginas legales completas y revisión de privacidad (datos de salud de menores).
- Tests automáticos (hoy se prueba con curl; ver `/probar`).

## Flujo de trabajo con Claude
- Panel admin nuevo: **Tipos de ficha** (`types`) y paquetes en **Planes y precios**.
- Comandos en `.claude/commands/`: `/instalar-bd`, `/probar`, `/nuevo-modulo-admin`, `/revisar-seguridad`.
- Antes de cambiar el esquema: leer `schema.sql` + migraciones existentes; luego crear migración y actualizar este archivo si cambia una regla.
- Validar con `php -l` y probar el flujo real (registro → pago → ficha) antes de dar algo por terminado.

## Principio de administración (decisión del dueño)
**El admin debe poder crear y corregir todo**, no solo lo que llega por la landing: clientes (Clientes → «+ Nuevo cliente»), paquetes con precio a medida o cortesía,
fichas (Cliente → «+ Agregar ficha», con o sin paquete), asentar pagos recibidos (`Billing::settleNow`), editar estado/precio/vencimiento de un paquete, reasignar paquete y borrar fichas.
Toda funcionalidad nueva de la landing debe tener su equivalente en el admin.
La landing **nunca debe quedar en un callejón**: si no hay paquetes abiertos (activos con precio), `registro.php` funciona como **pre-registro** (fichas sin paquete, `subscription_id` NULL)
y el admin asigna paquete y precio después (dashboard: «Fichas sin paquete»).

## Cuenta del cliente, artículos y envíos
- **Cuenta del cliente** (`/cuenta/`, módulos en `src/account/`): acceso **sin contraseña** por enlace de un solo uso enviado al correo (`CustomerAuth`; solo se guarda el hash del token; sesión 8 h;
  la pantalla de login responde igual exista o no el correo). Se envía al registrarse y el admin puede reenviarlo (Cliente → «Enviar enlace de acceso»). Desde ahí el cliente ve sus fichas, paquetes, pagos pendientes
  con formas de pago, artículos y envíos; edita sus fichas (solo las propias: se filtra por `customer_id`), su dirección y sus datos. **Requiere SMTP configurado** para que el correo salga; sin SMTP el enlace queda en `notifications` (pending).
- **Catálogo de artículos** (`article_types`: pulsera, llavero, portafoto, medalla; impresión 3D; imagen guardada en la BD y servida por `media.php`). El cliente elige uno o más **por ficha** al registrarse o desde su cuenta (`article_requests`).
- **Inventario físico** (`articles`): el admin carga unidades (con UID NFC opcional) en Admin → Artículos NFC → Inventario y las **asigna a cada ficha** (pestaña «Pedidos por asignar» o bloque «Elementos NFC» en la ficha). Una ficha puede tener varias unidades.
  Cada unidad lleva su `public_code`; el tag NFC se programa con **`/a/<codigo>`** (no con el token de la ficha). `a.php` abre la ficha y registra qué unidad se escaneó (`scan_events.article_id`).
  Si una unidad se pierde: **Retirar** ⇒ su URL deja de abrir la ficha, la ficha y sus otras unidades siguen igual.
- **Dirección y envíos**: `customer_addresses` (se pide al registrarse; obligatoria si se elige algún artículo) y `shipments` (copia de la dirección, transporte, guía, estados). Marcar «Enviado» avisa al cliente (`shipment_sent`).
- Pendiente de definir con el dueño: **el costo de los artículos** (hoy no se cobra aparte; el paquete cubre publicación y mantenimiento).

## DATOS REALES EN LA BD (importante para pruebas)
`cerca_db` ya contiene datos cargados por el dueño (clientes, fichas, precios de planes). **Nunca** borrar tablas completas ni resetear precios en pruebas:
crea datos con un correo/serie de prueba reconocible (`@example.com`, notas `TEST`) y elimina **solo** eso al terminar. Antes de limpiar, `SELECT` para verificar qué es de quién.

## Precios de artículos (decisión del dueño)
- Cada **plan** trae un **artículo base incluido por ficha** (`plans.included_type_id` + `included_qty`; hoy: 1 llavero en todos los planes en línea; se cambia en Planes y precios).
- Cada **tipo de artículo** guarda además, solo para uso interno, `supplier` (proveedor) y `cost` (costo por unidad); el admin ve el margen en Artículos NFC → Catálogo. Tiene dos precios (`article_types.price` = adicional, `swap_price` = recargo por pedirlo **en lugar del** incluido). Todo en 0 hasta que el dueño los fije; se asume la misma moneda del paquete (USD).
- `Articles::reprice(profileId)` cotiza los pedidos de la ficha: el base ⇒ `included` (0); otro tipo usando el cupo del base ⇒ `swap`; el resto ⇒ `extra`. No toca pedidos ya pagados ni `waived` (condonados por el admin).
  Sin paquete aún (pre-registro / ficha sin paquete) quedan sin cotizar y se cotizan al asignar el paquete (`Articles::repriceMoved`).
- `Articles::syncPayment(subId)` mantiene **un cobro pendiente `kind='articles'`** por paquete con la suma de lo no pagado (se actualiza o desaparece solo). Los cobros `kind='plan'` activan/renuevan el paquete; los de artículos **no** (`Billing::confirmPayment`).
- Un pedido ya pagado no se puede quitar desde la cuenta del cliente (lo gestiona el admin). El admin puede dar «Sin cargo» o asignar unidades directo sin cobro.
- Reglas de reprice se disparan desde: `Articles::syncRequests` (registro, cuenta del cliente, alta en admin), pedidos/cancelación/condonación en la ficha del admin y cambio de paquete.

## Acuerdos legales obligatorios (decisión del dueño)
- Cuatro documentos versionados en BD (`legal_documents`: `terms`, `privacy`, `aup`, `health`; migración 009), editables solo por superadmin en **Admin → Acuerdos legales**. Cada cambio publica una **versión nueva**; las anteriores quedan archivadas.
- Públicos en `/legal.php?d=terminos|privacidad|uso-aceptable|datos-sensibles` (enlazados desde el pie, el registro y el formulario de contacto). Variables `{{empresa}} {{correo}} {{sitio}}` salen de `settings`. Formato: `# ` sección, `- ` viñeta, línea en blanco = párrafo (`Legal::html`).
- **Registro**: 3 casillas obligatorias (`accept_terms`, `accept_privacy`, `accept_health`; `templates/legal_checks.php`). `Legal::record()` guarda por cliente y documento: versión, huella SHA-256 del texto, fecha, huella de IP (`ip_hash`) y user-agent (`legal_acceptances`).
- **Cuenta**: `cuenta/index.php` obliga a aceptar (`m=acuerdos`) cualquier documento vigente que el cliente no haya aceptado (clientes antiguos o versión nueva). Sin aceptar no puede usar la cuenta.
- Los textos están redactados para Venezuela y **deben revisarse con un abogado** antes de operar comercialmente. Un archivo público nuevo (`legal.php`) necesita su enlace simbólico en `public_html` del servidor.

## Activación manual de registros (decisión del dueño)
- Todo registro nuevo (público) queda **«En espera por activación»**: ficha `pending_review` + paquete `pending`. **No se envían datos de pago automáticamente**; solo un acuse (`registration_received`) y el enlace de acceso a «Mi cuenta». La cuenta del cliente no muestra las formas de pago hasta que el administrador las envíe.
- El administrador (super admin) trabaja en **Admin → Por activar** (`src/admin/activations.php`, con contador en el menú): 1) revisa la ficha, 2) **Enviar instrucciones de pago** (plantilla `welcome`; el correo sale de inmediato, WhatsApp/SMS quedan en Notificaciones; se guarda `subscriptions.payment_sent_at/by`), 3) tras verificar el pago, **Verificar pago y activar** (`Billing::settleNow`: confirma el cobro, activa el paquete y todas sus fichas y avisa con `payment_received`), o **Descartar** (cancela el paquete y deja las fichas en borrador). Los pre-registros sin paquete se listan aparte para asignarles paquete.
- El usuario `jsantana` (superadmin) se crea solo con `php database/install.php --admin-pass=…`; en la BD solo existe su hash. Los textos de «gracias» y de espera están en `site_content` (`reg_thanks_*`, `acc_wait_text`).
