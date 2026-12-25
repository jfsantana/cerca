---
description: Prueba el flujo completo contra http://localhost/cerca con curl y limpia los datos de prueba
---
Usa cookies de sesión y el token CSRF (`name="_csrf"`) de cada formulario. En este orden:
1. `php -l` sobre los `.php` modificados.
2. Landing 200; `/f/<token inexistente>` 404; `/.env` y `/src/Db.php` 403.
3. Login admin (credenciales que te dé el usuario) y que cada `admin/index.php?m=…` responda 200 sin "Fatal/Warning".
4. Fijar un precio de prueba en el plan, registrar una ficha en `registro.php`, confirmar el pago en `m=payments`,
   abrir `/f/<token>` (200) y `/f/<token>/contacto/1.vcf`, y revisar la tabla `notifications`.
5. Simular vencimiento (`UPDATE subscriptions SET ends_at=…`) + `php bin/cron.php` y comprobar gracia/suspensión.
6. **Limpiar SOLO lo creado por la prueba** (clientes `@example.com`, unidades con notas `TEST`, entradas de `audit_log` propias). La BD tiene datos reales del dueño: nunca `DELETE` sin `WHERE`, y revisa con `SELECT` antes. Si cambias el precio de un plan para probar, restaura el valor exacto anterior.
Notas Windows: `mysql -N` devuelve `\r` (usar `tr -d '\r\n'`); curl en Git Bash envía tildes en cp1252 y se truncan (artefacto de la prueba).
