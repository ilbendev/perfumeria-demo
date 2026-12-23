#!/usr/bin/env bash
# Instala WordPress y carga la tienda. Se puede ejecutar varias veces.
set -euo pipefail
cd /var/www/html

until [ -f wp-config.php ]; do sleep 2; done

if ! wp core is-installed; then
	wp core install --url="http://localhost:${WP_PORT}" --title="Perfumería Brisa del Puerto" \
		--admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" \
		--admin_email="$WP_ADMIN_EMAIL" --skip-email
fi

wp language core install es_ES --activate
# El tema va antes que WooCommerce: justo después de activarlo, alguna orden no hace nada.
[ -f wp-content/themes/storefront/style.css ] || wp theme install storefront --force
[ -f wp-content/themes/storefront/style.css ] || { echo "No se ha podido instalar Storefront" >&2; exit 1; }
wp language theme install storefront es_ES
wp theme activate perfumeria
wp plugin is-installed woocommerce || wp plugin install woocommerce
wp plugin activate woocommerce
wp language plugin install woocommerce es_ES
# La primera orden después de esto puede terminar sin hacer nada y sin dar error.
wp option get siteurl >/dev/null
for intento in 1 2 3; do
	wp plugin activate pedidos-whatsapp
	wp plugin is-active pedidos-whatsapp && break
done
wp eval-file /scripts/datos.php
wp option update pw_telefono_tienda "$SHOP_WHATSAPP"
wp rewrite structure '/%postname%/'
wp rewrite flush
# Comprobación final: que no se haya saltado ningún paso.
[ "$(wp option get stylesheet)" = perfumeria ] || { echo "El tema no está activo" >&2; exit 1; }
wp plugin is-active woocommerce && wp plugin is-active pedidos-whatsapp || { echo "Falta activar un plugin" >&2; exit 1; }
echo "Tienda lista en http://localhost:${WP_PORT}"
