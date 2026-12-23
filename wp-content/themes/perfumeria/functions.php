<?php
/**
 * Tema hijo de la perfumería: estilos, SEO básico y ajustes de Storefront.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'perfumeria', get_stylesheet_uri(), array(), '1.0.0' );
}, 40 );

// Sin barra lateral, carrito ni barra inferior: los pedidos van por WhatsApp.
add_action( 'init', function () {
	remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );
	remove_action( 'storefront_header', 'storefront_header_cart', 60 );
	remove_action( 'storefront_footer', 'storefront_handheld_footer_bar', 999 );
	remove_action( 'storefront_footer', 'storefront_credit', 20 );
	add_action( 'storefront_footer', function () {
		echo '<p class="site-info">&copy; ' . esc_html( gmdate( 'Y' ) . ' ' . get_bloginfo( 'name' ) ) . ' · Tienda de demostración · <a href="' . esc_url( get_privacy_policy_url() ) . '">Política de privacidad</a></p>';
	}, 20 );
} );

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

// Los productos no se compran desde el listado: el botón lleva a la ficha.
add_filter( 'woocommerce_product_add_to_cart_text', function () {
	return 'Ver producto';
} );
