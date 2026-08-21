# Despliegue de Kamelie en DigitalOcean

Esta guía publica Kamelie en un **Droplet** usando Docker Compose. Mantiene PostgreSQL,
Redis, Nginx, PHP-FPM, workers y scheduler en una red privada. Caddy es el único
servicio público y obtiene/renueva HTTPS automáticamente cuando el dominio apunta al
Droplet.

## Antes de empezar

1. Crear un repositorio privado en GitHub o GitLab y subir el proyecto con un commit.
2. Tener un dominio y configurar un registro `A` hacia la IP pública del Droplet.
3. Crear un Droplet Ubuntu LTS con al menos 2 GB RAM para el primer uso. Para más
   concurrencia o imágenes de productos se recomienda 4 GB RAM.
4. Agregar únicamente la llave SSH de los administradores. No usar contraseña SSH.
5. En DigitalOcean crear un Cloud Firewall:
   - TCP `80` y `443` desde cualquier origen.
   - TCP `22` solo desde la IP de administración.
   - No abrir `5432`, `6379`, `9000`, `1025` ni `8025`.
6. Activar backups automáticos del Droplet. Los respaldos del proveedor no sustituyen
   los respaldos lógicos de PostgreSQL incluidos en este proyecto.

## Preparar el servidor

En el Droplet, instalar Docker Engine y el plugin Docker Compose según la guía oficial
del sistema operativo. Luego clonar el repositorio en una carpeta que no sea pública:

```bash
git clone <URL-DEL-REPOSITORIO> kamelie
cd kamelie
```

Crear el archivo de secretos del servidor. Nunca subir este archivo al repositorio:

```bash
cp .env.production.example .env.production
chmod 600 .env.production
```

Editar `.env.production` y completar como mínimo:

- `DOMAIN` con el dominio real, sin `https://`.
- `CADDY_EMAIL` con un correo para avisos de certificados.
- `POSTGRES_PASSWORD` y `DB_PASSWORD` con el mismo secreto largo y aleatorio.
- `APP_URL` con `https://` y el dominio real.
- `APP_KEY` generado con un contenedor temporal:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml run --rm app php artisan key:generate --show
```

Copiar el valor completo `base64:...` en `APP_KEY`. Confirmar que `APP_ENV=production`
y `APP_DEBUG=false`.

## Publicar

Validar primero el archivo de Compose sin iniciar nada:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml config -q
```

Construir y arrancar los servicios:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml up -d --build
```

Verificar el estado:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml ps
docker compose --env-file .env.production -f docker-compose.production.yml logs --tail=100 app
```

La primera publicación aplica migraciones, genera cachés de Laravel y compila el
frontend dentro de la imagen. Al estar el dominio propagado, Caddy emite el certificado
TLS. Comprobar `https://<DOMINIO>/up` y luego iniciar sesión en la aplicación.

## Actualizar una versión

```bash
git pull --ff-only
docker compose --env-file .env.production -f docker-compose.production.yml up -d --build
docker compose --env-file .env.production -f docker-compose.production.yml ps
```

Antes de una actualización con cambios de base de datos, crear un respaldo manual.

## Respaldos y restauración

El servicio `backup` guarda un dump de PostgreSQL al iniciar y cada 24 horas por defecto.
Conservará 14 días; ambos valores se cambian con `BACKUP_INTERVAL_SECONDS` y
`BACKUP_RETENTION_DAYS` en `.env.production`.

Crear un respaldo manual:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml exec -T pgsql sh -lc 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' > kamelie-manual.dump
```

Para una restauración, poner primero la aplicación en mantenimiento y restaurar solo
un archivo que haya sido probado en un entorno de prueba:

```bash
docker compose --env-file .env.production -f docker-compose.production.yml exec app php artisan down
docker compose --env-file .env.production -f docker-compose.production.yml exec -T pgsql sh -lc 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists' < kamelie-manual.dump
docker compose --env-file .env.production -f docker-compose.production.yml exec app php artisan up
```

Copiar periódicamente los dumps fuera del Droplet a un almacenamiento protegido. Para
mayor disponibilidad, migrar PostgreSQL a DigitalOcean Managed Databases y restringir
su acceso únicamente al Droplet.

## Operación segura

- Mantener el sistema operativo y las imágenes actualizados.
- Revisar `docker compose ... logs` tras cada publicación.
- No ejecutar `docker compose down -v` en producción: elimina volúmenes y datos.
- No exponer PostgreSQL, Redis ni Mailpit al exterior.
- Mantener `APP_DEBUG=false` y las cookies de sesión seguras.
- Probar restauraciones de respaldo antes de necesitarlas.
