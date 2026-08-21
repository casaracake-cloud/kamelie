# Kamelie BOS

Plataforma operativa para ventas, inventario, producción, clientes y personal.

## Desarrollo local

```bash
docker compose up -d --build
```

La aplicación queda disponible en `http://localhost`.

## Producción en DigitalOcean

La configuración de producción está en `docker-compose.production.yml`. No se debe
usar el archivo local de Docker Compose para publicar en Internet.

Sigue la guía completa en [docs/deployment-digitalocean.md](docs/deployment-digitalocean.md).

Business Operating System (BOS)
