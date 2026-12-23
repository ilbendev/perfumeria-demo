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
limpiar() { sql "DELETE FROM wp_pw_pedidos WHERE nombre LIKE 'PRUEBA%';"; rm -rf "$TMP"; }
trap limpiar EXIT

PAGINA=$(curl -s "$BASE/pedido/")
NONCE=$(grep -o 'name="pw_nonce" value="[a-f0-9]*"' <<<"$PAGINA" | grep -o '[a-f0-9]*"$' | tr -d '"')
PRODUCTO=$(grep -o '<option value="[0-9][0-9]*"' <<<"$PAGINA" | head -1 | tr -dc '0-9')
comprobar "el formulario se muestra" '[ -n "$NONCE" ] && [ -n "$PRODUCTO" ]'

comprobar "la tienda usa el tema propio" 'grep -q "wp-content/themes/perfumeria/" <<<"$PAGINA"'

enviar() { # nonce nombre telefono cantidad
	curl -s -o "$TMP/r" -w '%{http_code}' "$BASE/wp-admin/admin-ajax.php" \
		--data-urlencode action=pw_pedido --data-urlencode "pw_nonce=$1" --data-urlencode "nombre=$2" \
		--data-urlencode "telefono=$3" --data-urlencode "producto_id=$PRODUCTO" \
		--data-urlencode "cantidad=$4" --data-urlencode privacidad=1
}

C=$(enviar "$NONCE" "PRUEBA Ana" "600 111 222" 2)
comprobar "pedido válido aceptado" '[ "$C" = 200 ] && grep -q "wa.me" "$TMP/r"'
comprobar "fila guardada como pendiente" '[ "$(sql "SELECT CONCAT(telefono, \" \", cantidad, \" \", estado) FROM wp_pw_pedidos WHERE nombre=\"PRUEBA Ana\";")" = "34600111222 2 pendiente" ]'
C=$(enviar malo "PRUEBA nonce" 600111222 1); comprobar "nonce falso rechazado" '[ "$C" = 403 ]'
C=$(enviar "$NONCE" "PRUEBA tel" 12 1);      comprobar "teléfono inválido rechazado" '[ "$C" = 400 ]'
C=$(enviar "$NONCE" "PRUEBA cant" 600111222 999); comprobar "cantidad excesiva rechazada" '[ "$C" = 400 ]'
C=$(enviar "$NONCE" "PRUEBA <script>alert(1)</script>" 600111222 1)
comprobar "las etiquetas se eliminan al guardar" '[ "$(sql "SELECT COUNT(*) FROM wp_pw_pedidos WHERE nombre LIKE \"%<script>%\";")" = 0 ]'

# Camino sin JavaScript: envío normal y redirección de vuelta al formulario.
FINAL=$(curl -s -L "$BASE/wp-admin/admin-post.php" --data-urlencode action=pw_pedido --data-urlencode "pw_nonce=$NONCE" \
	-d _wp_http_referer=%2Fpedido%2F --data-urlencode "nombre=PRUEBA sinjs" --data-urlencode telefono=600111222 \
	--data-urlencode "producto_id=$PRODUCTO" --data-urlencode cantidad=1 --data-urlencode privacidad=1)
comprobar "pedido sin JavaScript" 'grep -q "href=\"https://wa.me/" <<<"$FINAL"'
comprobar "la tienda tiene su meta descripción" 'curl -s "$BASE/tienda/" | grep -q "name=\"description\" content=\"Perfumes, cosmética y regalos disponibles"'

# Se fuerza HTML en la base de datos para comprobar que el panel lo escapa.
sql "UPDATE wp_pw_pedidos SET notas='<script>alert(2)</script>' WHERE nombre='PRUEBA Ana';"
ID=$(sql "SELECT id FROM wp_pw_pedidos WHERE nombre='PRUEBA Ana';")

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
