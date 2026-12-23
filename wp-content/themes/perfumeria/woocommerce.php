<?php
/** Tienda, categorías y ficha de producto. */
defined( 'ABSPATH' ) || exit;
get_header();

if ( is_product() ) :
	$p = wc_get_product( get_the_ID() );
	?>
	<article class="ancho">
		<div class="ficha">
			<figure><?php echo wp_kses_post( $p->get_image( 'full' ) ); ?></figure>
			<div>
				<span class="antetitulo"><?php echo esc_html( wp_strip_all_tags( wc_get_product_category_list( $p->get_id() ) ) ); ?></span>
				<h1><?php echo esc_html( $p->get_name() ); ?></h1>
				<span class="precio"><?php echo esc_html( PW_Carrito::euros( wc_get_price_to_display( $p ) ) ); ?></span>
				<p><?php echo esc_html( wp_strip_all_tags( $p->get_description() ) ); ?></p>
				<?php perfumeria_piramide( $p->get_id() ); ?>
				<?php if ( $p->is_in_stock() ) : ?>
					<form class="compra" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>" data-compra="<?php echo (int) $p->get_id(); ?>">
						<input type="hidden" name="add-to-cart" value="<?php echo (int) $p->get_id(); ?>">
						<label class="oculto" for="cantidad">Cantidad</label>
						<input type="number" id="cantidad" name="quantity" value="1" min="1" max="<?php echo (int) min( PW_Carrito::MAX_CANTIDAD, $p->get_stock_quantity() ?? PW_Carrito::MAX_CANTIDAD ); ?>">
						<button type="submit">Añadir al carrito</button>
					</form>
				<?php else : ?>
					<p>Agotado por ahora.</p>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<section class="seccion ancho">
		<h2 class="centrado">También te puede gustar</h2>
		<div class="rejilla"><?php array_map( 'perfumeria_tarjeta', array_map( 'wc_get_product', wc_get_related_products( $p->get_id(), 4 ) ) ); ?></div>
	</section>
	<?php
else :
	$termino   = is_product_category() ? get_queried_object() : null;
	$consulta  = array( 'status' => 'publish', 'limit' => 100, 'orderby' => 'menu_order', 'order' => 'ASC' );
	if ( $termino ) {
		$consulta['category'] = array( $termino->slug );
	}
	if ( is_search() ) {
		$consulta['s'] = get_search_query( false );
	}
	?>
	<header class="encabezado ancho">
		<span class="antetitulo">Brisa del Puerto</span>
		<h1><?php echo esc_html( $termino ? $termino->name : 'La colección' ); ?></h1>
	</header>
	<section class="ancho pagina">
		<?php if ( ! $termino ) : ?>
			<div class="filtros">
				<button type="button" data-filtro="" aria-pressed="true">Todo</button>
				<?php foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $c ) : ?>
					<?php if ( 'uncategorized' !== $c->slug && 'sin-categorizar' !== $c->slug ) : ?>
						<button type="button" data-filtro="<?php echo esc_attr( sanitize_title( $c->name ) ); ?>" aria-pressed="false"><?php echo esc_html( $c->name ); ?></button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="rejilla"><?php array_map( 'perfumeria_tarjeta', wc_get_products( $consulta ) ); ?></div>
	</section>
	<?php
endif;
get_footer();
