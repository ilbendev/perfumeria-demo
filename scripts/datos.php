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

/** Añade a la biblioteca la imagen de un producto, o la reutiliza si no ha cambiado. */
function perfumeria_imagen( $nombre, $sku ) {
	$origen  = __DIR__ . '/imagenes/' . strtolower( $sku ) . '.jpg';
	$huella  = md5_file( $origen );
	$previas = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_perfumeria_huella', 'meta_value' => $huella, 'fields' => 'ids' ) );
	if ( $previas ) {
		return $previas[0];
	}
	$subidas = wp_upload_dir();
	$ruta    = $subidas['path'] . '/' . wp_unique_filename( $subidas['path'], sanitize_title( $nombre ) . '.jpg' );
	copy( $origen, $ruta );
	$id = wp_insert_attachment( array( 'post_title' => $nombre, 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), $ruta );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $ruta ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $nombre );
	update_post_meta( $id, '_perfumeria_huella', $huella );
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

// SKU, nombre, categoría, precio, stock, descripción corta, descripción. El orden es el de la tienda.
$productos = array(
	array( 'BP-01', 'Salitre Dorado 50 ml', 'Perfumes de mujer', 34.95, 14, 'Azahar, sal marina y ámbar.', 'Salida de azahar y mandarina, corazón salino y fondo de ámbar. Cálido y luminoso, como la última hora de playa.' ),
	array( 'BP-04', 'Noche de Cabo 100 ml', 'Perfumes de hombre', 36.00, 11, 'Bergamota, salvia y cedro.', 'Salida de bergamota, corazón de salvia y fondo de cedro. Un aroma marino y sereno.' ),
	array( 'BP-02', 'Marea Lila 100 ml', 'Perfumes de mujer', 42.50, 9, 'Lavanda, pera y sándalo.', 'Salida de pera, corazón de lavanda y fondo de sándalo. Suave y envolvente.' ),
	array( 'BP-05', 'Ámbar Errante 50 ml', 'Perfumes de hombre', 39.90, 7, 'Vetiver, cuero y especias.', 'Salida especiada, corazón de cuero y fondo de vetiver. Para la noche.' ),
	array( 'BP-03', 'Coral de Poniente 50 ml', 'Perfumes de mujer', 29.90, 12, 'Rosa, pimienta rosa y almizcle.', 'Salida de pimienta rosa, corazón de rosa y fondo de almizcle. Alegre y fresco.' ),
	array( 'BP-06', 'Bruma Índigo 100 ml', 'Perfumes de hombre', 34.95, 10, 'Pomelo, lavanda y madera flotante.', 'Salida de pomelo, corazón de lavanda y fondo de maderas claras. Para el día a día.' ),
	array( 'BP-12', 'Nácar de Orilla 50 ml', 'Perfumes de mujer', 31.50, 13, 'Peonía, coco y vainilla.', 'Salida de peonía, corazón de coco y fondo de vainilla. Dulce sin empalagar.' ),
	array( 'BP-10', 'Cofre Siroco', 'Regalos', 45.00, 6, 'Perfume y crema en caja de regalo.', 'Perfume de 50 ml y crema corporal, presentados en un cofre listo para regalar.' ),
	array( 'BP-11', 'Cofre Cuatro Mareas', 'Regalos', 26.00, 8, 'Cuatro miniaturas de 10 ml.', 'Cuatro miniaturas de 10 ml para probar o llevar de viaje.' ),
	array( 'BP-07', 'Crema Aloe Calma 200 ml', 'Cosmética', 14.90, 25, 'Hidratación ligera con aloe.', 'Crema corporal ligera para después del sol.' ),
	array( 'BP-08', 'Sérum Luz de Salina 30 ml', 'Cosmética', 18.75, 16, 'Vitamina C para dar luminosidad.', 'Sérum facial con vitamina C que aporta luminosidad y unifica el tono.' ),
	array( 'BP-09', 'Protector Sombra Clara SPF 50', 'Cosmética', 16.50, 30, 'Protección solar facial fluida.', 'Protector solar facial de textura fluida que no deja marca blanca.' ),
);
foreach ( $productos as $indice => $datos ) {
	list( $sku, $nombre, $categoria, $precio, $stock, $resumen, $texto ) = $datos;
	$producto = new WC_Product_Simple( wc_get_product_id_by_sku( $sku ) );
	$producto->set_sku( $sku );
	$producto->set_name( $nombre );
	$producto->set_slug( sanitize_title( $nombre ) );
	$producto->set_regular_price( (string) $precio );
	$producto->set_manage_stock( true );
	$producto->set_stock_quantity( $stock );
	$producto->set_category_ids( array( $ids_categoria[ $categoria ] ) );
	$producto->set_short_description( $resumen );
	$producto->set_description( $texto );
	$producto->set_menu_order( $indice );
	$producto->set_image_id( perfumeria_imagen( $nombre, $sku ) );
	$producto->save();
}

// Cada categoría usa la foto de uno de sus productos.
foreach ( array( 'Perfumes de mujer' => 'BP-02', 'Perfumes de hombre' => 'BP-04', 'Cosmética' => 'BP-08', 'Regalos' => 'BP-11' ) as $categoria => $sku ) {
	update_term_meta( $ids_categoria[ $categoria ], 'thumbnail_id', get_post_thumbnail_id( wc_get_product_id_by_sku( $sku ) ) );
}
update_option( 'woocommerce_permalinks', array_merge( (array) get_option( 'woocommerce_permalinks', array() ), array( 'product_base' => '/producto', 'category_base' => 'categoria' ) ) );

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

$portada = implode( "\n\n", array(
	'<section class="portada"><div class="portada-texto"><p class="antetitulo">Puerto de Mazarrón</p><h1>Aromas que saben a mar</h1><p>Perfumes propios inspirados en la costa. Elige el tuyo y pídelo por WhatsApp.</p><p class="portada-botones"><a class="button boton-claro" href="/tienda/">Ver la colección</a><a class="button boton-borde" href="/pedido/">Hacer un pedido</a></p></div></section>',
	'<ul class="pasos"><li><strong>1. Elige</strong><span>Mira la colección y escoge tu aroma.</span></li><li><strong>2. Pide</strong><span>Rellena el formulario y envía el WhatsApp.</span></li><li><strong>3. Recoge</strong><span>Pásate por la tienda y paga allí.</span></li></ul>',
	'<h2 class="titulo-seccion">Explora por categoría</h2>',
	'[product_categories columns="4" hide_empty="1"]',
	'<h2 class="titulo-seccion">La colección</h2>',
	'[products limit="8" columns="4" orderby="menu_order" order="ASC"]',
	'<section class="llamada"><h2>¿Buscas un regalo?</h2><p>Nuestros cofres salen envueltos y listos para entregar.</p><p><a class="button boton-claro" href="/categoria/regalos/">Ver regalos</a></p></section>',
) );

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
