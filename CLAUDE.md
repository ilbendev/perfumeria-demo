# Perfumería demo (WordPress + WooCommerce)

Tienda de demostración con el plugin propio `pedidos-whatsapp`.

## Arranque
- `docker compose up -d`
- `docker compose run --rm cli sh -c "bash /scripts/instalar.sh"` (instala y carga datos; se puede repetir)
- Web: http://localhost:8080 · Panel: /wp-admin (claves en `.env`)

## Pruebas
- `bash tests/smoke.sh`
- Sintaxis PHP: `docker compose exec wordpress php -l <archivo>`

## Convenciones
- Código propio solo en `wp-content/plugins/pedidos-whatsapp` y `wp-content/themes/perfumeria`.
- Interfaz y comentarios en español.
- Nonce, saneado, escapado, `$wpdb->prepare` y comprobación de permisos.
- Los `.sh` usan fin de línea LF.
- `.env` nunca se sube.
