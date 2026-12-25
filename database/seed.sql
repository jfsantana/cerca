-- Datos iniciales (idempotente). El super administrador NO va aquí:
-- lo crea database/install.php con la clave que se le pasa por parámetro.
SET NAMES utf8mb4;

INSERT IGNORE INTO condition_types (id, label, symbol, sort_order) VALUES
 (1,'Soy Autista','∞',1),
 (2,'Soy Sordo','∞',2),
 (3,'Tengo TDAH','∞',3),
 (4,'Tengo epilepsia','∞',4),
 (5,'Tengo síndrome de Down','∞',5),
 (6,'Soy no verbal','∞',6),
 (7,'Tengo discapacidad visual','∞',7);

-- Los mismos 6 campos del prototipo (profile.php => 'medical')
INSERT IGNORE INTO medical_fields (id, label, help_text, sort_order) VALUES
 (1,'Alergias','Alimentos, medicamentos, picaduras...',1),
 (2,'Medicación e indicaciones','Qué toma, dosis y horarios',2),
 (3,'Condiciones médicas relevantes',NULL,3),
 (4,'Comunicación y apoyos','Cómo se comunica; lengua de señas, pictogramas...',4),
 (5,'Atención médica de referencia','Médico, clínica o centro habitual',5),
 (6,'Indicaciones para emergencias','Qué hacer y qué evitar',6);

-- PRECIO PENDIENTE: el plan nace en 0.00 e inactivo. Se fija en Admin > Planes.
INSERT IGNORE INTO plans (id, code, name, description, features, price, currency, duration_months, grace_days, max_profiles, is_active, is_featured, sort_order) VALUES
 (1,'anual','Plan Anual','Publicación y mantenimiento de la ficha durante 12 meses.',
  'Ficha de ayuda en línea 24/7\nActualización de datos ilimitada\nAviso cuando escanean la ficha\nSoporte por WhatsApp\nRespaldo y mantenimiento incluidos',
  0.00,'USD',12,15,1,0,1,1);

INSERT IGNORE INTO payment_methods (id, name, instructions, sort_order) VALUES
 (1,'Pago móvil','Configurar banco, cédula y teléfono desde Admin > Métodos de pago.',1),
 (2,'Zelle','Configurar correo/titular desde Admin > Métodos de pago.',2),
 (3,'Transferencia bancaria','Configurar cuenta desde Admin > Métodos de pago.',3),
 (4,'Efectivo (USD)','Coordinar entrega con el equipo.',4);

INSERT IGNORE INTO notification_templates (code, channel, subject, body) VALUES
 ('welcome','email','Bienvenido a cerca., {{nombre}}',
  'Hola {{nombre}},\n\nRecibimos el registro de la ficha de {{ficha}}. En cuanto confirmemos el pago del {{plan}} ({{monto}} {{moneda}}) quedará publicada.\n\nFormas de pago:\n{{metodos_pago}}\n\nGracias por confiar en cerca.'),
 ('welcome','whatsapp',NULL,
  'Hola {{nombre}} 👋 Recibimos la ficha de {{ficha}}. Para publicarla, el {{plan}} cuesta {{monto}} {{moneda}}.\n\nFormas de pago:\n{{metodos_pago}}\n\nCuando pagues, responde con tu comprobante.'),
 ('payment_due','email','Tu plan de {{ficha}} vence en {{dias}} días',
  'Hola {{nombre}},\n\nEl {{plan}} de la ficha de {{ficha}} vence el {{vence}}. Renovar cuesta {{monto}} {{moneda}}.\n\nFormas de pago:\n{{metodos_pago}}'),
 ('payment_due','whatsapp',NULL,
  'Hola {{nombre}}, el {{plan}} de {{ficha}} vence el {{vence}} (en {{dias}} días). Renovar: {{monto}} {{moneda}}.\n\n{{metodos_pago}}'),
 ('payment_received','email','Pago recibido · ficha de {{ficha}}',
  'Hola {{nombre}},\n\nConfirmamos tu pago de {{monto}} {{moneda}}. La ficha de {{ficha}} está activa hasta el {{vence}}.\n\nEnlace de la ficha: {{url_ficha}}'),
 ('payment_received','whatsapp',NULL,
  '✅ Pago confirmado, {{nombre}}. La ficha de {{ficha}} está activa hasta el {{vence}}.\n{{url_ficha}}'),
 ('plan_expired','email','La ficha de {{ficha}} fue suspendida',
  'Hola {{nombre}},\n\nEl plan venció el {{vence}} y terminó el periodo de gracia. La ficha de {{ficha}} está suspendida. Renueva con {{monto}} {{moneda}} para reactivarla.\n\n{{metodos_pago}}'),
 ('plan_expired','whatsapp',NULL,
  '⚠️ {{nombre}}, la ficha de {{ficha}} está suspendida porque el plan venció el {{vence}}. Renueva ({{monto}} {{moneda}}) para reactivarla.'),
 ('profile_scanned','email','Alguien abrió la ficha de {{ficha}}',
  'Hola {{nombre}},\n\nAlguien acaba de abrir la ficha de {{ficha}}. Si no esperabas este aviso, contáctanos.'),
 ('profile_scanned','whatsapp',NULL,
  '📍 {{nombre}}, acaban de abrir la ficha de {{ficha}}. Revisa tu teléfono por si te llaman.');

INSERT IGNORE INTO site_content (content_key, title, body) VALUES
 ('home_title','Landing · título','Una identificación NFC para quien más quieres.'),
 ('home_subtitle','Landing · subtítulo','Un tag NFC con los datos de contacto y las indicaciones de ayuda de una persona (con o sin condiciones especiales), un adulto mayor o una mascota. Quien lo escanee sabe qué hacer y a quién llamar.'),
 ('home_how','Landing · cómo funciona','1. Registras a tu familiar y tus contactos.\n2. Publicamos la ficha y te entregamos el tag NFC.\n3. Si alguien lo escanea, puede llamarte de inmediato.'),
 ('guide_help','Guía · Cómo ayudar','Mantén la calma y habla despacio.\nNo toques a la persona sin avisar.\nReduce ruidos y estímulos si es posible.\nUsa frases cortas y gestos simples.\nQuédate cerca y contacta a la familia.'),
 ('legal_privacy','Legal · Privacidad','Los datos se usan únicamente para ayudar a la persona y para gestionar el servicio. No se comparten con terceros.'),
 ('legal_terms','Legal · Términos','El servicio no sustituye la atención médica ni a los servicios de emergencia.'),
 ('footer_tagline','Pie de página','Tecnología que acerca. Personas que cuidan.');

INSERT IGNORE INTO settings (setting_key, value, label) VALUES
 ('site_name','CERCA','Nombre del sitio'),
 ('site_url','http://localhost/cerca','URL pública base (sin / final)'),
 ('support_whatsapp','','WhatsApp de soporte/cobranza (+58...)'),
 ('support_email','','Correo de soporte'),
 ('default_currency','USD','Moneda por defecto'),
 ('reminder_days','30,15,7,1','Días antes del vencimiento en que se avisa (separados por coma)'),
 ('smtp_host','','SMTP servidor'),
 ('smtp_port','587','SMTP puerto'),
 ('smtp_user','','SMTP usuario'),
 ('smtp_pass','','SMTP clave'),
 ('smtp_secure','tls','SMTP seguridad (tls/ssl/vacío)'),
 ('mail_from','','Correo remitente'),
 ('mail_from_name','CERCA','Nombre remitente');
