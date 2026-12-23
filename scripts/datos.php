<?php
/**
 * Carga los ajustes, categorías, productos, páginas y menú de la tienda demo.
 */

require_once ABSPATH . 'wp-admin/includes/image.php';

$ajustes = array(
	'blogdescription'                => 'Perfumes, cosmética y regalos en Puerto de Mazarrón',
	'timezone_string'                => 'Europe/Madrid',
	'date_format'                    => 'd/m/Y',
	'woocommerce_currency'           => 'EUR',
	'woocommerce_currency_pos'       => 'right_space',
	'woocommerce_price_decimal_sep'  => ',',
	'woocommerce_price_thousand_sep' => '.',
	'woocommerce_default_country'    => 'ES:MU',
	'woocommerce_store_city'         => 'Puerto de Mazarrón',
	'woocommerce_store_postcode'     => '30860',
	'woocommerce_coming_soon'        => 'no',
	'default_comment_status'         => 'closed',
);
foreach ( $ajustes as $clave => $valor ) {
	update_option( $clave, $valor );
}

// Contenido de ejemplo que trae WordPress.
foreach ( array( 'hello-world', 'hola-mundo', 'sample-page', 'pagina-ejemplo' ) as $slug ) {
	$sobra = get_page_by_path( $slug, OBJECT, array( 'post', 'page' ) );
	if ( $sobra ) {
		wp_delete_post( $sobra->ID, true );
	}
}

/** Dibuja la imagen de un frasco y la añade a la biblioteca de medios. */
function perfumeria_imagen( $nombre, $slug, $color, $forma ) {
	$lado = 1600;
	$img  = imagecreatetruecolor( $lado, $lado );
	list( $r, $g, $b ) = $color;
	$claro = function ( $mezcla ) use ( $img, $r, $g, $b ) {
		return imagecolorallocate( $img, (int) ( $r + ( 255 - $r ) * $mezcla ), (int) ( $g + ( 255 - $g ) * $mezcla ), (int) ( $b + ( 255 - $b ) * $mezcla ) );
	};
	imagefill( $img, 0, 0, $claro( 0.86 ) );
	imagefilledellipse( $img, 800, 1330, 800, 110, $claro( 0.68 ) );
	$vidrio = $claro( 0.12 );
	$tapon  = imagecolorallocate( $img, 43, 31, 51 );
	$brillo = $claro( 0.45 );
	$blanco = imagecolorallocate( $img, 255, 252, 247 );
	switch ( $forma % 3 ) {
		case 0: // Frasco cuadrado.
			imagefilledrectangle( $img, 500, 560, 1100, 1320, $vidrio );
			imagefilledrectangle( $img, 545, 610, 590, 1270, $brillo );
			break;
		case 1: // Frasco redondo.
			imagefilledellipse( $img, 800, 920, 800, 800, $vidrio );
			imagefilledellipse( $img, 590, 800, 90, 240, $brillo );
			break;
		default: // Frasco alto.
			imagefilledrectangle( $img, 590, 500, 1010, 1320, $vidrio );
			imagefilledellipse( $img, 800, 500, 420, 120, $vidrio );
			imagefilledrectangle( $img, 630, 560, 670, 1270, $brillo );
	}
	imagefilledrectangle( $img, 730, 420, 870, 540, $claro( 0.55 ) );
	imagefilledrectangle( $img, 675, 250, 925, 430, $tapon );
	imagefilledrectangle( $img, 630, 860, 970, 1060, $blanco );
	imagefilledrectangle( $img, 690, 925, 910, 940, $tapon );
	imagefilledrectangle( $img, 730, 975, 870, 983, $tapon );

	// Reducir a la mitad suaviza los bordes.
	$final = imagescale( $img, 800, 800, IMG_BICUBIC );
	$subidas = wp_upload_dir();
	$ruta    = $subidas['path'] . '/' . $slug . '.png';
	imagepng( $final, $ruta );

	$id = wp_insert_attachment(
		array( 'post_title' => $nombre, 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ),
		$ruta
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $ruta ) );
	update_post_meta( $id, '_wp_attachment_image_alt', 'Frasco de ' . $nombre );
	return $id;
}

$categorias = array(
	'Perfumes de mujer'  => 'Fragancias florales y frescas para mujer.',
	'Perfumes de hombre' => 'Aromas amaderados y marinos para hombre.',
	'Cosmética'          => 'Cuidado de la piel para todo el año junto al mar.',
	'Regalos'            => 'Estuches y detalles listos para regalar.',
);
$ids_categoria = array();
foreach ( $categorias as $nombre => $descripcion ) {
	$termino = term_exists( $nombre, 'product_cat' );
	if ( ! $termino ) {
		$termino = wp_insert_term( $nombre, 'product_cat', array( 'description' => $descripcion ) );
	}
	$ids_categoria[ $nombre ] = (int) $termino['term_id'];
}

// SKU, nombre, categoría, precio, stock, color, descripción.
$productos = array(
	array( 'BP-01', 'Azahar de la Bahía 50 ml', 'Perfumes de mujer', 29.95, 14, array( 214, 122, 90 ), 'Eau de parfum floral con azahar, neroli y un fondo de almizcle blanco.' ),
	array( 'BP-02', 'Jazmín de Bolnuevo 100 ml', 'Perfumes de mujer', 39.50, 9, array( 150, 110, 170 ), 'Jazmín y pera sobre una base suave de sándalo.' ),
	array( 'BP-03', 'Rosa de Sal 50 ml', 'Perfumes de mujer', 27.90, 12, array( 200, 90, 120 ), 'Rosa fresca con un toque salino y pimienta rosa.' ),
	array( 'BP-04', 'Cabo Tiñoso 100 ml', 'Perfumes de hombre', 36.00, 11, array( 40, 105, 140 ), 'Aroma marino con bergamota, salvia y cedro.' ),
	array( 'BP-05', 'Levante Intenso 50 ml', 'Perfumes de hombre', 32.50, 7, array( 110, 85, 60 ), 'Notas amaderadas de vetiver, cuero y especias.' ),
	array( 'BP-06', 'Faro Azul 100 ml', 'Perfumes de hombre', 34.95, 10, array( 45, 70, 130 ), 'Cítricos y lavanda para el día a día.' ),
	array( 'BP-07', 'Crema hidratante de aloe 200 ml', 'Cosmética', 14.90, 25, array( 80, 140, 95 ), 'Hidratación ligera para después del sol.' ),
	array( 'BP-08', 'Sérum facial de vitamina C 30 ml', 'Cosmética', 18.75, 16, array( 225, 150, 40 ), 'Aporta luminosidad y unifica el tono.' ),
	array( 'BP-09', 'Protector solar facial SPF 50 50 ml', 'Cosmética', 16.50, 30, array( 230, 175, 60 ), 'Textura fluida que no deja marca blanca.' ),
	array( 'BP-10', 'Estuche Atardecer', 'Regalos', 45.00, 6, array( 180, 75, 70 ), 'Perfume de 50 ml y crema corporal en caja de regalo.' ),
	array( 'BP-11', 'Set de miniaturas Puerto', 'Regalos', 24.00, 8, array( 60, 135, 140 ), 'Cuatro miniaturas de 10 ml para probar o viajar.' ),
);
foreach ( $productos as $indice => $datos ) {
	list( $sku, $nombre, $categoria, $precio, $stock, $color, $texto ) = $datos;
	if ( wc_get_product_id_by_sku( $sku ) ) {
		continue;
	}
	$producto = new WC_Product_Simple();
	$producto->set_sku( $sku );
	$producto->set_name( $nombre );
	$producto->set_regular_price( (string) $precio );
	$producto->set_manage_stock( true );
	$producto->set_stock_quantity( $stock );
	$producto->set_category_ids( array( $ids_categoria[ $categoria ] ) );
	$producto->set_short_description( $texto );
	$producto->set_description( $texto );
	$producto->set_image_id( perfumeria_imagen( $nombre, strtolower( $sku ), $color, $indice ) );
	$producto->save();
}

/** Crea la página si no existe y devuelve su ID. */
function perfumeria_pagina( $slug, $titulo, $contenido, $resumen ) {
	$pagina = get_page_by_path( $slug );
	$datos  = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $titulo,
		'post_content' => $contenido,
		'post_excerpt' => $resumen,
	);
	if ( $pagina ) {
		$datos['ID'] = $pagina->ID;
	}
	return wp_insert_post( $datos );
}
add_post_type_support( 'page', 'excerpt' );

$portada = '<div class="portada"><h1>Perfumería Brisa del Puerto</h1><p>Elige tu aroma y haz el pedido por WhatsApp. Recogida en Puerto de Mazarrón.</p><p><a class="button" href="/pedido/">Hacer un pedido</a></p></div>'
	. "\n\n<h2>Novedades</h2>\n\n[products limit=\"8\" columns=\"4\" orderby=\"menu_order\"]";

$paginas = array(
	'inicio'        => array( 'Inicio', $portada, 'Perfumería en Puerto de Mazarrón: perfumes, cosmética y regalos con pedido por WhatsApp.' ),
	'pedido'        => array( 'Hacer un pedido', '[pedido_whatsapp]', 'Pide tus perfumes y cosméticos por WhatsApp y recógelos en Puerto de Mazarrón.' ),
	'sobre-nosotros' => array( 'Sobre nosotros', '<p>Brisa del Puerto es una perfumería ficticia creada como proyecto de demostración. Está ambientada en Puerto de Mazarrón (Murcia).</p>', 'Conoce Brisa del Puerto, la perfumería de demostración de Puerto de Mazarrón.' ),
	'contacto'      => array( 'Contacto', '<p>Puerto de Mazarrón, Murcia.<br>Correo: hola@example.com</p><p>Horario: de lunes a sábado, de 10:00 a 14:00 y de 17:00 a 20:30.</p>', 'Dirección, correo y horario de la perfumería Brisa del Puerto.' ),
	'envios'        => array( 'Recogida y envíos', '<p>Confirmamos cada pedido por WhatsApp. Puedes recogerlo en tienda y pagar al recogerlo.</p>', 'Cómo recoger y pagar tu pedido en la perfumería.' ),
	'privacidad'    => array( 'Política de privacidad', '<p>Los datos del formulario de pedido (nombre, teléfono y observaciones) se usan solo para gestionar el pedido. Puedes pedir que se borren escribiendo a hola@example.com.</p><p>Esta es una tienda de demostración: no introduzcas datos reales.</p>', 'Cómo se usan los datos de los pedidos.' ),
);
$ids_pagina = array();
foreach ( $paginas as $slug => $p ) {
	$ids_pagina[ $slug ] = perfumeria_pagina( $slug, $p[0], $p[1], $p[2] );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids_pagina['inicio'] );
update_option( 'wp_page_for_privacy_policy', $ids_pagina['privacidad'] );

// WooCommerce crea su página de tienda en inglés antes de tener el idioma.
wp_update_post( array( "ID" => wc_get_page_id( "shop" ), "post_title" => "Tienda", "post_name" => "tienda", "post_excerpt" => "Perfumes, cosmética y regalos disponibles en Brisa del Puerto." ) );

// Sin carrito no hacen falta estas páginas.
foreach ( array( 'cart', 'checkout', 'my-account', 'refund_returns', 'privacy-policy' ) as $slug ) {
	$sobra = get_page_by_path( $slug );
	if ( $sobra ) {
		wp_delete_post( $sobra->ID, true );
	}
}

$menu = wp_get_nav_menu_object( 'Principal' );
if ( ! $menu ) {
	$menu_id = wp_create_nav_menu( 'Principal' );
	$entradas = array( $ids_pagina['inicio'], wc_get_page_id( 'shop' ), $ids_pagina['pedido'], $ids_pagina['sobre-nosotros'], $ids_pagina['contacto'], $ids_pagina['envios'] );
	foreach ( $entradas as $id ) {
		wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-object-id' => $id,
			'menu-item-object'    => 'page',
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		) );
	}
	set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu_id, 'handheld' => $menu_id ) );
}
WP_CLI::success( 'Datos de la tienda cargados.' );
