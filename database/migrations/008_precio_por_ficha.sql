-- Precio por ficha en los planes familiares y datos de proveedor/costo en los artículos.
SET NAMES utf8mb4;
ALTER TABLE plans ADD COLUMN price_per_profile TINYINT(1) NOT NULL DEFAULT 0 AFTER price;
ALTER TABLE article_types ADD COLUMN supplier VARCHAR(80) NULL AFTER swap_price;
ALTER TABLE article_types ADD COLUMN cost DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER supplier;
UPDATE plans SET price = 20.00, price_per_profile = 0, is_active = 1 WHERE code = 'individual';
UPDATE plans SET name = 'Familiar 2 a 4 integrantes', min_profiles = 2, max_profiles = 4, price = 18.00, price_per_profile = 1, is_active = 1 WHERE code = 'familiar_1_4';
UPDATE plans SET name = 'Familiar 5 a 10 integrantes', min_profiles = 5, max_profiles = 10, price = 16.00, price_per_profile = 1, is_active = 1 WHERE code = 'familiar_5_10';
UPDATE plans SET is_active = 0 WHERE code IN ('familiar_11_15', 'familiar_16_20');
UPDATE plans SET name = 'Más de 10 integrantes', min_profiles = 11, max_profiles = 255, price = 0.00, price_per_profile = 0, contact_only = 1, is_active = 1, description = 'Para más de 10 integrantes, contacta al administrador para validar el monto.' WHERE code = 'familiar_mas_20';
