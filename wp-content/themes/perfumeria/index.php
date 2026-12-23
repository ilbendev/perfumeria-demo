<?php
/** Páginas y entradas. */
defined( 'ABSPATH' ) || exit;
get_header();
$amplio = function_exists( 'is_cart' ) && ( is_cart() || is_page( 'pedido' ) );
while ( have_posts() ) :
	the_post();
	?>
	<header class="encabezado ancho"><h1><?php the_title(); ?></h1></header>
	<div class="ancho pagina"><div class="contenido<?php echo $amplio ? ' amplio' : ''; ?>"><?php the_content(); ?></div></div>
	<?php
endwhile;
get_footer();
