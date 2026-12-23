<?php
/**
 * Plugin Name: Pedidos por WhatsApp
 * Description: Carrito, pedido con aviso por WhatsApp y panel para gestionar los pedidos.
 * Version: 2.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: pedidos-whatsapp
 */

defined( 'ABSPATH' ) || exit;

define( 'PW_VERSION', '2.0.0' );
define( 'PW_DB_VERSION', '2' );
define( 'PW_ARCHIVO', __FILE__ );

require_once __DIR__ . '/includes/class-pw-pedidos.php';
require_once __DIR__ . '/includes/class-pw-carrito.php';
require_once __DIR__ . '/includes/class-pw-formulario.php';
require_once __DIR__ . '/includes/class-pw-admin.php';

register_activation_hook( __FILE__, array( 'PW_Pedidos', 'crear_tablas' ) );

add_action( 'plugins_loaded', function () {
	if ( get_option( 'pw_db_version' ) !== PW_DB_VERSION ) {
		PW_Pedidos::crear_tablas();
	}
	PW_Carrito::iniciar();
	PW_Formulario::iniciar();
	if ( is_admin() ) {
		PW_Admin::iniciar();
	}
} );
