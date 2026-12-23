<?php
/**
 * Acceso a la tabla de pedidos y enlaces de WhatsApp.
 */

defined( 'ABSPATH' ) || exit;

class PW_Pedidos {

	const ESTADOS = array(
		'pendiente'  => 'Pendiente',
		'confirmado' => 'Confirmado',
		'cancelado'  => 'Cancelado',
	);

	public static function tabla() {
		global $wpdb;
		return $wpdb->prefix . 'pw_pedidos';
	}

	public static function crear_tabla() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$tabla    = self::tabla();
		$cotejado = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$tabla} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			creado datetime NOT NULL,
			nombre varchar(100) NOT NULL,
			telefono varchar(20) NOT NULL,
			producto_id bigint(20) unsigned NOT NULL,
			producto varchar(200) NOT NULL,
			cantidad smallint(5) unsigned NOT NULL,
			total decimal(10,2) NOT NULL,
			notas text NOT NULL,
			estado varchar(20) NOT NULL DEFAULT 'pendiente',
			PRIMARY KEY  (id),
			KEY estado (estado)
			) {$cotejado};"
		);
	}

	/** Guarda un pedido ya validado y devuelve su número, o 0 si falla. */
	public static function guardar( array $pedido ) {
		global $wpdb;
		$ok = $wpdb->insert(
			self::tabla(),
			array(
				'creado'      => current_time( 'mysql' ),
				'nombre'      => $pedido['nombre'],
				'telefono'    => $pedido['telefono'],
				'producto_id' => $pedido['producto_id'],
				'producto'    => $pedido['producto'],
				'cantidad'    => $pedido['cantidad'],
				'total'       => $pedido['total'],
				'notas'       => $pedido['notas'],
				'estado'      => 'pendiente',
			),
			array( '%s', '%s', '%s', '%d', '%s', '%d', '%f', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function listar( $estado, $pagina, $por_pagina ) {
		global $wpdb;
		$desde = ( $pagina - 1 ) * $por_pagina;
		if ( isset( self::ESTADOS[ $estado ] ) ) {
			return $wpdb->get_results(
				$wpdb->prepare( 'SELECT * FROM %i WHERE estado = %s ORDER BY id DESC LIMIT %d OFFSET %d', self::tabla(), $estado, $por_pagina, $desde )
			);
		}
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', self::tabla(), $por_pagina, $desde )
		);
	}

	public static function contar( $estado = '' ) {
		global $wpdb;
		if ( isset( self::ESTADOS[ $estado ] ) ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE estado = %s', self::tabla(), $estado ) );
		}
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::tabla() ) );
	}

	public static function cambiar_estado( $id, $estado ) {
		global $wpdb;
		if ( ! isset( self::ESTADOS[ $estado ] ) ) {
			return false;
		}
		return false !== $wpdb->update( self::tabla(), array( 'estado' => $estado ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
	}

	/** Deja solo cifras y añade el prefijo de España a los números de 9 cifras. */
	public static function normalizar_telefono( $telefono ) {
		$cifras = preg_replace( '/\D+/', '', (string) $telefono );
		if ( str_starts_with( $cifras, '00' ) ) {
			$cifras = substr( $cifras, 2 );
		}
		return preg_match( '/^[6-9]\d{8}$/', $cifras ) ? '34' . $cifras : $cifras;
	}

	public static function enlace_whatsapp( $telefono, $mensaje ) {
		return 'https://wa.me/' . self::normalizar_telefono( $telefono ) . '?text=' . rawurlencode( $mensaje );
	}
}
