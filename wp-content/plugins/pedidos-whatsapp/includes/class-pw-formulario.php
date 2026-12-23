<?php
/**
 * Shortcode [pedido_whatsapp]: resume el carrito, recoge los datos y crea el pedido.
 */

defined( 'ABSPATH' ) || exit;

class PW_Formulario {

	private static $resultado = null;

	public static function iniciar() {
		add_shortcode( 'pedido_whatsapp', array( __CLASS__, 'mostrar' ) );
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefijo ) {
			add_action( $prefijo . 'pw_pedido', array( __CLASS__, 'recibir_ajax' ) );
		}
		// Envío normal, para navegadores sin JavaScript.
		add_action( 'template_redirect', array( __CLASS__, 'recibir' ), 20 );
	}

	public static function mostrar() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return '';
		}
		wp_enqueue_style( 'pw-formulario', plugins_url( 'assets/formulario.css', PW_ARCHIVO ), array(), PW_VERSION );
		wp_enqueue_script( 'pw-formulario', plugins_url( 'assets/formulario.js', PW_ARCHIVO ), array(), PW_VERSION, true );
		wp_localize_script( 'pw-formulario', 'pwDatos', array( 'url' => admin_url( 'admin-ajax.php' ) ) );

		$carrito   = PW_Carrito::contenido();
		$resultado = self::$resultado;

		ob_start();
		?>
		<div class="pw-pedido">
			<div class="pw-resultado<?php echo $resultado && empty( $resultado['enlace'] ) ? ' pw-error' : ''; ?>" role="status" aria-live="polite">
				<?php if ( $resultado ) : ?>
					<p><?php echo esc_html( $resultado['mensaje'] ); ?></p>
					<?php if ( ! empty( $resultado['enlace'] ) ) : ?>
						<p><a class="button" href="<?php echo esc_url( $resultado['enlace'] ); ?>" target="_blank" rel="noopener">Enviar por WhatsApp</a></p>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<?php if ( ! $carrito['articulos'] ) : ?>
				<?php if ( ! $resultado ) : ?>
					<p class="pw-vacio">Tu carrito está vacío. <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver la colección</a></p>
				<?php endif; ?>
			<?php else : ?>
				<div class="pw-columnas">
					<form class="pw-formulario" method="post" action="<?php echo esc_url( PW_Carrito::url_pedido() ); ?>">
						<input type="hidden" name="action" value="pw_pedido">
						<?php wp_nonce_field( 'pw_pedido', 'pw_nonce' ); ?>
						<p>
							<label for="pw-nombre">Nombre</label>
							<input type="text" id="pw-nombre" name="nombre" required maxlength="100" autocomplete="name">
						</p>
						<p>
							<label for="pw-telefono">Teléfono</label>
							<input type="tel" id="pw-telefono" name="telefono" required maxlength="20" autocomplete="tel">
						</p>
						<p>
							<label for="pw-notas">Observaciones (opcional)</label>
							<textarea id="pw-notas" name="notas" rows="3" maxlength="500"></textarea>
						</p>
						<p class="pw-trampa" aria-hidden="true">
							<label for="pw-web">No rellenar</label>
							<input type="text" id="pw-web" name="web" tabindex="-1" autocomplete="off">
						</p>
						<p>
							<label class="pw-casilla"><input type="checkbox" name="privacidad" value="1" required>
								Acepto la <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">política de privacidad</a></label>
						</p>
						<p><button type="submit">Confirmar pedido</button></p>
					</form>
					<aside class="pw-resumen">
						<h2>Tu pedido</h2>
						<ul>
							<?php foreach ( $carrito['articulos'] as $a ) : ?>
								<li>
									<img src="<?php echo esc_url( $a['imagen'] ); ?>" alt="" width="64" height="64">
									<span><?php echo esc_html( $a['cantidad'] . ' x ' . $a['nombre'] ); ?></span>
									<strong><?php echo esc_html( $a['subtotal'] ); ?></strong>
								</li>
							<?php endforeach; ?>
						</ul>
						<p class="pw-total"><span>Total</span><strong><?php echo esc_html( $carrito['total'] ); ?></strong></p>
						<p><a href="<?php echo esc_url( wc_get_cart_url() ); ?>">Modificar el carrito</a></p>
					</aside>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function campo( $nombre ) {
		return isset( $_POST[ $nombre ] ) && is_string( $_POST[ $nombre ] ) ? wp_unslash( $_POST[ $nombre ] ) : '';
	}

	/** Valida y guarda el pedido. El nonce se comprueba antes de llamarla. */
	private static function procesar() {
		if ( '' !== self::campo( 'web' ) ) {
			return new WP_Error( 'pw_spam', 'No se ha podido enviar el pedido.' );
		}

		$nombre   = sanitize_text_field( self::campo( 'nombre' ) );
		$telefono = PW_Pedidos::normalizar_telefono( sanitize_text_field( self::campo( 'telefono' ) ) );
		$notas    = sanitize_textarea_field( self::campo( 'notas' ) );

		if ( '' === $nombre || mb_strlen( $nombre ) > 100 ) {
			return new WP_Error( 'pw_nombre', 'Escribe tu nombre.' );
		}
		if ( ! preg_match( '/^\d{9,15}$/', $telefono ) ) {
			return new WP_Error( 'pw_telefono', 'Escribe un teléfono válido.' );
		}
		if ( mb_strlen( $notas ) > 500 ) {
			return new WP_Error( 'pw_notas', 'Las observaciones son demasiado largas.' );
		}
		if ( '1' !== self::campo( 'privacidad' ) ) {
			return new WP_Error( 'pw_privacidad', 'Debes aceptar la política de privacidad.' );
		}

		// Las líneas salen del carrito del servidor: el formulario no envía precios ni cantidades.
		if ( WC()->cart->is_empty() ) {
			return new WP_Error( 'pw_vacio', 'Tu carrito está vacío.' );
		}
		$lineas = array();
		$total  = 0;
		foreach ( WC()->cart->get_cart() as $item ) {
			$producto = $item['data'];
			$cantidad = (int) $item['quantity'];
			if ( 'publish' !== $producto->get_status() || ! $producto->is_in_stock() || ! $producto->has_enough_stock( $cantidad ) ) {
				return new WP_Error( 'pw_stock', 'No hay suficientes unidades de ' . $producto->get_name() . '.' );
			}
			if ( $cantidad > PW_Carrito::MAX_CANTIDAD ) {
				return new WP_Error( 'pw_cantidad', 'Máximo ' . PW_Carrito::MAX_CANTIDAD . ' unidades por producto.' );
			}
			$precio   = round( (float) wc_get_price_to_display( $producto ), 2 );
			$total   += $precio * $cantidad;
			$lineas[] = array(
				'producto_id' => $producto->get_id(),
				'producto'    => $producto->get_name(),
				'cantidad'    => $cantidad,
				'precio'      => $precio,
			);
		}

		$total = round( $total, 2 );
		$id    = PW_Pedidos::guardar( compact( 'nombre', 'telefono', 'total', 'notas' ), $lineas );
		if ( ! $id ) {
			return new WP_Error( 'pw_bd', 'No se ha podido guardar el pedido. Inténtalo de nuevo.' );
		}
		WC()->cart->empty_cart();

		$mensaje = array( 'Hola, soy ' . $nombre . '. Quiero hacer el pedido n.º ' . $id . ':' );
		foreach ( $lineas as $linea ) {
			$mensaje[] = '- ' . $linea['cantidad'] . ' x ' . $linea['producto'];
		}
		$mensaje[] = 'Total: ' . PW_Carrito::euros( $total );
		if ( '' !== $notas ) {
			$mensaje[] = 'Observaciones: ' . $notas;
		}

		return array(
			'mensaje' => 'Pedido n.º ' . $id . ' guardado. Envíalo por WhatsApp para que lo confirmemos.',
			'enlace'  => PW_Pedidos::enlace_whatsapp( get_option( 'pw_telefono_tienda', '' ), implode( "\n", $mensaje ) ),
		);
	}

	public static function recibir_ajax() {
		if ( ! check_ajax_referer( 'pw_pedido', 'pw_nonce', false ) ) {
			wp_send_json_error( array( 'mensaje' => 'La página ha caducado. Recárgala e inténtalo de nuevo.' ), 403 );
		}
		$resultado = self::procesar();
		if ( is_wp_error( $resultado ) ) {
			wp_send_json_error( array( 'mensaje' => $resultado->get_error_message() ), 400 );
		}
		wp_send_json_success( $resultado );
	}

	public static function recibir() {
		if ( 'pw_pedido' !== self::campo( 'action' ) ) {
			return;
		}
		check_admin_referer( 'pw_pedido', 'pw_nonce' );
		$resultado       = self::procesar();
		self::$resultado = is_wp_error( $resultado ) ? array( 'mensaje' => $resultado->get_error_message() ) : $resultado;
	}
}
