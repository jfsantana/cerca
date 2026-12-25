---
description: Instala o reinstala la BD cerca_db y el super admin (pide la clave, no la guarda)
---
1. Confirma con el usuario si quiere reinstalar sobre datos existentes (schema/seed son idempotentes y no borran datos, pero el super admin se reescribe).
2. Pídele la clave del super admin (no la escribas en ningún archivo).
3. Ejecuta: `C:\wamp64\bin\php\php8.2.36\php.exe database/install.php --admin-pass="<clave>"`.
4. Verifica con MySQL que existen las tablas y el usuario (`SELECT username, role FROM admin_users`).
5. Aplica en orden los archivos de `database/migrations/` que falten.
