-- 004 · Landing orientada al beneficio, sección de contacto (Venecode) y captcha.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name   VARCHAR(140) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    phone       VARCHAR(40) NULL,
    topic       VARCHAR(40) NOT NULL DEFAULT 'info',
    message     TEXT NOT NULL,
    ip_hash     CHAR(64) NOT NULL,
    status      ENUM('new','read','answered') NOT NULL DEFAULT 'new',
    mail_error  VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_status (status, created_at),
    KEY idx_contact_ip (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, value, label) VALUES
 ('contact_email','venecode.contact@gmail.com','Correo que recibe los mensajes de la sección Contáctanos'),
 ('company_name','Venecode','Empresa dueña del producto'),
 ('company_url','https://venecode.com','Sitio de la empresa');

INSERT IGNORE INTO site_content (content_key, title, body) VALUES
 ('land_eyebrow','Landing · etiqueta del hero','Identificación digital con NFC'),
 ('land_hero_note','Landing · nota bajo los botones','Sin aplicaciones que instalar. Funciona con cualquier teléfono.'),
 ('land_people_title','Landing · galería · título','Para cada persona que quieres cerca'),
 ('land_people_sub','Landing · galería · subtítulo','Un toque basta para que quien encuentre a tu familiar o a tu mascota sepa a quién llamar.'),
 ('land_people','Landing · galería · tarjetas (Tipo|Nombre|Frase)','Niños|Mateo, 7 años|Si se pierde en el parque, cualquiera puede avisarnos en segundos.\nAdultos mayores|Doña Carmen, 78|Si se desorienta, la ficha dice quién es y a quién llamar.\nPersonas con condición especial|Andrés, 15|La ficha explica con calma cómo acompañarlo.\nMascotas|Luna, labrador|Si se escapa, quien la encuentra nos llama de inmediato.\nAdultos|Rosa, ciclista|En una emergencia, los médicos ven contactos y alergias.'),
 ('land_benefits_title','Landing · beneficios · título','Tranquilidad que cabe en un llavero'),
 ('land_benefits','Landing · beneficios (icono|Título|Texto)','phone|Te llaman en segundos|Quien escanea el tag ve tus contactos en orden de llamada y puede marcar o escribirte por WhatsApp con un toque.\nheart|Sabe cómo ayudar|La ficha explica cómo acompañar a una persona con condición especial: qué la calma, qué evitar.\nmedical|Datos médicos a la mano|Alergias, medicación y condiciones, para que un socorrista decida con información y no a ciegas.\npin|Ayuda a encontrarlos|Quien los encuentre puede compartir su ubicación contigo desde su propio teléfono, solo si quiere.\nshield|Privacidad bajo tu control|Tú decides qué datos aparecen. No pedimos dirección de casa ni documentos, y la ficha no se indexa en buscadores.\nmail|Te avisamos al instante|Cuando alguien abre la ficha te llega un aviso, para que estés atento al teléfono.'),
 ('land_why_title','Landing · por qué · título','¿Por qué CERCA?'),
 ('land_why','Landing · por qué (Título|Texto)','Porque los minutos importan|Cuando una persona o una mascota se pierde, cada minuto cuenta. El tag convierte a cualquier desconocido en alguien que puede ayudar.\nPorque nace de una necesidad real|CERCA se creó para dar identificación a un niño con condiciones especiales: por eso cuida el tono, el detalle y el respeto.\nPorque no depende de baterías ni de apps|El tag NFC no se descarga ni se queda sin carga. Quien lo encuentra solo acerca su teléfono.\nPorque tú mantienes la información al día|Cambia teléfonos, medicación o indicaciones cuando quieras y el tag siempre muestra lo vigente.'),
 ('land_steps_title','Landing · cómo funciona · título','Así de simple'),
 ('land_steps','Landing · cómo funciona (Título|Texto)','Registras|Cuéntanos quién es, cómo ayudarle y a quién llamar. Puedes registrar a toda tu familia.\nRecibes tu tag|Programamos y enviamos tu llavero, pulsera, medalla o portafoto con NFC.\nLo llevan puesto|Se coloca en la mochila, collar, muñeca o cartera. No requiere cargar ni instalar nada.\nTe encuentran|Quien lo escanee ve la ficha y te llama. Tú recibes el aviso.'),
 ('land_stories_title','Landing · escenarios · título','Situaciones en las que CERCA marca la diferencia'),
 ('land_stories','Landing · escenarios (Título|Situación|Resultado)','Un niño se separa de su familia en un centro comercial|Una cajera lo acompaña, acerca su teléfono a la pulsera y ve el nombre del niño y cómo hablarle con calma.|La familia recibe la llamada en menos de un minuto.\nUn adulto mayor se desorienta camino a casa|Un vecino escanea el llavero que lleva en el bolsillo y encuentra los números de sus hijos.|Vuelve a casa acompañado, sin angustia.\nUna mascota se escapa del jardín|Quien la encuentra escanea su medalla y escribe por WhatsApp al dueño con un toque.|La mascota regresa el mismo día.'),
 ('land_plans_title','Landing · paquetes · título','Elige cómo proteger a los tuyos'),
 ('land_plans_sub','Landing · paquetes · subtítulo','Un paquete anual cubre la publicación y el mantenimiento de la ficha, y trae tu primer artículo NFC.'),
 ('land_faq_title','Landing · preguntas · título','Preguntas frecuentes'),
 ('land_faq','Landing · preguntas (Pregunta|Respuesta)','¿Necesito instalar una aplicación?|No. Cualquier teléfono moderno lee el tag NFC y abre la ficha en el navegador. Para teléfonos sin NFC también puede usarse un código QR.\n¿Quién puede ver los datos de mi familiar?|Solo quien tenga físicamente el tag. La ficha no aparece en buscadores ni usa números secuenciales.\n¿Puedo cambiar la información después?|Sí. Entras a tu cuenta con un enlace enviado a tu correo y actualizas teléfonos, indicaciones o datos médicos cuando quieras.\n¿Sirve para mascotas?|Sí. Las fichas de mascotas muestran su nombre, indicaciones y los contactos del dueño.\n¿Qué pasa si pierdo el tag?|Lo retiramos y su enlace deja de funcionar. La ficha y tus otros tags siguen igual.'),
 ('land_contact_title','Landing · contacto · título','Hablemos'),
 ('land_contact_sub','Landing · contacto · subtítulo','¿Dudas, un grupo grande o una institución? Escríbenos y te respondemos a la brevedad.'),
 ('land_company_note','Landing · pie · empresa','CERCA es un producto de Venecode.'),
 ('contact_thanks','Contacto · mensaje de confirmación','¡Gracias! Recibimos tu mensaje y te responderemos pronto.');

-- Fotos opcionales de la galería: si pones una URL (https://… o /cerca/…) reemplaza la ilustración de esa tarjeta.
INSERT IGNORE INTO site_content (content_key, title, body) VALUES
 ('land_photo_1','Landing · foto 1 (URL opcional)',''),
 ('land_photo_2','Landing · foto 2 (URL opcional)',''),
 ('land_photo_3','Landing · foto 3 (URL opcional)',''),
 ('land_photo_4','Landing · foto 4 (URL opcional)',''),
 ('land_photo_5','Landing · foto 5 (URL opcional)','');

-- Persuasión ética: identificación con el visitante (sin cifras ni testimonios inventados).
INSERT IGNORE INTO site_content (content_key, title, body) VALUES
 ('land_pick_title','Landing · selector · título','¿A quién quieres tener siempre cerca?'),
 ('land_pick','Landing · selector (Etiqueta|Mensaje|tipo de ilustración: child, elder, teen, pet, adult)','Mi hijo o hija|Un segundo de distracción en la calle o en el centro comercial. Con CERCA, quien lo encuentre sabrá a quién llamar y cómo hablarle.|child\nMi papá o mamá mayor|Si un día se desorienta camino a casa, un vecino acerca el teléfono a su llavero y te llama. Tú sigues tranquilo.|elder\nUna persona con condición especial|No todos saben cómo acompañar. La ficha explica con calma qué ayuda y qué evitar, para que la ayuda sea buena.|teen\nMi mascota|Se escapó y no sabe volver. Su medalla dice cómo se llama y a quién avisar, sin esperar a que alguien la lleve a un veterinario.|pet\nYo mismo|Si te pasa algo y no puedes hablar, tus contactos y alergias hablan por ti.|adult'),
 ('land_worry_title','Landing · empatía · título','Seguro has pensado en esto alguna vez'),
 ('land_worry','Landing · empatía (una frase por línea)','«Soltó mi mano un segundo y ya no estaba.»\n«Si le pasa algo y no puede explicarse, ¿quién sabrá cómo ayudarlo?»\n«Sale solo y yo no vivo tranquilo hasta que regresa.»\n«Mi perro se escapó y nadie sabía de quién era.»'),
 ('land_worry_close','Landing · empatía · cierre','No es exagerar: es querer a alguien. CERCA convierte esa preocupación en una acción de cinco minutos.'),
 ('land_sticky_cta','Landing · botón fijo en móvil','Protegerlos hoy'),
 ('land_cta_band_title','Landing · banda final · título','Mientras lo piensas, alguien que quieres sale de casa sin identificación.'),
 ('land_cta_band_text','Landing · banda final · texto','Registrarlo toma pocos minutos y puedes cambiar los datos cuando quieras.');
