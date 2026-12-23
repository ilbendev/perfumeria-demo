<?php
/** Portada. */
defined( 'ABSPATH' ) || exit;
get_header();

$productos = wc_get_products( array( 'status' => 'publish', 'limit' => 100, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
$perfumes  = array_values( array_filter( $productos, fn( $p ) => get_post_meta( $p->get_id(), '_pw_salida', true ) ) );
$destacados = array_slice( $perfumes, 0, 4 );
$recorte   = fn( $p ) => get_theme_file_uri( 'img/frasco-' . strtolower( $p->get_sku() ) . '.webp' );
?>
<section class="hero">
	<canvas aria-hidden="true"></canvas>
	<div class="ancho">
		<div class="entrada">
			<span class="antetitulo">Puerto de Mazarrón</span>
			<h1>Aromas que<br><span class="dorado">saben a mar</span></h1>
			<p>Siete fragancias propias inspiradas en la costa. Elige la tuya y recíbela en tienda tras pedirla por WhatsApp.</p>
			<div class="botones">
				<a class="boton" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Descubrir la colección</a>
				<a class="boton fantasma" href="#esencia">Encuentra tu esencia</a>
			</div>
		</div>
		<div class="escaparate">
			<?php foreach ( array_slice( $perfumes, 0, 3 ) as $i => $p ) : ?>
				<div class="frasco frasco-<?php echo (int) $i + 1; ?>" data-fondo="<?php echo 0 === $i ? 28 : 14; ?>">
					<img src="<?php echo esc_url( $recorte( $p ) ); ?>" alt="<?php echo esc_attr( $p->get_name() ); ?>">
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<div class="cinta" aria-hidden="true"><div>
	<?php for ( $i = 0; $i < 2; $i++ ) : ?>
		<?php foreach ( array( 'Azahar', 'Sal marina', 'Ámbar', 'Bergamota', 'Cedro', 'Lavanda', 'Sándalo', 'Vetiver', 'Peonía' ) as $nota ) : ?>
			<span><?php echo esc_html( $nota ); ?></span>
		<?php endforeach; ?>
	<?php endfor; ?>
</div></div>

<section class="seccion ancho">
	<div class="centrado aparece"><span class="antetitulo">Los más queridos</span><h2>Nuestros imprescindibles</h2></div>
	<div class="rejilla"><?php array_map( 'perfumeria_tarjeta', $destacados ); ?></div>
</section>

<section class="seccion esencia" id="esencia">
	<div class="ancho">
		<div class="centrado aparece"><span class="antetitulo">Pirámide olfativa</span><h2>Encuentra tu esencia</h2></div>
		<div class="pestanas" role="tablist">
			<?php foreach ( $perfumes as $i => $p ) : ?>
				<button type="button" role="tab" aria-selected="<?php echo $i ? 'false' : 'true'; ?>" aria-controls="esencia-<?php echo (int) $p->get_id(); ?>" data-acento="<?php echo esc_attr( get_post_meta( $p->get_id(), '_pw_color', true ) ); ?>">
					<?php echo esc_html( preg_replace( '/ \d+ ml$/', '', $p->get_name() ) ); ?>
				</button>
			<?php endforeach; ?>
		</div>
		<?php foreach ( $perfumes as $i => $p ) : ?>
			<div class="panel-esencia" role="tabpanel" id="esencia-<?php echo (int) $p->get_id(); ?>" <?php echo $i ? 'hidden' : ''; ?>>
				<img src="<?php echo esc_url( $recorte( $p ) ); ?>" alt="<?php echo esc_attr( $p->get_name() ); ?>" loading="lazy">
				<div>
					<h3><?php echo esc_html( $p->get_name() ); ?></h3>
					<p><?php echo esc_html( wp_strip_all_tags( $p->get_description() ) ); ?></p>
					<?php perfumeria_piramide( $p->get_id() ); ?>
					<div class="compra">
						<span class="precio"><?php echo esc_html( PW_Carrito::euros( wc_get_price_to_display( $p ) ) ); ?></span>
						<?php perfumeria_boton( $p, 'Añadir al carrito' ); ?>
					</div>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
</section>

<section class="seccion ancho">
	<div class="centrado aparece"><span class="antetitulo">Explora</span><h2>Para cada piel y cada ocasión</h2></div>
	<div class="mosaico">
		<?php foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) ) as $categoria ) : ?>
			<?php if ( $imagen = get_term_meta( $categoria->term_id, 'thumbnail_id', true ) ) : ?>
				<a class="aparece" href="<?php echo esc_url( get_term_link( $categoria ) ); ?>">
					<?php echo wp_get_attachment_image( $imagen, 'woocommerce_single' ); ?>
					<span><?php echo esc_html( $categoria->name ); ?></span>
				</a>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
</section>

<section class="seccion ancho">
	<ol class="pasos">
		<li class="aparece"><h3>Elige</h3>Añade al carrito lo que quieras.</li>
		<li class="aparece"><h3>Pide por WhatsApp</h3>Deja tu nombre y teléfono y envía el mensaje ya preparado.</li>
		<li class="aparece"><h3>Recoge</h3>Pásate por la tienda y paga al recogerlo.</li>
	</ol>
</section>
<?php
get_footer();
