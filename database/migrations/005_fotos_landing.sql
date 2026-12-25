-- 005 · Fotos reales de la landing (subidas desde el admin, guardadas en la BD, sin metadatos).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS landing_photos (
    slot        VARCHAR(20) NOT NULL,
    image_mime  VARCHAR(40) NOT NULL,
    image_data  MEDIUMBLOB NOT NULL,
    alt_text    VARCHAR(200) NOT NULL DEFAULT '',
    caption     VARCHAR(160) NOT NULL DEFAULT '',
    consent_ok  TINYINT(1) NOT NULL DEFAULT 0,        -- el administrador confirma que tiene autorización de la persona/tutor
    updated_by  INT UNSIGNED NULL,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (slot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
