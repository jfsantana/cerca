-- 003 · Precios de artículos: artículo base incluido por plan, recargo por cambio y precio de adicionales.
SET NAMES utf8mb4;

ALTER TABLE article_types
    ADD COLUMN price DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER description,        -- precio como unidad ADICIONAL
    ADD COLUMN swap_price DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER price;          -- recargo por pedirlo EN LUGAR del artículo incluido

ALTER TABLE plans
    ADD COLUMN included_type_id SMALLINT UNSIGNED NULL AFTER max_profiles,           -- artículo base que trae el plan
    ADD COLUMN included_qty TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER included_type_id,   -- cuántos por ficha
    ADD CONSTRAINT fk_plan_inc_type FOREIGN KEY (included_type_id) REFERENCES article_types (id) ON DELETE SET NULL;

-- Valor inicial: todos los planes en línea incluyen 1 llavero por ficha (ajustable en Admin > Planes y precios)
UPDATE plans SET included_type_id = (SELECT id FROM article_types WHERE code = 'llavero'), included_qty = 1 WHERE contact_only = 0;

ALTER TABLE article_requests
    ADD COLUMN price DECIMAL(10,2) NULL AFTER status,
    ADD COLUMN price_kind ENUM('included','swap','extra','waived') NULL AFTER price,
    ADD COLUMN payment_id INT UNSIGNED NULL AFTER price_kind,
    ADD CONSTRAINT fk_areq_payment FOREIGN KEY (payment_id) REFERENCES payments (id) ON DELETE SET NULL;

ALTER TABLE payments
    ADD COLUMN kind ENUM('plan','articles') NOT NULL DEFAULT 'plan' AFTER customer_id,
    ADD COLUMN description VARCHAR(200) NULL AFTER kind;

UPDATE notification_templates SET body = CONCAT(body, '\n{{extra_articulos}}') WHERE code = 'welcome';
