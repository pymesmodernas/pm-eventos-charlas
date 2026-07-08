<?php
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

while ( have_posts() ) : the_post();
	$evento_id   = get_the_ID();
	$estado      = EC_Helpers::estado_evento( $evento_id );
	$capacidad   = EC_Helpers::capacidad( $evento_id );
	$ocupados    = EC_Helpers::ocupados( $evento_id );
	$disponibles = EC_Helpers::disponibles( $evento_id );
	$agotado     = $disponibles <= 0;
	$finalizado  = $estado === 'finalizado';
	$es_pago     = EC_Helpers::es_pago( $evento_id );
	$portada     = get_the_post_thumbnail_url( $evento_id, 'full' );
	$recomendaciones = EC_Helpers::recomendaciones( $evento_id );
	?>
	<div class="ec-single">
		<div class="ec-single-hero" style="<?php echo $portada ? 'background-image:url(' . esc_url( $portada ) . ');' : ''; ?>">
			<div class="ec-single-hero-overlay">
				<span class="ec-badge ec-badge-<?php echo esc_attr( $estado ); ?>"><?php echo esc_html( EC_Helpers::etiqueta_estado( $estado ) ); ?></span>
				<h1><?php the_title(); ?></h1>
				<ul class="ec-single-meta">
					<li>🗓️ <?php echo esc_html( EC_Helpers::fecha_legible( $evento_id ) ); ?></li>
					<li>🕒 <?php echo esc_html( EC_Helpers::rango_horario( $evento_id ) ); ?></li>
					<li>📍 <?php echo esc_html( EC_Helpers::lugar( $evento_id ) ?: __( 'Por confirmar', 'eventos-charlas' ) ); ?></li>
				</ul>
			</div>
		</div>

		<div class="ec-single-body">
			<div class="ec-single-columna-principal">
				<h2><?php _e( 'Sobre este evento', 'eventos-charlas' ); ?></h2>
				<div class="ec-single-descripcion"><?php the_content(); ?></div>

				<?php if ( $recomendaciones ) : ?>
					<div class="ec-single-recomendaciones">
						<h3>📋 <?php _e( 'Recomendaciones antes de asistir', 'eventos-charlas' ); ?></h3>
						<div><?php echo wp_kses_post( wpautop( $recomendaciones ) ); ?></div>
					</div>
				<?php endif; ?>

				<?php if ( EC_Helpers::modalidad( $evento_id ) === 'online' && EC_Helpers::enlace_virtual( $evento_id ) && ! $finalizado ) : ?>
					<p class="ec-single-nota">💻 <?php _e( 'Este es un evento en línea. El enlace de acceso se enviará a tu correo tras confirmar tu inscripción.', 'eventos-charlas' ); ?></p>
				<?php endif; ?>
			</div>

			<aside class="ec-single-tarjeta-reserva">
				<div class="ec-precio-destacado"><?php echo esc_html( EC_Helpers::precio_formateado( $evento_id ) ); ?></div>

				<ul class="ec-resumen-tarjeta">
					<li><span><?php _e( 'Capacidad', 'eventos-charlas' ); ?></span><strong><?php echo esc_html( $capacidad ); ?></strong></li>
					<li><span><?php _e( 'Cupos ocupados', 'eventos-charlas' ); ?></span><strong><?php echo esc_html( $ocupados ); ?></strong></li>
					<li><span><?php _e( 'Cupos disponibles', 'eventos-charlas' ); ?></span><strong><?php echo esc_html( $disponibles ); ?></strong></li>
				</ul>
				<div class="ec-barra-cupos"><div class="ec-barra-cupos-fill" style="width:<?php echo esc_attr( $capacidad ? min(100, round($ocupados/$capacidad*100)) : 0 ); ?>%"></div></div>

				<?php if ( $finalizado ) : ?>
					<button class="ec-boton ec-boton-primario" disabled><?php _e( 'Este evento ya finalizó', 'eventos-charlas' ); ?></button>
				<?php elseif ( $agotado ) : ?>
					<button class="ec-boton ec-boton-primario" disabled><?php _e( 'Cupos agotados', 'eventos-charlas' ); ?></button>
				<?php else : ?>
					<button type="button" class="ec-boton ec-boton-primario ec-abrir-modal" data-modal="ec-modal-<?php echo esc_attr( $evento_id ); ?>">
						<?php echo $es_pago ? esc_html__( 'Reservar mi entrada', 'eventos-charlas' ) : esc_html__( 'Reservar cupo gratis', 'eventos-charlas' ); ?>
					</button>
					<p class="ec-single-garantia"><?php _e( 'Recibirás un correo de confirmación con todos los detalles.', 'eventos-charlas' ); ?></p>
				<?php endif; ?>
			</aside>
		</div>
	</div>

	<?php if ( ! $finalizado && ! $agotado ) : ?>
		<?php include EC_PLUGIN_DIR . 'templates/modal-registro.php'; ?>
	<?php endif; ?>

<?php endwhile; ?>

<?php get_footer(); ?>
