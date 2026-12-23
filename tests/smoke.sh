#!/usr/bin/env bash
# Pruebas de extremo a extremo contra la tienda local. Uso: bash tests/smoke.sh
set -uo pipefail
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a
BASE="http://localhost:${WP_PORT}"
TMP=$(mktemp -d)
FALLOS=0

sql() { docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -N -uwordpress wordpress' <<<"$1"; }
comprobar() { if eval "$2"; then echo "OK    $1"; else echo "FALLO $1"; FALLOS=$((FALLOS+1)); fi; }
limpiar() { sql "DELETE l FROM wp_pw_pedido_lineas l JOIN wp_pw_pedidos p ON p.id=l.pedido_id WHERE p.nombre LIKE 'PRUEBA%'; DELETE FROM wp_pw_pedidos WHERE nombre LIKE 'PRUEBA%';"; rm -rf "$TMP"; }
trap limpiar EXIT

J="$TMP/cliente"
AJAX="$BASE/wp-admin/admin-ajax.php"
PORTADA=$(curl -s -c "$J" -b "$J" "$BASE/")
NC=$(grep -o 'var perfumeria = {[^}]*}' <<<"$PORTADA" | grep -o '"nonce":"[a-f0-9]*"' | cut -d'"' -f4)
IDS=($(grep -o 'data-anadir="[0-9]*"' <<<"$PORTADA" | tr -dc '0-9\n' | awk '!v[$0]++' | head -2))
comprobar "la tienda usa el tema propio" 'grep -q "wp-content/themes/perfumeria/" <<<"$PORTADA"'
comprobar "la portada ofrece añadir al carrito" '[ -n "$NC" ] && [ "${#IDS[@]}" = 2 ]'

carrito() { curl -s -o "$TMP/r" -w '%{http_code}' -c "$J" -b "$J" "$AJAX" -d action=pw_carrito "$@"; }
C=$(carrito -d operacion=anadir -d nonce=malo -d producto_id=${IDS[0]}); comprobar "carrito: nonce falso rechazado" '[ "$C" = 403 ]'
C=$(carrito -d operacion=anadir -d nonce=$NC -d producto_id=${IDS[0]} -d cantidad=999); comprobar "carrito: cantidad excesiva rechazada" '[ "$C" = 400 ]'

pedido_nuevo() { # nombre telefono [nonce]
	curl -s -o "$TMP/r" -w '%{http_code}' -c "$J" -b "$J" "$AJAX" --data-urlencode action=pw_pedido \
		--data-urlencode "pw_nonce=${3:-$NONCE}" --data-urlencode "nombre=$1" --data-urlencode "telefono=$2" --data-urlencode privacidad=1
}
llenar() { carrito -d operacion=anadir -d nonce=$NC -d producto_id=${IDS[0]} -d cantidad=2 >/dev/null; carrito -d operacion=anadir -d nonce=$NC -d producto_id=${IDS[1]} -d cantidad=1 >/dev/null; }
leer_nonce() { PAGINA=$(curl -s -c "$J" -b "$J" "$BASE/pedido/"); NONCE=$(grep -o 'name="pw_nonce" value="[a-f0-9]*"' <<<"$PAGINA" | grep -o '[a-f0-9]*"$' | tr -d '"'); }

llenar; leer_nonce
comprobar "el formulario resume el carrito" '[ -n "$NONCE" ] && grep -q "pw-resumen" <<<"$PAGINA"'
C=$(pedido_nuevo "PRUEBA nonce" 600111222 malo); comprobar "nonce falso rechazado" '[ "$C" = 403 ]'
C=$(pedido_nuevo "PRUEBA tel" 12); comprobar "teléfono inválido rechazado" '[ "$C" = 400 ]'
C=$(pedido_nuevo "PRUEBA Ana" "600 111 222")
comprobar "pedido válido aceptado" '[ "$C" = 200 ] && grep -q "wa.me" "$TMP/r"'
ID=$(sql "SELECT id FROM wp_pw_pedidos WHERE nombre='PRUEBA Ana';")
comprobar "se guardan las dos líneas" '[ "$(sql "SELECT CONCAT(COUNT(*), \" \", SUM(cantidad)) FROM wp_pw_pedido_lineas WHERE pedido_id=$ID;")" = "2 3" ]'
comprobar "el total coincide con las líneas" '[ "$(sql "SELECT total = (SELECT SUM(precio*cantidad) FROM wp_pw_pedido_lineas WHERE pedido_id=$ID) FROM wp_pw_pedidos WHERE id=$ID;")" = 1 ]'
C=$(pedido_nuevo "PRUEBA vacio" 600111222); comprobar "el carrito se vacía y no admite pedidos vacíos" '[ "$C" = 400 ] && grep -q "vac" "$TMP/r"'
llenar; C=$(pedido_nuevo "PRUEBA <script>alert(1)</script>" 600111222)
comprobar "las etiquetas se eliminan al guardar" '[ "$C" = 200 ] && [ "$(sql "SELECT COUNT(*) FROM wp_pw_pedidos WHERE nombre LIKE \"%<script>%\";")" = 0 ]'

# Camino sin JavaScript: enlace para añadir y envío normal del formulario.
curl -s -o /dev/null -c "$J" -b "$J" "$BASE/carrito/?add-to-cart=${IDS[0]}"; leer_nonce
FINAL=$(curl -s -c "$J" -b "$J" "$BASE/pedido/" -d action=pw_pedido -d "pw_nonce=$NONCE" -d "nombre=PRUEBA+sinjs" -d telefono=600111222 -d privacidad=1)
comprobar "pedido sin JavaScript" 'grep -q "href=\"https://wa.me/" <<<"$FINAL"'
TIENDA=$(curl -s "$BASE/tienda/")
comprobar "la tienda tiene su meta descripción" 'grep -q "name=\"description\" content=\"Perfumes, cosmética y regalos disponibles" <<<"$TIENDA"'

# Se fuerza HTML en la base de datos para comprobar que el panel lo escapa.
sql "UPDATE wp_pw_pedidos SET notas='<script>alert(2)</script>' WHERE id=$ID;"

curl -s -o /dev/null -c "$TMP/c" -b "wordpress_test_cookie=WP+Cookie+check" "$BASE/wp-login.php" \
	--data-urlencode "log=$WP_ADMIN_USER" --data-urlencode "pwd=$WP_ADMIN_PASSWORD" --data-urlencode testcookie=1
PANEL=$(curl -s -b "$TMP/c" "$BASE/wp-admin/admin.php?page=pw-pedidos")
comprobar "el panel lista el pedido" 'grep -q "PRUEBA Ana" <<<"$PANEL"'
comprobar "el panel escapa el HTML" '! grep -q "<script>alert(2)" <<<"$PANEL" && grep -q "&lt;script&gt;alert(2)" <<<"$PANEL"'

TOKEN=$(grep -A1 "name=\"id\" value=\"$ID\"" <<<"$PANEL" | grep -o 'name="_wpnonce" value="[a-f0-9]*"' | grep -o '[a-f0-9]*"$' | tr -d '"')
estado() { curl -s -o /dev/null -w '%{http_code}' "$@" "$BASE/wp-admin/admin-post.php" -d action=pw_estado -d "id=$ID" -d estado=confirmado "${EXTRA[@]}"; }
actual() { sql "SELECT estado FROM wp_pw_pedidos WHERE id=$ID;"; }
EXTRA=(-d _wpnonce=malo); estado -b "$TMP/c" >/dev/null; comprobar "cambio sin nonce válido rechazado" '[ "$(actual)" = pendiente ]'
EXTRA=(-d "_wpnonce=$TOKEN"); estado >/dev/null;         comprobar "cambio sin sesión rechazado" '[ "$(actual)" = pendiente ]'
estado -b "$TMP/c" >/dev/null;                           comprobar "el administrador confirma el pedido" '[ "$(actual)" = confirmado ]'

echo "Fallos: $FALLOS"
exit "$((FALLOS > 0))"
