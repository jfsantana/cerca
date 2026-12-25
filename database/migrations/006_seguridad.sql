-- 006 · Seguridad: límites de intentos en BD y huellas (hash) de IP en datos de clientes.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS rate_limits (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket      VARCHAR(40) NOT NULL,
    k           CHAR(64) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_rl (bucket, k, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE customers MODIFY consent_ip VARCHAR(64) NULL;

ALTER TABLE customer_access_tokens MODIFY created_ip VARCHAR(64) NULL;
