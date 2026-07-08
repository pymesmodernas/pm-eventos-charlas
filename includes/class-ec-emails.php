<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Emails {

	public static function enviar_confirmacion( $evento_id, $nombre, $email ) {
		$settings = get_option( 'ec_settings', array() );

		$mensaje_raw = EC_Helpers::mensaje_confirmacion_raw( $evento_id );
		if ( ! $mensaje_raw ) {
			$mensaje_raw = __( "Hola {nombre},\n\nGracias por inscribirte a \"{evento}\".\n\nFecha: {fecha}\nHora: {hora}\nLugar: {lugar}", 'eventos-charlas' );
		}

		$cuerpo  = EC_Helpers::reemplazar_placeholders( $mensaje_raw, $evento_id, $nombre );
		$cuerpo  = wpautop( $cuerpo );
		$asunto  = sprintf( __( 'Confirmación de tu inscripción: %s', 'eventos-charlas' ), get_the_title( $evento_id ) );

		$remitente_nombre = ! empty( $settings['remitente_nombre'] ) ? $settings['remitente_nombre'] : get_bloginfo( 'name' );
		$remitente_email  = ! empty( $settings['remitente_email'] ) ? $settings['remitente_email'] : get_bloginfo( 'admin_email' );

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			sprintf( 'From: %s <%s>', $remitente_nombre, $remitente_email ),
		);

		$html = self::envoltura_html( $asunto, $cuerpo, $evento_id );

		$enviado = wp_mail( $email, $asunto, $html, $headers );

		if ( ! empty( $settings['aviso_admin'] ) ) {
			self::notificar_admin( $evento_id, $nombre, $email );
		}

		return $enviado;
	}

	public static function notificar_admin( $evento_id, $nombre, $email ) {
		$settings = get_option( 'ec_settings', array() );
		$admin_email = ! empty( $settings['remitente_email'] ) ? $settings['remitente_email'] : get_bloginfo( 'admin_email' );

		$asunto = sprintf( __( 'Nueva inscripción: %s', 'eventos-charlas' ), get_the_title( $evento_id ) );
		$cuerpo = sprintf(
			__( "Se ha registrado un nuevo asistente.\n\nEvento: %s\nNombre: %s\nCorreo: %s\n\nRevisa el detalle en el dashboard de Eventos.", 'eventos-charlas' ),
			get_the_title( $evento_id ), $nombre, $email
		);
		wp_mail( $admin_email, $asunto, $cuerpo );
	}

	private static function envoltura_html( $titulo, $cuerpo_html, $evento_id ) {
		$settings = get_option( 'ec_settings', array() );
		$color    = ! empty( $settings['color_primario'] ) ? $settings['color_primario'] : '#5b3df0';
		$portada  = get_the_post_thumbnail_url( $evento_id, 'medium' );

		ob_start();
		?>
		<div style="max-width:560px;margin:0 auto;font-family:Arial,Helvetica,sans-serif;color:#222;">
			<?php if ( $portada ) : ?>
				<img src="<?php echo esc_url( $portada ); ?>" style="width:100%;border-radius:8px;margin-bottom:16px;" alt="">
			<?php endif; ?>
			<h2 style="color:<?php echo esc_attr( $color ); ?>;margin-bottom:8px;"><?php echo esc_html( $titulo ); ?></h2>
			<div style="font-size:15px;line-height:1.6;"><?php echo $cuerpo_html; ?></div>
			<hr style="margin:24px 0;border:none;border-top:1px solid #eee;">
			<p style="font-size:12px;color:#888;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		</div>
		<?php
		return ob_get_clean();
	}
}
