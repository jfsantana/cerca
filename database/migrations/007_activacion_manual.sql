-- 007 · Activación manual: el registro queda «En espera por activación»; el administrador envía las instrucciones de pago y activa tras verificar.
SET NAMES utf8mb4;

ALTER TABLE subscriptions
    ADD COLUMN payment_sent_at DATETIME NULL AFTER cancelled_at,
    ADD COLUMN payment_sent_by INT UNSIGNED NULL AFTER payment_sent_at;

INSERT IGNORE INTO notification_templates (code, channel, subject, body) VALUES
 ('registration_received','email','Recibimos tu registro, {{nombre}}',
  'Hola {{nombre}},\n\nRecibimos el registro de {{ficha}} ({{plan}}). Tu registro está EN ESPERA POR ACTIVACIÓN: revisaremos los datos y, enseguida, te enviaremos por este medio las instrucciones de pago.\n\nCuando confirmemos tu pago activaremos la ficha y podrás usarla.\n\nGracias por confiar en nosotros.'),
 ('registration_received','whatsapp',NULL,
  'Hola {{nombre}} 👋 Recibimos el registro de {{ficha}}. Está en espera por activación: lo revisaremos y te enviaremos las instrucciones de pago.');

INSERT IGNORE INTO site_content (content_key, title, body) VALUES
 ('reg_thanks_title','Registro · gracias · título','¡Gracias, {{nombre}}! Recibimos tu registro'),
 ('reg_thanks_text','Registro · gracias · texto','Tu registro quedó EN ESPERA POR ACTIVACIÓN. Nuestro equipo revisará los datos y te enviará por el canal que elegiste las instrucciones de pago. Cuando confirmemos tu pago, activaremos tu cuenta y tus fichas.'),
 ('reg_thanks_next','Registro · gracias · qué sigue','1. Revisamos tu registro.\n2. Te enviamos las instrucciones de pago.\n3. Pagas y nos envías el comprobante.\n4. Verificamos y activamos tus fichas.'),
 ('acc_wait_text','Cuenta · ficha en espera','Tu registro está en espera por activación. Revisaremos los datos y te enviaremos las instrucciones de pago. Cuando confirmemos el pago, tu ficha se activará.');
