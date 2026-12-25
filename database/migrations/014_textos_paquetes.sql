-- 014 · Textos de paquetes alineados con las escalas vigentes (2-4, 5-10, más de 10). Solo cambia lo que aún tiene el texto original.
SET NAMES utf8mb4;
UPDATE plans SET description = 'De 2 a 4 fichas en un solo paquete anual.', features = REPLACE(features, 'Hasta 4 fichas', 'De 2 a 4 fichas') WHERE code = 'familiar_1_4' AND description = 'Hasta 4 fichas en un solo paquete anual.';
UPDATE plans SET features = REPLACE(features, 'Más de 20 fichas', 'Más de 10 fichas') WHERE code = 'familiar_mas_20' AND features LIKE '%Más de 20 fichas%';
