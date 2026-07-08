<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Ajax {

	public function __construct() {
		add_action( 'wp_ajax_ec_registrar', array( $this, 'registrar' ) );
		add_action( 'wp_ajax_nopriv_ec_registrar', array( $this, 'registrar' ) );

		add_action( 'wp_ajax_ec_filtrar_eventos', array( $this, 'filtrar_eventos' ) );
		add_action( 'wp_ajax_nopriv_ec_filtrar_eventos', array( $this, 'filtrar_eventos' ) );
	}

	private function validar_datos_formulario() {
		$evento_id = isset( $_POST['evento_id'] ) ? absint( $_POST['evento_id'] ) : 0;
		$nombre    = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
		$telefono  = isset( $_POST['telefono'] ) ? sanitize_text_field( wp_unslash( $_POST['telefono'] ) ) : '';
		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		if ( ! $evento_id || get_post_type( $evento_id ) !== EC_CPT ) {
			return new WP_Error( 'evento_invalido', __( 'El evento no es válido.', 'eventos-charlas' ) );
		}
		if ( ! $nombre || ! $telefono || ! is_email( $email ) ) {
			return new WP_Error( 'datos_invalidos', __( 'Por favor completa correctamente nombre, teléfono y correo.', 'eventos-charlas' ) );
		}
		if ( EC_Helpers::disponibles( $evento_id ) <= 0 ) {
			return new WP_Error( 'sin_cupo', __( 'Lo sentimos, ya no hay cupos disponibles para este evento.', 'eventos-charlas' ) );
		}

		return compact( 'evento_id', 'nombre', 'telefono', 'email' );
	}

	public function registrar() {
		check_ajax_referer( 'ec_nonce', 'nonce' );

		$datos = $this->validar_datos_formulario();
		if ( is_wp_error( $datos ) ) {
			wp_send_json_error( array( 'mensaje' => $datos->get_error_message() ) );
		}
		extract( $datos );

		$usa_wc = EC_Helpers::usa_woocommerce( $evento_id );

		if ( $usa_wc ) {
			$product_id = (int) get_post_meta( $evento_id, '_ec_product_id', true );
			if ( ! $product_id || ! wc_get_product( $product_id ) ) {
				wp_send_json_error( array( 'mensaje' => __( 'Este evento no tiene un producto de pago configurado. Contacta al organizador.', 'eventos-charlas' ) ) );
			}

			// Reservamos el cupo como "pendiente" mientras el usuario completa el pago.
			$inscripcion_id = EC_DB::insertar( array(
				'evento_id' => $evento_id,
				'nombre'    => $nombre,
				'telefono'  => $telefono,
				'email'     => $email,
				'estado'    => 'pendiente',
				'tipo_pago' => 'pagado',
				'monto'     => EC_Helpers::precio( $evento_id ),
			) );

			WC()->cart->empty_cart();
			$agregado = WC()->cart->add_to_cart( $product_id, 1, 0, array(), array(
				'ec_evento_id'      => $evento_id,
				'ec_nombre'         => $nombre,
				'ec_telefono'       => $telefono,
				'ec_email'          => $email,
				'ec_inscripcion_id' => $inscripcion_id,
			) );

			if ( ! $agregado ) {
				EC_DB::actualizar( $inscripcion_id, array( 'estado' => 'cancelado' ) );
				wp_send_json_error( array( 'mensaje' => __( 'No se pudo iniciar el proceso de pago. Intenta nuevamente.', 'eventos-charlas' ) ) );
			}

			wp_send_json_success( array(
				'tipo'         => 'redirigir_checkout',
				'checkout_url' => wc_get_checkout_url(),
			) );
		}

		// Evento gratuito, o pago gestionado manualmente por el organizador.
		$es_pago = EC_Helpers::es_pago( $evento_id );

		$inscripcion_id = EC_DB::insertar( array(
			'evento_id' => $evento_id,
			'nombre'    => $nombre,
			'telefono'  => $telefono,
			'email'     => $email,
			'estado'    => $es_pago ? 'pendiente' : 'confirmado',
			'tipo_pago' => $es_pago ? 'pendiente_manual' : 'gratis',
			'monto'     => $es_pago ? EC_Helpers::precio( $evento_id ) : 0,
		) );

		if ( ! $es_pago ) {
			EC_Emails::enviar_confirmacion( $evento_id, $nombre, $email );
		}

		wp_send_json_success( array(
			'tipo'    => 'confirmado',
			'mensaje' => $es_pago
				? __( '¡Registro recibido! El organizador se pondrá en contacto contigo para coordinar el pago y confirmar tu cupo.', 'eventos-charlas' )
				: __( '¡Listo! Te hemos enviado un correo de confirmación con los detalles del evento.', 'eventos-charlas' ),
		) );
	}

	public function filtrar_eventos() {
		check_ajax_referer( 'ec_nonce', 'nonce' );
		$estado = isset( $_POST['estado'] ) ? sanitize_key( $_POST['estado'] ) : 'proximo';
		$eventos = EC_Helpers::consultar_eventos_por_estado( $estado );

		ob_start();
		if ( $eventos ) {
			foreach ( $eventos as $evento ) {
				include EC_PLUGIN_DIR . 'templates/content-archive-evento.php';
			}
		} else {
			echo '<p class="ec-sin-eventos">' . esc_html__( 'No hay eventos en esta categoría por el momento.', 'eventos-charlas' ) . '</p>';
		}
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}
}
