<?php defined( 'ABSPATH' ) || exit; ?>
</main>
<footer class="pie-web">
	<div class="ancho">
		<div>
			<span class="marca">Brisa del Puerto</span>
			<p>Perfumes, cosmética y regalos junto al mar. Tienda de demostración: productos y marcas ficticios.</p>
		</div>
		<ul>
			<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Colección</a></li>
			<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>">Carrito</a></li>
			<li><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Política de privacidad</a></li>
		</ul>
		<p>Puerto de Mazarrón, Murcia<br>De lunes a sábado<br>10:00–14:00 y 17:00–20:30</p>
	</div>
</footer>

<div class="velo"></div>
<aside class="cajon" role="dialog" aria-modal="true" aria-labelledby="cajon-titulo">
	<header><h2 id="cajon-titulo">Tu carrito</h2><button type="button" class="cerrar" aria-label="Cerrar">×</button></header>
	<ul></ul>
	<footer>
		<p><span>Total</span><strong class="total">0,00 €</strong></p>
		<a class="button finalizar" href="<?php echo esc_url( PW_Carrito::url_pedido() ); ?>">Finalizar por WhatsApp</a>
	</footer>
</aside>
<div class="aviso" role="status" aria-live="polite"></div>
<?php wp_footer(); ?>
</body>
</html>
