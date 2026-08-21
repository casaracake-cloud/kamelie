# Kamelie BOS - Guía de Configuración Inicial (Sprint 0)

Esta documentación describe cómo levantar el entorno local del proyecto Kamelie mediante Docker. Toda la arquitectura está diseñada para ejecutarse en contenedores (Linux) usando Docker Desktop y WSL 2.

## Requisitos Previos

1. **Docker Desktop** instalado y ejecutándose.
2. **WSL 2** instalado y configurado correctamente en Windows.

## Estructura del Repositorio

- `backend/`: Código fuente de Laravel 12 y el Dominio (Clean Architecture).
- `frontend/`: Código fuente de React, TypeScript, Tailwind e Inertia.
- `docker/`: Archivos Dockerfile y configuraciones para contenedores (PHP-FPM, Nginx).
- `docker-compose.yml`: Archivo principal de orquestación de infraestructura.

## Levantamiento del Entorno

1. Abre tu terminal (PowerShell o Bash) en la raíz del proyecto (`kamelie/`).
2. Ejecuta el siguiente comando para construir las imágenes y encender los servicios:

```bash
docker compose up -d --build
```

Esto levantará los siguientes servicios:
- `web`: Servidor Nginx (Puerto 80).
- `app`: PHP 8.4-FPM.
- `pgsql`: Base de datos PostgreSQL (Puerto 5432).
- `redis`: Servidor de caché y colas (Puerto 6379).
- `mailpit`: Capturador de correos locales (Puertos 1025 y 8025).
- `queue`: Worker de Laravel para procesamiento en segundo plano.
- `scheduler`: Ejecutor de tareas programadas (Cron).

## Configuración de Laravel

Una vez que los contenedores estén corriendo, debes instalar las dependencias e inicializar la base de datos **desde dentro del contenedor PHP**:

```bash
# 1. Instalar dependencias de PHP
docker compose exec app composer install

# 2. Generar key de la aplicación
docker compose exec app php backend/artisan key:generate

# 3. Correr migraciones en PostgreSQL
docker compose exec app php backend/artisan migrate
```

## Compilación del Frontend

Para desarrollar en tiempo real y que Vite procese React/Tailwind, debes correr npm dentro del contenedor de NodeJS (o en tu máquina local si lo prefieres).

```bash
docker run --rm -v "${PWD}/frontend:/app" -w /app node:22-alpine npm run dev
```

## Acceso

- **Aplicación Web**: `http://localhost`
- **Mailpit (Emails)**: `http://localhost:8025`
