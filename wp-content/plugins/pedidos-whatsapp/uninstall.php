<?php
/** Borra la tabla y los ajustes al desinstalar el plugin. */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'pw_pedidos' ) );
delete_option( 'pw_telefono_tienda' );
