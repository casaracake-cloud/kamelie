# Acceso, roles y permisos

La identidad (`identities`) autentica a una persona. El usuario operativo
(`users`) determina su empresa activa y su rol. Ninguna API de operación acepta
la empresa desde el navegador: la obtiene del usuario operativo autenticado.

Los roles son configurables por empresa y se componen de permisos. Al crear una
empresa se generan los siguientes roles iniciales, que el administrador puede
editar:

- Admin: todos los permisos de la empresa.
- Cajera: POS, caja, recepción de stock, clientes, fidelización, asistencia y
  checklist propio.
- Pastelera: insumos, inventario de producción, recetas, órdenes de producción,
  asistencia y checklist propio.
- Vendedora: POS, clientes, fidelización, asistencia y checklist propio.

Los permisos no están ligados a un cargo en el código. El middleware
`permission` consulta los permisos asignados al rol antes de permitir cada ruta.

Para una base existente, ejecutar primero `php artisan db:seed --class=PermissionSeeder`
y después `php artisan kamelie:provision-default-roles` desde `backend/`.
