<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/** Espera $evento_id definido por quien incluya esta plantilla */
$es_pago     = EC_Helpers::es_pago( $evento_id );
$disponibles = EC_Helpers::disponibles( $evento_id );
$agotado     = $disponibles <= 0;
$estado      = EC_Helpers::estado_evento( $evento_id );
$finalizado  = $estado === 'finalizado';
?>
<div class="ec-modal" id="ec-modal-<?php echo esc_attr( $evento_id ); ?>" aria-hidden="true">
	<div class="ec-modal-fondo" data-ec-cerrar></div>
	<div class="ec-modal-contenido" role="dialog" aria-modal="true" aria-labelledby="ec-modal-titulo-<?php echo esc_attr( $evento_id ); ?>">
		<button type="button" class="ec-modal-cerrar" data-ec-cerrar aria-label="<?php esc_attr_e( 'Cerrar', 'eventos-charlas' ); ?>">&times;</button>

		<h3 id="ec-modal-titulo-<?php echo esc_attr( $evento_id ); ?>"><?php _e( 'Reserva tu cupo', 'eventos-charlas' ); ?></h3>
		<p class="ec-modal-evento"><?php echo esc_html( get_the_title( $evento_id ) ); ?></p>

		<form class="ec-form-registro" data-evento-id="<?php echo esc_attr( $evento_id ); ?>">
			<div class="ec-campo">
				<label for="ec_nombre_<?php echo esc_attr( $evento_id ); ?>"><?php _e( 'Nombre completo', 'eventos-charlas' ); ?></label>
				<input type="text" id="ec_nombre_<?php echo esc_attr( $evento_id ); ?>" name="nombre" required>
			</div>
			<div class="ec-campo">
				<label for="ec_telefono_<?php echo esc_attr( $evento_id ); ?>"><?php _e( 'Teléfono', 'eventos-charlas' ); ?></label>
				<input type="tel" id="ec_telefono_<?php echo esc_attr( $evento_id ); ?>" name="telefono" required>
			</div>
			<div class="ec-campo">
				<label for="ec_email_<?php echo esc_attr( $evento_id ); ?>"><?php _e( 'Correo electrónico', 'eventos-charlas' ); ?></label>
				<input type="email" id="ec_email_<?php echo esc_attr( $evento_id ); ?>" name="email" required>
			</div>

			<p class="ec-form-aviso"></p>

			<button type="submit" class="ec-boton ec-boton-primario ec-form-submit" <?php disabled( $agotado || $finalizado ); ?>>
				<?php if ( $es_pago ) : ?>
					<?php printf( __( 'Ir a pagar %s', 'eventos-charlas' ), EC_Helpers::precio_formateado( $evento_id ) ); ?>
				<?php else : ?>
					<?php _e( 'Confirmar mi cupo gratis', 'eventos-charlas' ); ?>
				<?php endif; ?>
			</button>
		</form>

		<div class="ec-form-exito" hidden>
			<span class="ec-form-exito-icono">✅</span>
			<p class="ec-form-exito-mensaje"></p>
		</div>
	</div>
</div>
