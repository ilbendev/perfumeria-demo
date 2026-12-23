<?php
/**
 * Plugin Name: Pedidos por WhatsApp
 * Description: Formulario de pedido, aviso por WhatsApp y panel para gestionar los pedidos.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: pedidos-whatsapp
 */

defined( 'ABSPATH' ) || exit;

define( 'PW_VERSION', '1.0.0' );
define( 'PW_ARCHIVO', __FILE__ );

require_once __DIR__ . '/includes/class-pw-pedidos.php';
require_once __DIR__ . '/includes/class-pw-formulario.php';
require_once __DIR__ . '/includes/class-pw-admin.php';

register_activation_hook( __FILE__, array( 'PW_Pedidos', 'crear_tabla' ) );

add_action( 'plugins_loaded', function () {
	PW_Formulario::iniciar();
	if ( is_admin() ) {
		PW_Admin::iniciar();
	}
} );
