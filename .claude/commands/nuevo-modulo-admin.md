---
description: Crea un módulo nuevo del panel admin siguiendo las convenciones del proyecto
argument-hint: <nombre-del-modulo> <descripción>
---
Crea el módulo `$ARGUMENTS`:
1. `src/admin/<modulo>.php`: POST arriba (valida, `Db::*` con parámetros, `Auth::audit`, `flash()`, `redirect(admin_url(...))`) y luego `admin_header(título, '<modulo>')` … `admin_footer()`.
2. Registrarlo en `$modules` de `admin/index.php` (roles) y en el menú de `src/admin/layout.php`.
3. Si requiere tablas: migración en `database/migrations/`.
4. Escapar toda salida con `e()`, formularios con `csrf_field()`. Textos en español.
5. `php -l` y probar con curl logueado.
