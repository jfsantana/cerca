-- =====================================================================
-- cerca. · Fichas de ayuda NFC para personas con condiciones especiales
-- Esquema MySQL (9.x / 8.x) · utf8mb4
-- Cubre todos los campos del prototipo (prototype/profile.php) y agrega:
-- administración, planes anuales, suscripciones, pagos, notificaciones y CMS.
-- Idempotente: se puede ejecutar varias veces (CREATE TABLE IF NOT EXISTS).
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. ADMINISTRACIÓN
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username        VARCHAR(40)  NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    full_name       VARCHAR(120) NOT NULL,
    email           VARCHAR(160) NULL,
    role            ENUM('superadmin','admin','editor','cobranza') NOT NULL DEFAULT 'editor',
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until    DATETIME NULL,
    last_login_at   DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id    INT UNSIGNED NULL,
    action      VARCHAR(60)  NOT NULL,          -- p.ej. plan.update, payment.confirm
    entity      VARCHAR(40)  NULL,
    entity_id   INT UNSIGNED NULL,
    detail      TEXT NULL,
    ip          VARCHAR(45)  NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_audit_entity (entity, entity_id),
    KEY ix_audit_created (created_at),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES admin_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. CLIENTES (responsable que contrata y paga; recibe cobros y avisos)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS customers (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name          VARCHAR(140) NOT NULL,
    email              VARCHAR(160) NOT NULL,
    phone              VARCHAR(20)  NOT NULL,            -- formato internacional +58412...
    whatsapp           VARCHAR(20)  NULL,                -- si es distinto al teléfono
    id_document        VARCHAR(30)  NULL,                -- cédula / RIF / pasaporte
    country            VARCHAR(60)  NULL DEFAULT 'Venezuela',
    city               VARCHAR(80)  NULL,
    billing_name       VARCHAR(140) NULL,                -- datos de facturación
    billing_document   VARCHAR(30)  NULL,
    billing_address    VARCHAR(255) NULL,
    preferred_channel  ENUM('email','whatsapp','sms') NOT NULL DEFAULT 'whatsapp',
    notify_billing     TINYINT(1) NOT NULL DEFAULT 1,    -- cobros, vencimientos, recibos
    notify_scan        TINYINT(1) NOT NULL DEFAULT 1,    -- aviso cuando escanean la ficha
    notify_news        TINYINT(1) NOT NULL DEFAULT 0,    -- novedades del servicio
    consent_at         DATETIME NULL,                    -- aceptó términos y privacidad
    consent_ip         VARCHAR(45) NULL,
    status             ENUM('active','blocked') NOT NULL DEFAULT 'active',
    notes              TEXT NULL,                        -- notas internas
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_email (email),
    KEY ix_customer_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. CATÁLOGOS EDITABLES DESDE EL ADMIN
-- ---------------------------------------------------------------------
-- Condiciones especiales ("Soy Autista", "Soy Sordo", ...) -> etiquetas del hero
CREATE TABLE IF NOT EXISTS condition_types (
    id          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    label       VARCHAR(60) NOT NULL,        -- texto que se muestra: "Soy Autista"
    symbol      VARCHAR(8)  NOT NULL DEFAULT '∞',
    sort_order  SMALLINT NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_condition_label (label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Campos de "Información importante" (Alergias, Medicación, ...)
CREATE TABLE IF NOT EXISTS medical_fields (
    id          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    label       VARCHAR(80) NOT NULL,
    help_text   VARCHAR(200) NULL,
    sort_order  SMALLINT NOT NULL DEFAULT 0,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_medical_label (label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. FICHAS (una por persona; equivale a profile.php del prototipo)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS profiles (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id      INT UNSIGNED NOT NULL,
    public_token     CHAR(32) NOT NULL,               -- va en la URL/NFC: /f/<token>; no adivinable
    nfc_uid          VARCHAR(40) NULL,                -- UID del tag físico (opcional)
    full_name        VARCHAR(160) NOT NULL,           -- 'name'
    short_name       VARCHAR(60)  NOT NULL,           -- 'short_name'
    initials         VARCHAR(4)   NOT NULL,           -- 'initials'
    birth_date       DATE NULL,
    comfort          TEXT NULL,                       -- 'comfort': "Lo que me ayuda a mí"
    emergency_phone  VARCHAR(20) NULL,                -- 'emergency_phone' local
    reviewed_at      DATE NULL,                       -- 'reviewed_at': revisión familiar
    status           ENUM('draft','pending_review','active','suspended','expired') NOT NULL DEFAULT 'draft',
    is_demo          TINYINT(1) NOT NULL DEFAULT 0,   -- 'demo'
    view_count       INT UNSIGNED NOT NULL DEFAULT 0,
    last_viewed_at   DATETIME NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_profile_token (public_token),
    KEY ix_profile_customer (customer_id),
    KEY ix_profile_status (status),
    CONSTRAINT fk_profile_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_conditions (
    profile_id    INT UNSIGNED NOT NULL,
    condition_id  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (profile_id, condition_id),
    CONSTRAINT fk_pc_profile   FOREIGN KEY (profile_id)   REFERENCES profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_pc_condition FOREIGN KEY (condition_id) REFERENCES condition_types (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contactos de familia que se muestran en la ficha, en orden de llamada.
-- Vacío en un campo médico = "Pendiente de confirmar" (nunca "sin alergias").
CREATE TABLE IF NOT EXISTS profile_contacts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    profile_id    INT UNSIGNED NOT NULL,
    position      TINYINT UNSIGNED NOT NULL DEFAULT 1,   -- 1 = principal
    name          VARCHAR(120) NOT NULL,
    relationship  VARCHAR(40)  NOT NULL,                 -- mamá, papá, tía...
    phone         VARCHAR(20)  NOT NULL,                 -- +584122852922
    phone_display VARCHAR(30)  NOT NULL,                 -- +58 412 285 2922
    email         VARCHAR(160) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_contact_pos (profile_id, position),
    CONSTRAINT fk_contact_profile FOREIGN KEY (profile_id) REFERENCES profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_medical (
    profile_id  INT UNSIGNED NOT NULL,
    field_id    SMALLINT UNSIGNED NOT NULL,
    value       TEXT NOT NULL,
    PRIMARY KEY (profile_id, field_id),
    CONSTRAINT fk_pm_profile FOREIGN KEY (profile_id) REFERENCES profiles (id) ON DELETE CASCADE,
    CONSTRAINT fk_pm_field   FOREIGN KEY (field_id)   REFERENCES medical_fields (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Escaneos/visitas a la ficha. No se guarda la IP en claro, solo un hash.
CREATE TABLE IF NOT EXISTS scan_events (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    profile_id  INT UNSIGNED NOT NULL,
    ip_hash     CHAR(64) NULL,
    user_agent  VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_scan_profile (profile_id, created_at),
    CONSTRAINT fk_scan_profile FOREIGN KEY (profile_id) REFERENCES profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. PLANES, SUSCRIPCIONES Y PAGOS
-- ---------------------------------------------------------------------
-- Los precios se gestionan desde Admin > Planes. Nada está fijo en el código.
CREATE TABLE IF NOT EXISTS plans (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code           VARCHAR(30)  NOT NULL,
    name           VARCHAR(80)  NOT NULL,
    description    VARCHAR(400) NULL,
    features       TEXT NULL,                          -- una característica por línea
    price          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    currency       CHAR(3) NOT NULL DEFAULT 'USD',
    duration_months TINYINT UNSIGNED NOT NULL DEFAULT 12,
    grace_days     TINYINT UNSIGNED NOT NULL DEFAULT 15,  -- gracia antes de suspender
    max_profiles   TINYINT UNSIGNED NOT NULL DEFAULT 1,
    is_active      TINYINT(1) NOT NULL DEFAULT 1,      -- visible para contratar
    is_featured    TINYINT(1) NOT NULL DEFAULT 0,
    sort_order     SMALLINT NOT NULL DEFAULT 0,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_plan_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historial de cambios de precio (auditable)
CREATE TABLE IF NOT EXISTS plan_price_history (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_id     INT UNSIGNED NOT NULL,
    old_price   DECIMAL(10,2) NULL,
    new_price   DECIMAL(10,2) NOT NULL,
    currency    CHAR(3) NOT NULL,
    changed_by  INT UNSIGNED NULL,
    changed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_pph_plan (plan_id),
    CONSTRAINT fk_pph_plan  FOREIGN KEY (plan_id)    REFERENCES plans (id) ON DELETE CASCADE,
    CONSTRAINT fk_pph_admin FOREIGN KEY (changed_by) REFERENCES admin_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada ficha tiene su suscripción. El precio se congela al contratar.
CREATE TABLE IF NOT EXISTS subscriptions (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id  INT UNSIGNED NOT NULL,
    profile_id   INT UNSIGNED NOT NULL,
    plan_id      INT UNSIGNED NOT NULL,
    price        DECIMAL(10,2) NOT NULL,               -- precio acordado (snapshot)
    currency     CHAR(3) NOT NULL,
    status       ENUM('pending','active','grace','expired','cancelled') NOT NULL DEFAULT 'pending',
    starts_at    DATE NULL,
    ends_at      DATE NULL,
    auto_renew   TINYINT(1) NOT NULL DEFAULT 0,
    cancelled_at DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_sub_customer (customer_id),
    KEY ix_sub_profile (profile_id),
    KEY ix_sub_status_end (status, ends_at),
    CONSTRAINT fk_sub_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
    CONSTRAINT fk_sub_profile  FOREIGN KEY (profile_id)  REFERENCES profiles (id)  ON DELETE CASCADE,
    CONSTRAINT fk_sub_plan     FOREIGN KEY (plan_id)     REFERENCES plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_methods (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(60) NOT NULL,                -- Pago móvil, Zelle, Transferencia...
    instructions  TEXT NULL,                           -- datos para pagar (se muestran/envían al cliente)
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    sort_order    SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subscription_id  INT UNSIGNED NOT NULL,
    customer_id      INT UNSIGNED NOT NULL,
    payment_method_id INT UNSIGNED NULL,
    amount           DECIMAL(10,2) NOT NULL,
    currency         CHAR(3) NOT NULL,
    reference        VARCHAR(80) NULL,                 -- nro. de referencia / comprobante
    status           ENUM('pending','confirmed','rejected','refunded') NOT NULL DEFAULT 'pending',
    due_date         DATE NULL,
    paid_at          DATETIME NULL,
    confirmed_by     INT UNSIGNED NULL,
    notes            VARCHAR(400) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_pay_sub (subscription_id),
    KEY ix_pay_customer (customer_id),
    KEY ix_pay_status (status),
    CONSTRAINT fk_pay_sub      FOREIGN KEY (subscription_id)   REFERENCES subscriptions (id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_customer FOREIGN KEY (customer_id)       REFERENCES customers (id)     ON DELETE CASCADE,
    CONSTRAINT fk_pay_method   FOREIGN KEY (payment_method_id) REFERENCES payment_methods (id) ON DELETE SET NULL,
    CONSTRAINT fk_pay_admin    FOREIGN KEY (confirmed_by)      REFERENCES admin_users (id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. NOTIFICACIONES (plantillas + cola de envío)
-- ---------------------------------------------------------------------
-- Variables en plantillas: {{nombre}} {{ficha}} {{plan}} {{monto}} {{moneda}}
-- {{vence}} {{dias}} {{metodos_pago}} {{url_ficha}}
CREATE TABLE IF NOT EXISTS notification_templates (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code       VARCHAR(40) NOT NULL,                  -- welcome, payment_due, ...
    channel    ENUM('email','whatsapp','sms') NOT NULL,
    subject    VARCHAR(160) NULL,
    body       TEXT NOT NULL,
    is_active  TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tpl (code, channel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id   INT UNSIGNED NULL,
    subscription_id INT UNSIGNED NULL,
    template_code VARCHAR(40) NULL,
    channel       ENUM('email','whatsapp','sms') NOT NULL,
    recipient     VARCHAR(160) NOT NULL,              -- email o teléfono
    subject       VARCHAR(160) NULL,
    body          TEXT NOT NULL,
    status        ENUM('pending','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
    attempts      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    scheduled_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at       DATETIME NULL,
    last_error    VARCHAR(400) NULL,
    created_by    INT UNSIGNED NULL,                  -- NULL = automática
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_notif_queue (status, scheduled_at),
    KEY ix_notif_customer (customer_id),
    -- evita duplicar el mismo aviso automático el mismo día para la misma suscripción
    UNIQUE KEY uq_notif_dedupe (subscription_id, template_code, channel, scheduled_at),
    CONSTRAINT fk_notif_customer FOREIGN KEY (customer_id)     REFERENCES customers (id)     ON DELETE SET NULL,
    CONSTRAINT fk_notif_sub      FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. CONTENIDO (CMS) Y CONFIGURACIÓN
-- ---------------------------------------------------------------------
-- Bloques de texto editables: textos de la landing, guía "Cómo ayudar", legales.
CREATE TABLE IF NOT EXISTS site_content (
    content_key  VARCHAR(60) NOT NULL,
    title        VARCHAR(160) NOT NULL,               -- nombre legible para el admin
    body         MEDIUMTEXT NOT NULL,
    updated_by   INT UNSIGNED NULL,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (content_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key  VARCHAR(60) NOT NULL,
    value        TEXT NULL,
    label        VARCHAR(120) NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
