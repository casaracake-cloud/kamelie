# Contexto del proyecto Kamelie

Última actualización: 2026-08-27.

## Arquitectura

- Backend: Laravel/PHP en `backend/`.
- Frontend: React, TypeScript, Inertia y Vite en `frontend/`.
- Producción: Docker Compose con `docker-compose.production.yml`.
- La instalación observada en DigitalOcean vive en `/opt/kamelie` y usa la imagen `kamelie-app:production`.

## Reglas de trabajo

1. Antes de editar, leer este archivo y revisar `git status` y `git log -5`.
2. No desplegar a DigitalOcean ni alterar datos de producción sin confirmación explícita.
3. Preservar y excluir de commits propios los cambios preexistentes que no pertenezcan a la tarea.
4. Después de cada cambio, actualizar este archivo, verificar el resultado y crear un commit descriptivo.

## Último cambio: subida de fotografías para productos (Catálogo)

- Se modificó la interfaz de `Products/Index.tsx` para usar un campo de subida de archivo (`<input type="file">`) en lugar de un campo de texto URL.
- Se implementó el envío de imágenes usando `FormData` a través de Inertia.js.
- Se modificó `CreateProductRequest` para validar archivos de imagen (`max:4096`).
- Se modificó `ProductController` (métodos `store` y `update`) para guardar las imágenes en el disco `public` de Laravel.
- Se agregó el requerimiento de ejecutar `php artisan storage:link` en producción para que las imágenes sean accesibles.

## Cambios Anteriores: cobro en efectivo del POS

- El POS permite ingresar manualmente el efectivo recibido.
- Incluye monto exacto y accesos rápidos a billetes aplicables de Bs. 10, 20, 50, 100 y 200.
- Calcula el cambio en tiempo real y bloquea pagos insuficientes.
- Evita envíos duplicados mientras el cobro está procesándose.
- El backend valida el efectivo recibido, calcula el cambio y guarda ambos valores en el ticket.
- El historial de ventas muestra el efectivo recibido y el cambio entregado.
- Se corrigieron los textos con codificación dañada visibles en el POS, incluida la sección de fidelización y puntos.
- Se añadió la migración `2026_08_27_000001_add_cash_received_and_change_due_to_pos_tickets.php`.

## Verificación

- `npm run build`: aprobado.
- ESLint dirigido a los componentes modificados del POS: aprobado.
- `git diff --check`: aprobado.
- Se añadieron pruebas de integración para cambio correcto y efectivo insuficiente.
- Las pruebas PHP no se ejecutaron localmente porque PHP no está disponible en el PATH y Docker Desktop está apagado.

## Estado de despliegue

- Se desplegó exitosamente a DigitalOcean el 2026-08-27 la función de "subida de fotografías" para productos.
- Los contenedores `app`, `queue` y `scheduler` fueron reconstruidos tras el despliegue.
- Se ejecutó `php artisan storage:link` (de forma manual o automática por el script de despliegue) para exponer las imágenes cargadas.
- El cambio del POS ha sido desplegado previamente el 2026-08-27.


## Cambios preexistentes fuera de esta tarea

Al preparar el cambio del POS ya existían modificaciones sin confirmar en archivos de Catálogo y en `backend/routes/api.php`. Deben preservarse y no incluirse en el commit del POS.
