# Perfumería Brisa del Puerto

Tienda de demostración de una perfumería de Puerto de Mazarrón, hecha con WordPress y WooCommerce, con un plugin propio para recibir pedidos y avisar por WhatsApp. La tienda, las marcas y los pedidos son ficticios.

![Portada](docs/capturas/portada.png)

## Qué incluye

- Tienda con 12 productos inventados con imágenes propias, 4 categorías, control de stock y páginas básicas.
- Tema hijo de Storefront, adaptable a móvil, con meta descripciones.
- Plugin `pedidos-whatsapp`:
  - Crea su propia tabla en MySQL al activarse.
  - Formulario de pedido con el shortcode `[pedido_whatsapp]`, validado y enviado con JavaScript (también funciona sin él).
  - Guarda el pedido y prepara el mensaje de WhatsApp.
  - Panel de administración con los estados pendiente, confirmado y cancelado.
- Instalación automática con Docker y pruebas de extremo a extremo.

**Tecnologías:** WordPress, WooCommerce, PHP, MySQL, JavaScript, CSS y Docker.

## Capturas

| Tienda | Formulario de pedido |
|---|---|
| ![Tienda](docs/capturas/tienda.png) | ![Pedido](docs/capturas/pedido.png) |

| Panel de pedidos | Móvil |
|---|---|
| ![Panel](docs/capturas/panel.png) | <img src="docs/capturas/movil.png" alt="Vista móvil" width="200"> |

## Instalación

Necesitas Docker con Compose.

1. Copia `.env.example` como `.env` y cambia las claves.
2. Arranca los contenedores:

   ```bash
   docker compose up -d
   ```

3. Instala WordPress y carga la tienda:

   ```bash
   docker compose run --rm cli sh -c "bash /scripts/instalar.sh"
   ```

La tienda queda en http://localhost:8080 y el panel en http://localhost:8080/wp-admin, con el usuario y la clave de `.env`.

Para parar: `docker compose down`. Para borrar también los datos: `docker compose down -v`.

## Imágenes

Las fotos de producto y la portada son dibujos propios. Se regeneran con `node scripts/generar-imagenes.mjs` (necesita Edge o Chrome).

## Pruebas

```bash
bash tests/smoke.sh
```

En Windows hay que ejecutarlo desde Git Bash.

Comprueban el alta de un pedido, el rechazo de datos no válidos, el nonce, los permisos y el escapado en el panel.

## Seguridad

- Nonce en el formulario y en las acciones del panel.
- Saneado de las entradas y escapado de las salidas.
- Consultas preparadas con `$wpdb`.
- El panel solo es accesible con permisos de administrador.
- El precio se calcula en el servidor a partir del catálogo.
- Campo trampa contra envíos automáticos.

## Limitaciones

- El aviso es un enlace `wa.me`: el cliente tiene que pulsar enviar. El envío automático requiere la API de WhatsApp Business.
- Confirmar un pedido no descuenta stock.
- Cada pedido admite un solo producto.
- Es un entorno local de demostración, no preparado para producción.
