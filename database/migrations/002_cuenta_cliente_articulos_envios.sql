-- 002 · Cuenta del cliente (acceso por enlace), catálogo de artículos 3D, inventario físico,
--       dirección de envío y envíos.
SET NAMES utf8mb4;

CREATE TABLE article_types (
    id           SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(20)  NOT NULL,
    name         VARCHAR(60)  NOT NULL,
    description  VARCHAR(400) NULL,
    image_mime   VARCHAR(30)  NULL,
    image_data   MEDIUMBLOB   NULL,            -- la imagen vive en la BD (no hay archivos sueltos)
    sort_order   SMALLINT NOT NULL DEFAULT 0,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_atype_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO article_types (code, name, description, sort_order) VALUES
 ('pulsera','Pulsera','Pulsera impresa en 3D con el tag NFC integrado. Cómoda y ajustable.',1),
 ('llavero','Llavero','Llavero impreso en 3D con el tag NFC. Se engancha a la mochila, llaves o correa.',2),
 ('portafoto','Portafoto','Portarretrato impreso en 3D con el tag NFC. Ideal para adultos mayores.',3),
 ('medalla','Medalla','Medalla impresa en 3D con el tag NFC, para collar, cadena o collar de mascota.',4);

CREATE TABLE customer_addresses (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id    INT UNSIGNED NOT NULL,
    label          VARCHAR(40)  NOT NULL DEFAULT 'Principal',
    recipient_name VARCHAR(140) NOT NULL,
    phone          VARCHAR(20)  NOT NULL,
    country        VARCHAR(60)  NOT NULL DEFAULT 'Venezuela',
    state          VARCHAR(80)  NULL,
    city           VARCHAR(80)  NOT NULL,
    address_line   VARCHAR(255) NOT NULL,
    reference      VARCHAR(200) NULL,
    is_default     TINYINT(1) NOT NULL DEFAULT 1,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_addr_customer (customer_id),
    CONSTRAINT fk_addr_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shipments (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id     INT UNSIGNED NOT NULL,
    ship_to         TEXT NOT NULL,                      -- dirección al momento de crear el envío (copia)
    recipient_phone VARCHAR(20) NULL,
    status          ENUM('pending','prepared','shipped','delivered','returned','cancelled') NOT NULL DEFAULT 'pending',
    carrier         VARCHAR(80) NULL,
    tracking        VARCHAR(80) NULL,
    shipped_at      DATETIME NULL,
    delivered_at    DATETIME NULL,
    notes           VARCHAR(400) NULL,
    created_by      INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_ship_customer (customer_id),
    KEY ix_ship_status (status),
    CONSTRAINT fk_ship_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lo que el cliente pide para cada ficha (uno o más artículos)
CREATE TABLE article_requests (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    profile_id       INT UNSIGNED NOT NULL,
    article_type_id  SMALLINT UNSIGNED NOT NULL,
    status           ENUM('requested','fulfilled','cancelled') NOT NULL DEFAULT 'requested',
    notes            VARCHAR(200) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_areq_profile (profile_id),
    KEY ix_areq_status (status),
    CONSTRAINT fk_areq_profile FOREIGN KEY (profile_id) REFERENCES profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_areq_type    FOREIGN KEY (article_type_id) REFERENCES article_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inventario: cada unidad física. El NFC se programa con /a/<public_code> (no con el token de la ficha),
-- así una unidad perdida se retira sin cambiar la ficha ni sus otras unidades.
CREATE TABLE articles (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    article_type_id  SMALLINT UNSIGNED NOT NULL,
    public_code      CHAR(10) NOT NULL,
    serial           VARCHAR(40) NULL,
    nfc_uid          VARCHAR(40) NULL,
    notes            VARCHAR(200) NULL,
    status           ENUM('stock','assigned','shipped','delivered','retired') NOT NULL DEFAULT 'stock',
    profile_id       INT UNSIGNED NULL,
    request_id       INT UNSIGNED NULL,
    shipment_id      INT UNSIGNED NULL,
    assigned_at      DATETIME NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_article_code (public_code),
    UNIQUE KEY uq_article_serial (serial),
    UNIQUE KEY uq_article_uid (nfc_uid),
    KEY ix_article_status (status, article_type_id),
    KEY ix_article_profile (profile_id),
    CONSTRAINT fk_art_type     FOREIGN KEY (article_type_id) REFERENCES article_types (id),
    CONSTRAINT fk_art_profile  FOREIGN KEY (profile_id)  REFERENCES profiles (id)  ON DELETE SET NULL,
    CONSTRAINT fk_art_request  FOREIGN KEY (request_id)  REFERENCES article_requests (id) ON DELETE SET NULL,
    CONSTRAINT fk_art_shipment FOREIGN KEY (shipment_id) REFERENCES shipments (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE scan_events
    ADD COLUMN article_id INT UNSIGNED NULL AFTER profile_id,
    ADD CONSTRAINT fk_scan_article FOREIGN KEY (article_id) REFERENCES articles (id) ON DELETE SET NULL;

-- Acceso del cliente por enlace enviado al correo (sin contraseñas). Solo se guarda el hash.
CREATE TABLE customer_access_tokens (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id  INT UNSIGNED NOT NULL,
    token_hash   CHAR(64) NOT NULL,
    expires_at   DATETIME NOT NULL,
    used_at      DATETIME NULL,
    created_ip   VARCHAR(45) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cat_hash (token_hash),
    KEY ix_cat_customer (customer_id, created_at),
    CONSTRAINT fk_cat_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Variables nuevas en plantillas: {{url_cuenta}} {{enlace_acceso}} {{guia}} {{articulos}}
INSERT INTO notification_templates (code, channel, subject, body) VALUES
 ('account_access','email','Tu acceso a tu cuenta CERCA',
  'Hola {{nombre}},\n\nEntra a tu cuenta CERCA con este enlace (es personal y caduca en {{caduca}}):\n\n{{enlace_acceso}}\n\nDesde tu cuenta puedes ver tus fichas, tus paquetes y pagos, elegir tus artículos y confirmar la dirección de envío.\n\nSi no lo solicitaste, ignora este mensaje.'),
 ('shipment_sent','email','Enviamos tu pedido de CERCA',
  'Hola {{nombre}},\n\nTu pedido salió hacia: {{direccion}}\n\nArtículos: {{articulos}}\nTransporte: {{transporte}}\nGuía de seguimiento: {{guia}}\n\nCuando lo recibas, acerca el teléfono al artículo para abrir la ficha.'),
 ('shipment_sent','whatsapp',NULL,
  '📦 {{nombre}}, tu pedido de CERCA ya salió.\nArtículos: {{articulos}}\nTransporte: {{transporte}} · Guía: {{guia}}\nDestino: {{direccion}}');

INSERT INTO site_content (content_key, title, body) VALUES
 ('articles_intro','Registro · artículos (introducción)','Elige cómo quieres llevar la ficha. Todos los artículos se fabrican con impresión 3D e incluyen un tag NFC que abre la ficha al acercar el teléfono. Puedes elegir más de uno por ficha.'),
 ('shipping_note','Registro · envío (nota)','Indica la dirección donde recibirás los artículos. Te avisaremos con la guía de seguimiento cuando salgan.'),
 ('account_welcome','Cuenta · bienvenida','Aquí ves tus fichas, tus paquetes y pagos, y el estado de tus artículos y envíos.');
