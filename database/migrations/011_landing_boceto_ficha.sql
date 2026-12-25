-- 011 · Landing: boceto de ficha con datos ficticios junto a la galería de personas.
SET NAMES utf8mb4;
INSERT IGNORE INTO site_content (content_key, title, body) VALUES
 ('land_mock_cap','Landing · boceto de ficha · leyenda','Así se ve la ficha que abre quien te encuentra'),
 ('land_mock_head','Landing · boceto de ficha · Nombre|Detalle','Mateo R., 7 años|Niño · condición del espectro autista'),
 ('land_mock_rows','Landing · boceto de ficha · filas (Etiqueta|Valor)','Qué debes saber|Habla poco pero entiende. Se calma con voz suave. Le asustan los ruidos fuertes.\nAlergias|Penicilina\nMedicación|Pendiente de confirmar\nInstrucciones|Háblale despacio y no lo tomes del brazo. Espera con él hasta que llegue su familia.'),
 ('land_mock_contacts','Landing · boceto de ficha · contactos (Relación|Nombre)','Mamá|Laura\nPapá|Andrés'),
 ('land_mock_note','Landing · boceto de ficha · aviso','Ejemplo con datos ficticios. Lo que no se informa aparece como «Pendiente de confirmar», nunca como «sin alergias».');
