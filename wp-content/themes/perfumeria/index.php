<?php
/** Páginas, entradas, búsqueda y error 404. */
defined( 'ABSPATH' ) || exit;
get_header();

if ( is_404() || is_search() || ! have_posts() ) :
	$encontrados = is_search() ? wc_get_products( array( 'status' => 'publish', 'limit' => 100, 's' => get_search_query( false ) ) ) : array();
	?>
	<header class="encabezado ancho">
		<h1><?php echo esc_html( is_search() ? 'Resultados de «' . get_search_query( false ) . '»' : 'Página no encontrada' ); ?></h1>
	</header>
	<div class="ancho pagina centrado">
		<?php if ( $encontrados ) : ?>
			<div class="rejilla"><?php array_map( 'perfumeria_tarjeta', $encontrados ); ?></div>
		<?php else : ?>
			<p><?php echo esc_html( is_search() ? 'No hay productos que coincidan.' : 'El aroma que buscas se ha evaporado.' ); ?></p>
			<p><a class="boton" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Ver la colección</a></p>
		<?php endif; ?>
	</div>
	<?php
else :
	$amplio = function_exists( 'is_cart' ) && ( is_cart() || is_page( 'pedido' ) );
	while ( have_posts() ) :
		the_post();
		?>
		<header class="encabezado ancho"><h1><?php the_title(); ?></h1></header>
		<div class="ancho pagina"><div class="contenido<?php echo $amplio ? ' amplio' : ''; ?>"><?php the_content(); ?></div></div>
		<?php
	endwhile;
endif;
get_footer();
