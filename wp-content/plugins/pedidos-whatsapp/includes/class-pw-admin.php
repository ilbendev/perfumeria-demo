<?php
/**
 * Panel de administración de pedidos.
 */

defined( 'ABSPATH' ) || exit;

class PW_Admin {

	const PERMISO    = 'manage_options';
	const POR_PAGINA = 20;

	public static function iniciar() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_pw_estado', array( __CLASS__, 'cambiar_estado' ) );
		add_action( 'admin_post_pw_ajustes', array( __CLASS__, 'guardar_ajustes' ) );
	}

	public static function menu() {
		add_menu_page( 'Pedidos WhatsApp', 'Pedidos WhatsApp', self::PERMISO, 'pw-pedidos', array( __CLASS__, 'pagina' ), 'dashicons-format-chat', 56 );
	}

	private static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'pw-pedidos' ), $args ), admin_url( 'admin.php' ) );
	}

	public static function cambiar_estado() {
		if ( ! current_user_can( self::PERMISO ) ) {
			wp_die( 'No tienes permiso.', '', array( 'response' => 403 ) );
		}
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_admin_referer( 'pw_estado_' . $id );
		$estado = isset( $_POST['estado'] ) ? sanitize_key( wp_unslash( $_POST['estado'] ) ) : '';
		$ok     = PW_Pedidos::cambiar_estado( $id, $estado );
		wp_safe_redirect( self::url( array( 'aviso' => $ok ? 'estado' : 'error' ) ) );
		exit;
	}

	public static function guardar_ajustes() {
		if ( ! current_user_can( self::PERMISO ) ) {
			wp_die( 'No tienes permiso.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'pw_ajustes' );
		$telefono = isset( $_POST['telefono'] ) ? sanitize_text_field( wp_unslash( $_POST['telefono'] ) ) : '';
		$telefono = PW_Pedidos::normalizar_telefono( $telefono );
		$ok       = (bool) preg_match( '/^\d{9,15}$/', $telefono );
		if ( $ok ) {
			update_option( 'pw_telefono_tienda', $telefono );
		}
		wp_safe_redirect( self::url( array( 'aviso' => $ok ? 'ajustes' : 'error' ) ) );
		exit;
	}

	public static function pagina() {
		if ( ! current_user_can( self::PERMISO ) ) {
			return;
		}
		$estado = isset( $_GET['estado'] ) ? sanitize_key( wp_unslash( $_GET['estado'] ) ) : '';
		$pagina = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$aviso  = isset( $_GET['aviso'] ) ? sanitize_key( wp_unslash( $_GET['aviso'] ) ) : '';
		$total  = PW_Pedidos::contar( $estado );
		$filas  = PW_Pedidos::listar( $estado, $pagina, self::POR_PAGINA );
		$avisos = array(
			'estado'  => array( 'success', 'Estado actualizado.' ),
			'ajustes' => array( 'success', 'Número guardado.' ),
			'error'   => array( 'error', 'No se ha podido guardar el cambio.' ),
		);
		?>
		<div class="wrap">
			<h1>Pedidos WhatsApp</h1>
			<?php if ( isset( $avisos[ $aviso ] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $avisos[ $aviso ][0] ); ?> is-dismissible"><p><?php echo esc_html( $avisos[ $aviso ][1] ); ?></p></div>
			<?php endif; ?>

			<ul class="subsubsub">
				<li><a href="<?php echo esc_url( self::url() ); ?>" class="<?php echo '' === $estado ? 'current' : ''; ?>">Todos (<?php echo esc_html( PW_Pedidos::contar() ); ?>)</a></li>
				<?php foreach ( PW_Pedidos::ESTADOS as $clave => $etiqueta ) : ?>
					<li> | <a href="<?php echo esc_url( self::url( array( 'estado' => $clave ) ) ); ?>" class="<?php echo $clave === $estado ? 'current' : ''; ?>"><?php echo esc_html( $etiqueta . ' (' . PW_Pedidos::contar( $clave ) . ')' ); ?></a></li>
				<?php endforeach; ?>
			</ul>

			<table class="wp-list-table widefat striped">
				<thead>
					<tr><th>N.º</th><th>Fecha</th><th>Cliente</th><th>Productos</th><th>Total</th><th>Observaciones</th><th>Estado</th></tr>
				</thead>
				<tbody>
				<?php if ( ! $filas ) : ?>
					<tr><td colspan="7">No hay pedidos.</td></tr>
				<?php endif; ?>
				<?php foreach ( $filas as $fila ) : ?>
					<?php $mensaje = 'Hola ' . $fila->nombre . ', te escribimos por tu pedido n.º ' . $fila->id . '.'; ?>
					<tr>
						<td><?php echo esc_html( $fila->id ); ?></td>
						<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $fila->creado ) ); ?></td>
						<td>
							<?php echo esc_html( $fila->nombre ); ?><br>
							<a href="<?php echo esc_url( PW_Pedidos::enlace_whatsapp( $fila->telefono, $mensaje ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( '+' . $fila->telefono ); ?></a>
						</td>
						<td>
							<?php foreach ( PW_Pedidos::lineas( $fila->id ) as $linea ) : ?>
								<?php echo esc_html( $linea->cantidad . ' x ' . $linea->producto ); ?><br>
							<?php endforeach; ?>
						</td>
						<td><?php echo esc_html( number_format_i18n( (float) $fila->total, 2 ) . ' €' ); ?></td>
						<td><?php echo nl2br( esc_html( $fila->notas ) ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="pw_estado">
								<input type="hidden" name="id" value="<?php echo esc_attr( $fila->id ); ?>">
								<?php wp_nonce_field( 'pw_estado_' . $fila->id ); ?>
								<select name="estado" aria-label="<?php echo esc_attr( 'Estado del pedido ' . $fila->id ); ?>">
									<?php foreach ( PW_Pedidos::ESTADOS as $clave => $etiqueta ) : ?>
										<option value="<?php echo esc_attr( $clave ); ?>" <?php selected( $fila->estado, $clave ); ?>><?php echo esc_html( $etiqueta ); ?></option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="button">Guardar</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<div class="tablenav"><div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					(string) paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $pagina,
							'total'   => (int) ceil( $total / self::POR_PAGINA ),
						)
					)
				);
				?>
			</div></div>

			<h2>Ajustes</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pw_ajustes">
				<?php wp_nonce_field( 'pw_ajustes' ); ?>
				<label for="pw-telefono-tienda">WhatsApp de la tienda</label>
				<input type="tel" id="pw-telefono-tienda" name="telefono" value="<?php echo esc_attr( get_option( 'pw_telefono_tienda', '' ) ); ?>" required>
				<button type="submit" class="button button-primary">Guardar número</button>
			</form>
		</div>
		<?php
	}
}
