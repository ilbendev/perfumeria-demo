<?php
/**
 * Tema hijo de la perfumería: estilos, SEO básico y ajustes de Storefront.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'perfumeria', get_stylesheet_uri(), array(), '2.0.1' );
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

// Cabecera sin buscador y con una franja informativa.
add_action( 'init', function () {
	remove_action( 'storefront_header', 'storefront_product_search', 40 );
} );
add_action( 'storefront_before_header', function () {
	echo '<p class="franja">Recogida en tienda en Puerto de Mazarrón · Pedidos por WhatsApp</p>';
} );

// Categoría encima del nombre y descripción corta debajo, en las tarjetas.
add_action( 'woocommerce_shop_loop_item_title', function () {
	global $product;
	echo '<span class="categoria">' . esc_html( wp_strip_all_tags( wc_get_product_category_list( $product->get_id() ) ) ) . '</span>';
}, 5 );
add_action( 'woocommerce_after_shop_loop_item_title', function () {
	global $product;
	echo '<span class="notas">' . esc_html( wp_strip_all_tags( $product->get_short_description() ) ) . '</span>';
}, 7 );

// Sin el número de productos junto a cada categoría.
add_filter( 'woocommerce_subcategory_count_html', '__return_empty_string' );

// Los productos no se compran desde el listado: el botón lleva a la ficha.
add_filter( 'woocommerce_product_add_to_cart_text', function () {
	return 'Ver producto';
} );
