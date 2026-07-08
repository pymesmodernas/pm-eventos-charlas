<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** @var WP_Post $evento */
$estado      = EC_Helpers::estado_evento( $evento->ID );
$disponibles = EC_Helpers::disponibles( $evento->ID );
$capacidad   = EC_Helpers::capacidad( $evento->ID );
$agotado     = $disponibles <= 0;
$portada     = get_the_post_thumbnail_url( $evento->ID, 'medium_large' );
$tipos       = get_the_terms( $evento->ID, EC_TAX );
?>
<article class="ec-card">
	<a href="<?php echo esc_url( get_permalink( $evento->ID ) ); ?>" class="ec-card-imagen-link">
		<div class="ec-card-imagen" style="<?php echo $portada ? 'background-image:url(' . esc_url( $portada ) . ');' : ''; ?>">
			<?php if ( ! $portada ) : ?><span class="ec-card-imagen-placeholder">📅</span><?php endif; ?>
			<span class="ec-badge ec-badge-<?php echo esc_attr( $estado ); ?> ec-badge-flotante"><?php echo esc_html( EC_Helpers::etiqueta_estado( $estado ) ); ?></span>
		</div>
	</a>
	<div class="ec-card-cuerpo">
		<?php if ( $tipos && ! is_wp_error( $tipos ) ) : ?>
			<span class="ec-card-tipo"><?php echo esc_html( $tipos[0]->name ); ?></span>
		<?php endif; ?>
		<h3 class="ec-card-titulo"><a href="<?php echo esc_url( get_permalink( $evento->ID ) ); ?>"><?php echo esc_html( get_the_title( $evento->ID ) ); ?></a></h3>

		<ul class="ec-card-meta">
			<li>🗓️ <?php echo esc_html( EC_Helpers::fecha_legible( $evento->ID ) ); ?></li>
			<li>🕒 <?php echo esc_html( EC_Helpers::rango_horario( $evento->ID ) ); ?></li>
			<li>📍 <?php echo esc_html( EC_Helpers::lugar( $evento->ID ) ?: __( 'Por confirmar', 'eventos-charlas' ) ); ?></li>
		</ul>

		<div class="ec-card-pie">
			<span class="ec-card-precio"><?php echo esc_html( EC_Helpers::precio_formateado( $evento->ID ) ); ?></span>
			<?php if ( $agotado ) : ?>
				<span class="ec-cupos-agotados"><?php _e( 'Cupos agotados', 'eventos-charlas' ); ?></span>
			<?php else : ?>
				<span class="ec-cupos-disponibles"><?php printf( _n( '%d cupo disponible', '%d cupos disponibles', $disponibles, 'eventos-charlas' ), $disponibles ); ?></span>
			<?php endif; ?>
		</div>

		<a href="<?php echo esc_url( get_permalink( $evento->ID ) ); ?>" class="ec-boton ec-boton-secundario ec-card-cta">
			<?php echo $estado === 'finalizado' ? esc_html__( 'Ver detalles', 'eventos-charlas' ) : esc_html__( 'Ver evento y reservar', 'eventos-charlas' ); ?>
		</a>
	</div>
</article>
