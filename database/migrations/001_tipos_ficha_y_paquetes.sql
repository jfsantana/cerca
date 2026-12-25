-- 001 · Tipos de ficha (persona especial, niño, adulto mayor, adulto, mascota),
--       paquetes individuales y familiares, textos de la ficha en BD, marca CERCA.
SET NAMES utf8mb4;

CREATE TABLE profile_types (
    id             SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code           VARCHAR(20)  NOT NULL,
    name           VARCHAR(60)  NOT NULL,
    subject        ENUM('person','pet') NOT NULL DEFAULT 'person',
    hello_text     VARCHAR(60)  NOT NULL DEFAULT 'Hola, soy',
    avatar_caption VARCHAR(40)  NOT NULL DEFAULT '',
    hero_title     VARCHAR(160) NOT NULL DEFAULT '',
    hero_message   VARCHAR(400) NOT NULL DEFAULT '',
    contact_title  VARCHAR(120) NOT NULL DEFAULT 'Contacta a mi familia ahora',
    comfort_title  VARCHAR(120) NOT NULL DEFAULT 'Lo que debes saber de mí',
    comfort_empty  VARCHAR(400) NOT NULL DEFAULT '',
    contact_hint   VARCHAR(80)  NOT NULL DEFAULT 'mamá, papá, tía...',
    sort_order     SMALLINT NOT NULL DEFAULT 0,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ptype_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO profile_types (id, code, name, subject, hello_text, avatar_caption, hero_title, hero_message, contact_title, comfort_title, comfort_empty, contact_hint, sort_order) VALUES
 (1,'special','Persona con condición especial','person','Hola, soy','UN MUNDO ÚNICO','Tu calma puede ayudarme mucho.','Si estoy solo o necesito ayuda, quédate cerca y contacta a mi familia. Esta ficha te orienta para dar el primer paso.','Contacta a mi familia ahora','Lo que me ayuda a mí','Pendiente de completar con mi familia: cómo me comunico, qué me tranquiliza y qué situaciones debo evitar.','mamá, papá, tía...',1),
 (2,'child','Niño o niña','person','Hola, soy','CERCA DE LOS MÍOS','Si me ves solo, ayúdame con calma.','Si estoy perdido o necesito ayuda, quédate conmigo y contacta a mi familia. Esta ficha te dice a quién llamar.','Contacta a mi familia ahora','Lo que debes saber de mí','Pendiente de completar con mi familia: qué me asusta, qué me calma y qué debes saber para cuidarme.','mamá, papá, abuela...',2),
 (3,'senior','Adulto mayor','person','Hola, soy','CON MUCHA HISTORIA','Si me ves desorientado, acompáñame con paciencia.','Puedo necesitar ayuda para volver a casa. Quédate cerca, habla despacio y contacta a mi familia.','Contacta a mi familia ahora','Lo que debes saber de mí','Pendiente de completar con la familia: cómo comunicarse conmigo y qué hacer si me siento confundido.','hijo, hija, nieto...',3),
 (4,'adult','Adulto','person','Hola, soy','ESTOY CERCA','Si necesito ayuda, avisa a mis contactos.','Esta ficha tiene a quién llamar y los datos que ayudan en una emergencia.','Contacta a mi familia ahora','Lo que debes saber de mí','Pendiente de completar: indicaciones útiles para quien me ayude.','pareja, hermano, amigo...',4),
 (5,'pet','Mascota','pet','Hola, soy','UN AMIGO FIEL','Si me encontraste, ¡gracias por cuidarme!','Me perdí y quiero volver a casa. Quédate cerca y contacta a mi familia para que vengan por mí.','Contacta a mi familia ahora','Lo que debes saber de mí','Pendiente de completar por mi familia: mi carácter, mi alimentación y cómo tratarme.','dueño, dueña...',5);

-- Los catálogos se filtran por tipo de sujeto (persona / mascota)
ALTER TABLE condition_types ADD COLUMN applies_to ENUM('all','person','pet') NOT NULL DEFAULT 'person' AFTER symbol;
ALTER TABLE medical_fields  ADD COLUMN applies_to ENUM('all','person','pet') NOT NULL DEFAULT 'person' AFTER help_text;
UPDATE medical_fields SET applies_to = 'all' WHERE label IN ('Alergias','Medicación e indicaciones');

INSERT INTO condition_types (label, symbol, applies_to, sort_order) VALUES
 ('Tengo Alzheimer','∞','person',8),('Tengo demencia','∞','person',9),('Soy diabético','∞','person',10),
 ('Uso andador o bastón','∞','person',11),('Soy hipoacúsico','∞','person',12),
 ('Tengo microchip','•','pet',20),('Soy muy tímido','•','pet',21),('Soy sociable','•','pet',22),('Necesito medicación','•','pet',23);

INSERT INTO medical_fields (label, help_text, applies_to, sort_order) VALUES
 ('Especie y raza','Perro, gato... y raza o mezcla','pet',20),
 ('Color y señas particulares',NULL,'pet',21),
 ('Vacunas y esterilización',NULL,'pet',22),
 ('Número de microchip',NULL,'pet',23),
 ('Veterinario de referencia',NULL,'pet',24),
 ('Alimentación y cuidados','Qué come, qué no puede comer, cómo tratarlo','pet',25);

-- Ficha: tipo y paquete (suscripción) al que pertenece
ALTER TABLE profiles
    ADD COLUMN type_id SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER customer_id,
    ADD COLUMN subscription_id INT UNSIGNED NULL AFTER type_id,
    ADD KEY ix_profile_sub (subscription_id),
    ADD CONSTRAINT fk_profile_type FOREIGN KEY (type_id) REFERENCES profile_types (id),
    ADD CONSTRAINT fk_profile_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL;
UPDATE profiles p JOIN subscriptions s ON s.profile_id = p.id SET p.subscription_id = s.id;
ALTER TABLE subscriptions DROP FOREIGN KEY fk_sub_profile;
ALTER TABLE subscriptions DROP KEY ix_sub_profile, DROP COLUMN profile_id;

-- Planes: individual (1 persona) o familiar (por rango de integrantes)
ALTER TABLE plans
    ADD COLUMN plan_kind ENUM('individual','family') NOT NULL DEFAULT 'individual' AFTER code,
    ADD COLUMN min_profiles TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER max_profiles,
    ADD COLUMN contact_only TINYINT(1) NOT NULL DEFAULT 0 AFTER is_featured;
UPDATE plans SET code='individual', name='Individual', plan_kind='individual', min_profiles=1, max_profiles=1,
       description='Una ficha (persona o mascota): publicación y mantenimiento durante 12 meses.' WHERE id = 1;
INSERT INTO plans (code, plan_kind, name, description, features, price, currency, duration_months, grace_days, max_profiles, min_profiles, is_active, contact_only, sort_order) VALUES
 ('familiar_1_4','family','Familiar 1–4 integrantes','Hasta 4 fichas en un solo paquete anual.','Hasta 4 fichas\nPersonas o mascotas\nActualización de datos ilimitada\nAviso cuando escanean una ficha\nSoporte por WhatsApp',0,'USD',12,15,4,1,0,0,2),
 ('familiar_5_10','family','Familiar 5–10 integrantes','De 5 a 10 fichas en un solo paquete anual.','De 5 a 10 fichas\nPersonas o mascotas\nActualización de datos ilimitada\nAviso cuando escanean una ficha\nSoporte por WhatsApp',0,'USD',12,15,10,5,0,0,3),
 ('familiar_11_15','family','Familiar 11–15 integrantes','De 11 a 15 fichas en un solo paquete anual.','De 11 a 15 fichas\nPersonas o mascotas\nActualización de datos ilimitada\nSoporte por WhatsApp',0,'USD',12,15,15,11,0,0,4),
 ('familiar_16_20','family','Familiar 16–20 integrantes','De 16 a 20 fichas en un solo paquete anual.','De 16 a 20 fichas\nPersonas o mascotas\nActualización de datos ilimitada\nSoporte por WhatsApp',0,'USD',12,15,20,16,0,0,5),
 ('familiar_mas_20','family','Más de 20 integrantes','Para grupos grandes: cotización a medida con el administrador.','Más de 20 fichas\nCotización personalizada',0,'USD',12,15,255,21,1,1,6);

-- Textos de la ficha pública (editables en Admin > Contenido)
INSERT INTO site_content (content_key, title, body) VALUES
 ('ficha_brand_caption','Ficha · lema de la cabecera','Pequeños enlaces.\nGrandes cuidados.'),
 ('ficha_header_tag','Ficha · etiqueta de la cabecera','FICHA DE AYUDA · NFC'),
 ('ficha_urgent_title','Ficha · aviso de urgencia (título)','¿Hay peligro inmediato o una urgencia médica?'),
 ('ficha_urgent_text','Ficha · aviso de urgencia (texto)','Contacta a los servicios de emergencia de tu localidad. No esperes una respuesta por WhatsApp o correo.'),
 ('ficha_medical_eyebrow','Ficha · información importante (sobretítulo)','PARA UNA ATENCIÓN MÁS SEGURA'),
 ('ficha_medical_title','Ficha · información importante (título)','Información importante'),
 ('ficha_medical_desc','Ficha · información importante (descripción)','Información que debe confirmar la familia. «Pendiente» no significa que no existan alergias o condiciones médicas.'),
 ('ficha_medical_warning','Ficha · advertencia médica','No administres medicamentos, alimentos o bebidas sin confirmar con la familia o con personal de emergencias. Esta ficha no sustituye la atención médica.'),
 ('ficha_privacy_title','Ficha · privacidad (título)','Cuidar también es proteger su privacidad.'),
 ('ficha_privacy_text','Ficha · privacidad (texto)','Usa esta información únicamente para ayudar. No compartas esta ficha, fotos ni datos en redes sociales. Quien tenga el enlace podrá acceder a la ficha.'),
 ('ficha_privacy_sign','Ficha · privacidad (firma)','Con empatía.\nCon respeto.'),
 ('ficha_footer_service','Ficha · pie (servicio)','Una ficha NFC de CERCA'),
 ('ficha_footer_url','Ficha · pie (enlace, opcional)','');

-- Marca: CERCA
UPDATE settings SET value = 'CERCA' WHERE setting_key IN ('site_name','mail_from_name') AND value = 'cerca.';
UPDATE notification_templates SET subject = REPLACE(subject, 'a cerca.', 'a CERCA'), body = REPLACE(body, 'confiar en cerca.', 'confiar en CERCA.');
