# DRRHH

Al empezar una sesión, lee `AI_CONTEXT.md` (notas de traspaso entre IAs: decisiones, gotchas, pendientes).

Trabajan 2 personas, cada una con su propia IA (las memorias personales de Claude NO se comparten: lo que
el otro deba saber va en este archivo o en `AI_CONTEXT.md`). `git pull` antes de empezar; la entrada de
`AI_CONTEXT.md` se sube en el mismo commit que el trabajo que describe; si choca en un merge, conservar ambas.

Ambientes (confirmar siempre en cuál se está antes de comparar o escribir datos):
- **Desarrollo: 192.168.60.117.** Legacy en `http://192.168.60.117/RH`, DRRHH en `:8009`; ambos usan la
  misma BD `gpoascen_rh` en `localhost` de ese servidor. Aquí se prueba.
- **Producción: 192.168.60.142.** Legacy + DRRHH con su PROPIA BD (otros empleados). Nunca probar ni escribir ahí.
- Cada instalación del DRRHH necesita `LEGACY_URL` y `LEGACY_PATH` en su `.env` (+ `php artisan config:clear`):
  `config/legacy.php` trae por defecto las rutas del .117, y sin ellas producción muestra fotos/archivos de desarrollo.

Regla principal (BD compartida): legacy y DRRHH usan la MISMA BD al mismo tiempo. DRRHH debe escribir
exactamente lo que escribe el legacy (mismas tablas, formatos, textos de historial y rutas/carpetas de
archivos) para que cada app lea lo que guardó la otra. Desviarse solo si el legacy corrompe datos o por
seguridad, y documentarlo en AI_CONTEXT.md. Antes de cambiar cómo se guarda algo, revisar cómo lo lee el legacy.

Permisos: el acceso a cada módulo sale de la pivote `permission_role` (roles ↔ `permissions`), se edita en
`/roles` y el catálogo está en `config/permissions.php` (permiso nuevo = clave ahí + `PermissionsSeeder`).
Rutas con `can:modules.<clave>`, vistas con `@can`, menú con `data-perm`. No uses `role:`, ni
`in_array(auth()->user()->Rol, [...])`, ni leas la columna JSON `roles.permissions` (solo respaldo, se borrará).
Detalle en `docs/PLAN_ROLES.md` y `docs/PLAN_PERMISOS_TABLAS.md`.
