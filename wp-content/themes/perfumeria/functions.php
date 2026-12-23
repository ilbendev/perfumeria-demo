<?php
/**
 * Tema de la perfumería: soporte de WooCommerce, recursos, tarjetas y SEO básico.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'script', 'style' ) );
	add_theme_support( 'woocommerce' );
	register_nav_menus( array( 'primary' => 'Menú principal' ) );
} );

// El tema trae sus propios estilos de tienda.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_action( 'wp_enqueue_scripts', function () {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'perfumeria', get_stylesheet_uri(), array(), $version );
	wp_enqueue_script( 'perfumeria', get_theme_file_uri( 'assets/tienda.js' ), is_cart() ? array( 'jquery' ) : array(), $version, true );
	wp_localize_script( 'perfumeria', 'perfumeria', array(
		'url'   => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'pw_carrito' ),
	) );
} );

/** Tarjeta de producto de la portada, la tienda y los relacionados. */
function perfumeria_tarjeta( WC_Product $p ) {
	$categoria = wp_strip_all_tags( wc_get_product_category_list( $p->get_id() ) );
	$stock     = $p->get_stock_quantity();
	?>
	<article class="tarjeta aparece" data-categoria="<?php echo esc_attr( sanitize_title( $categoria ) ); ?>">
		<?php if ( null !== $stock && $stock > 0 && $stock <= 8 ) : ?>
			<span class="pocas">Últimas <?php echo esc_html( $stock ); ?></span>
		<?php endif; ?>
		<a href="<?php echo esc_url( $p->get_permalink() ); ?>"><figure><?php echo wp_kses_post( $p->get_image( 'woocommerce_single' ) ); ?></figure></a>
		<div class="texto">
			<span class="categoria"><?php echo esc_html( $categoria ); ?></span>
			<h3><a href="<?php echo esc_url( $p->get_permalink() ); ?>"><?php echo esc_html( $p->get_name() ); ?></a></h3>
			<p class="notas"><?php echo esc_html( wp_strip_all_tags( $p->get_short_description() ) ); ?></p>
			<div class="pie">
				<span class="precio"><?php echo esc_html( PW_Carrito::euros( wc_get_price_to_display( $p ) ) ); ?></span>
				<?php perfumeria_boton( $p ); ?>
			</div>
		</div>
	</article>
	<?php
}

/** Botón de añadir; sin JavaScript usa el enlace propio de WooCommerce. */
function perfumeria_boton( WC_Product $p, $texto = 'Añadir' ) {
	if ( ! $p->is_in_stock() ) {
		echo '<span class="notas">Agotado</span>';
		return;
	}
	printf(
		'<a class="button" href="%s" data-anadir="%d" rel="nofollow">%s</a>',
		esc_url( add_query_arg( 'add-to-cart', $p->get_id(), wc_get_cart_url() ) ),
		(int) $p->get_id(),
		esc_html( $texto )
	);
}

/** Pirámide olfativa guardada en cada perfume. */
function perfumeria_piramide( $id ) {
	$notas = array_filter( array(
		'Salida'  => get_post_meta( $id, '_pw_salida', true ),
		'Corazón' => get_post_meta( $id, '_pw_corazon', true ),
		'Fondo'   => get_post_meta( $id, '_pw_fondo', true ),
	) );
	if ( ! $notas ) {
		return;
	}
	echo '<ul class="piramide">';
	foreach ( $notas as $nivel => $valor ) {
		echo '<li><strong>' . esc_html( $nivel ) . '</strong><span>' . esc_html( $valor ) . '</span></li>';
	}
	echo '</ul>';
}

// Meta descripción: extracto de la página o producto y, si no hay, el lema del sitio.
add_action( 'wp_head', function () {
	$descripcion = '';
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$descripcion = get_post_field( 'post_excerpt', wc_get_page_id( 'shop' ) );
	} elseif ( is_singular() && ! is_front_page() ) {
		$entrada     = get_queried_object();
		$descripcion = $entrada->post_excerpt ? $entrada->post_excerpt : $entrada->post_content;
	} elseif ( is_tax() ) {
		$descripcion = term_description();
	}
	$descripcion = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( (string) $descripcion ) ) ) );
	if ( '' === $descripcion ) {
		$descripcion = get_bloginfo( 'description' );
	}
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_html_excerpt( $descripcion, 155, '…' ) ) );
}, 1 );
