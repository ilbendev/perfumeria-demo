<?php
/**
 * Carrito de WooCommerce para el panel lateral y paso al pedido por WhatsApp.
 */

defined( 'ABSPATH' ) || exit;

class PW_Carrito {

	const MAX_CANTIDAD = 10;

	public static function iniciar() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $prefijo ) {
			add_action( $prefijo . 'pw_carrito', array( __CLASS__, 'responder' ) );
		}
		// El "pago" es el formulario de pedido.
		add_filter( 'woocommerce_get_checkout_url', array( __CLASS__, 'url_pedido' ) );
		add_action( 'init', function () {
			remove_action( 'woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20 );
			add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'boton_finalizar' ), 20 );
		} );
	}

	public static function url_pedido( $url = '' ) {
		$pagina = get_page_by_path( 'pedido' );
		return $pagina ? get_permalink( $pagina ) : $url;
	}

	public static function boton_finalizar() {
		echo '<a class="checkout-button button" href="' . esc_url( self::url_pedido() ) . '">Finalizar por WhatsApp</a>';
	}

	public static function euros( $cantidad ) {
		return number_format( (float) $cantidad, 2, ',', '.' ) . ' €';
	}

	/** Contenido del carrito, con precios tomados siempre del catálogo. */
	public static function contenido() {
		$articulos = array();
		$total     = 0;
		$unidades  = 0;
		foreach ( WC()->cart->get_cart() as $clave => $item ) {
			$producto = $item['data'];
			$precio   = (float) wc_get_price_to_display( $producto );
			$subtotal = round( $precio * $item['quantity'], 2 );
			$total   += $subtotal;
			$unidades += $item['quantity'];
			$articulos[] = array(
				'clave'    => $clave,
				'id'       => $producto->get_id(),
				'nombre'   => $producto->get_name(),
				'cantidad' => (int) $item['quantity'],
				'precio'   => $precio,
				'subtotal' => self::euros( $subtotal ),
				'imagen'   => (string) wp_get_attachment_image_url( $producto->get_image_id(), 'thumbnail' ),
				'url'      => $producto->get_permalink(),
			);
		}
		return array(
			'articulos' => $articulos,
			'unidades'  => $unidades,
			'total'     => self::euros( $total ),
			'importe'   => round( $total, 2 ),
		);
	}

	private static function numero( $campo ) {
		return isset( $_POST[ $campo ] ) ? absint( $_POST[ $campo ] ) : 0;
	}

	public static function responder() {
		$operacion = isset( $_POST['operacion'] ) ? sanitize_key( wp_unslash( $_POST['operacion'] ) ) : 'ver';
		if ( 'ver' !== $operacion && ! check_ajax_referer( 'pw_carrito', 'nonce', false ) ) {
			wp_send_json_error( array( 'mensaje' => 'La página ha caducado. Recárgala.' ), 403 );
		}

		$carrito = WC()->cart;
		$clave   = isset( $_POST['clave'] ) ? sanitize_key( wp_unslash( $_POST['clave'] ) ) : '';
		$error   = '';

		if ( 'anadir' === $operacion ) {
			$id       = self::numero( 'producto_id' );
			$cantidad = max( 1, self::numero( 'cantidad' ) );
			$en_carro = 0;
			foreach ( $carrito->get_cart() as $item ) {
				$en_carro += (int) $item['product_id'] === $id ? $item['quantity'] : 0;
			}
			if ( $en_carro + $cantidad > self::MAX_CANTIDAD ) {
				$error = 'Máximo ' . self::MAX_CANTIDAD . ' unidades por producto.';
			} elseif ( ! $carrito->add_to_cart( $id, $cantidad ) ) {
				$error = 'No hay suficientes unidades disponibles.';
			}
		} elseif ( 'cantidad' === $operacion && $carrito->get_cart_item( $clave ) ) {
			$cantidad = self::numero( 'cantidad' );
			$producto = $carrito->get_cart_item( $clave )['data'];
			if ( $cantidad > self::MAX_CANTIDAD || ( $cantidad && ! $producto->has_enough_stock( $cantidad ) ) ) {
				$error = 'No hay suficientes unidades disponibles.';
			} else {
				$carrito->set_quantity( $clave, $cantidad );
			}
		}
		wc_clear_notices();

		$datos = self::contenido();
		if ( $error ) {
			wp_send_json_error( $datos + array( 'mensaje' => $error ), 400 );
		}
		wp_send_json_success( $datos );
	}
}
