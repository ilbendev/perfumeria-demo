<?php
/**
 * Shortcode [pedido_whatsapp], recepción del formulario y botón en los productos.
 */

defined( 'ABSPATH' ) || exit;

class PW_Formulario {

	const MAX_CANTIDAD = 10;

	public static function iniciar() {
		add_shortcode( 'pedido_whatsapp', array( __CLASS__, 'mostrar' ) );

		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefijo ) {
			add_action( $prefijo . 'pw_pedido', array( __CLASS__, 'recibir_ajax' ) );
		}
		// Envío normal, para navegadores sin JavaScript.
		add_action( 'admin_post_pw_pedido', array( __CLASS__, 'recibir' ) );
		add_action( 'admin_post_nopriv_pw_pedido', array( __CLASS__, 'recibir' ) );

		// El carrito se sustituye por el pedido por WhatsApp.
		add_filter( 'woocommerce_is_purchasable', '__return_false' );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'boton_producto' ), 30 );
	}

	public static function boton_producto() {
		global $product;
		$pagina = get_page_by_path( 'pedido' );
		if ( ! $pagina || ! $product || ! $product->is_in_stock() ) {
			return;
		}
		printf(
			'<p><a class="button" href="%s">Pedir por WhatsApp</a></p>',
			esc_url( add_query_arg( 'producto', $product->get_id(), get_permalink( $pagina ) ) )
		);
	}

	private static function productos_disponibles() {
		return wc_get_products(
			array(
				'status'       => 'publish',
				'stock_status' => 'instock',
				'limit'        => 100,
				'orderby'      => 'title',
				'order'        => 'ASC',
			)
		);
	}

	public static function mostrar() {
		wp_enqueue_style( 'pw-formulario', plugins_url( 'assets/formulario.css', PW_ARCHIVO ), array(), PW_VERSION );
		wp_enqueue_script( 'pw-formulario', plugins_url( 'assets/formulario.js', PW_ARCHIVO ), array(), PW_VERSION, true );
		wp_localize_script( 'pw-formulario', 'pwDatos', array( 'url' => admin_url( 'admin-ajax.php' ) ) );

		// Solo lectura: preselecciona el producto y muestra el resultado sin JavaScript.
		$elegido   = isset( $_GET['producto'] ) ? absint( $_GET['producto'] ) : 0;
		$clave     = isset( $_GET['pw'] ) ? sanitize_key( wp_unslash( $_GET['pw'] ) ) : '';
		$resultado = $clave ? get_transient( 'pw_res_' . $clave ) : false;

		ob_start();
		?>
		<div class="pw-pedido">
			<div class="pw-resultado" role="status" aria-live="polite">
				<?php if ( $resultado ) : ?>
					<p><?php echo esc_html( $resultado['mensaje'] ); ?></p>
					<?php if ( ! empty( $resultado['enlace'] ) ) : ?>
						<p><a class="button" href="<?php echo esc_url( $resultado['enlace'] ); ?>" target="_blank" rel="noopener">Enviar por WhatsApp</a></p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<form class="pw-formulario" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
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
					<label for="pw-producto">Producto</label>
					<select id="pw-producto" name="producto_id" required>
						<option value="">Elige un producto</option>
						<?php foreach ( self::productos_disponibles() as $p ) : ?>
							<option value="<?php echo esc_attr( $p->get_id() ); ?>" <?php selected( $elegido, $p->get_id() ); ?>>
								<?php echo esc_html( $p->get_name() . ' – ' . self::euros( wc_get_price_to_display( $p ) ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="pw-cantidad">Cantidad</label>
					<input type="number" id="pw-cantidad" name="cantidad" value="1" min="1" max="<?php echo esc_attr( self::MAX_CANTIDAD ); ?>" required>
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
					<label><input type="checkbox" name="privacidad" value="1" required>
						Acepto la <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">política de privacidad</a></label>
				</p>
				<p><button type="submit">Hacer pedido</button></p>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function euros( $cantidad ) {
		return number_format( (float) $cantidad, 2, ',', '.' ) . ' €';
	}

	private static function campo( $nombre ) {
		return isset( $_POST[ $nombre ] ) && is_string( $_POST[ $nombre ] ) ? wp_unslash( $_POST[ $nombre ] ) : '';
	}

	/** Valida y guarda los datos recibidos. El nonce se comprueba antes de llamarla. */
	private static function procesar() {
		if ( '' !== self::campo( 'web' ) ) {
			return new WP_Error( 'pw_spam', 'No se ha podido enviar el pedido.' );
		}

		$nombre   = sanitize_text_field( self::campo( 'nombre' ) );
		$telefono = PW_Pedidos::normalizar_telefono( sanitize_text_field( self::campo( 'telefono' ) ) );
		$notas    = sanitize_textarea_field( self::campo( 'notas' ) );
		$cantidad = absint( self::campo( 'cantidad' ) );
		$producto = wc_get_product( absint( self::campo( 'producto_id' ) ) );

		if ( '' === $nombre || mb_strlen( $nombre ) > 100 ) {
			return new WP_Error( 'pw_nombre', 'Escribe tu nombre.' );
		}
		if ( ! preg_match( '/^\d{9,15}$/', $telefono ) ) {
			return new WP_Error( 'pw_telefono', 'Escribe un teléfono válido.' );
		}
		if ( ! $producto || 'publish' !== $producto->get_status() || ! $producto->is_in_stock() ) {
			return new WP_Error( 'pw_producto', 'Elige un producto disponible.' );
		}
		if ( $cantidad < 1 || $cantidad > self::MAX_CANTIDAD ) {
			return new WP_Error( 'pw_cantidad', 'La cantidad debe estar entre 1 y ' . self::MAX_CANTIDAD . '.' );
		}
		if ( ! $producto->has_enough_stock( $cantidad ) ) {
			return new WP_Error( 'pw_stock', 'Solo quedan ' . (int) $producto->get_stock_quantity() . ' unidades.' );
		}
		if ( mb_strlen( $notas ) > 500 ) {
			return new WP_Error( 'pw_notas', 'Las observaciones son demasiado largas.' );
		}
		if ( '1' !== self::campo( 'privacidad' ) ) {
			return new WP_Error( 'pw_privacidad', 'Debes aceptar la política de privacidad.' );
		}

		// El precio sale siempre del catálogo, nunca del formulario.
		$pedido = array(
			'nombre'      => $nombre,
			'telefono'    => $telefono,
			'producto_id' => $producto->get_id(),
			'producto'    => $producto->get_name(),
			'cantidad'    => $cantidad,
			'total'       => round( (float) wc_get_price_to_display( $producto ) * $cantidad, 2 ),
			'notas'       => $notas,
		);
		$id     = PW_Pedidos::guardar( $pedido );
		if ( ! $id ) {
			return new WP_Error( 'pw_bd', 'No se ha podido guardar el pedido. Inténtalo de nuevo.' );
		}

		$lineas = array(
			'Hola, soy ' . $nombre . '. Quiero hacer el pedido n.º ' . $id . ':',
			$cantidad . ' x ' . $pedido['producto'],
			'Total: ' . self::euros( $pedido['total'] ),
		);
		if ( '' !== $notas ) {
			$lineas[] = 'Observaciones: ' . $notas;
		}

		return array(
			'mensaje' => 'Pedido n.º ' . $id . ' guardado. Envíalo por WhatsApp para que lo confirmemos.',
			'enlace'  => PW_Pedidos::enlace_whatsapp( get_option( 'pw_telefono_tienda', '' ), implode( "\n", $lineas ) ),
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
		check_admin_referer( 'pw_pedido', 'pw_nonce' );
		$resultado = self::procesar();
		if ( is_wp_error( $resultado ) ) {
			$resultado = array( 'mensaje' => $resultado->get_error_message() );
		}
		$clave = strtolower( wp_generate_password( 20, false ) );
		set_transient( 'pw_res_' . $clave, $resultado, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'pw', $clave, wp_get_referer() ? wp_get_referer() : home_url( '/' ) ) );
		exit;
	}
}
