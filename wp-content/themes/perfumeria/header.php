<?php defined( 'ABSPATH' ) || exit; ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>document.documentElement.classList.add('js');</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<p class="franja">Recogida en Puerto de Mazarrón · Pedidos por WhatsApp</p>
<header class="cabecera">
	<div class="ancho">
		<a class="marca" href="<?php echo esc_url( home_url( '/' ) ); ?>">Brisa del Puerto<small>Perfumería</small></a>
		<nav class="menu" id="menu" aria-label="Principal">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'fallback_cb' => false ) ); ?>
		</nav>
		<a class="abrir-carrito" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Abrir el carrito">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2"/></svg>
			<span class="contador"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></span>
		</a>
		<button class="abrir-menu" type="button" aria-controls="menu" aria-expanded="false" aria-label="Abrir el menú">☰</button>
	</div>
</header>
<main id="contenido">
