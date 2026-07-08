<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Helpers {

	/** Devuelve 'proximo' | 'en_curso' | 'finalizado' según fecha/hora del evento. */
	public static function estado_evento( $evento_id ) {
		$fecha       = get_post_meta( $evento_id, '_ec_fecha', true );
		$hora_inicio = get_post_meta( $evento_id, '_ec_hora_inicio', true ) ?: '00:00';
		$hora_fin    = get_post_meta( $evento_id, '_ec_hora_fin', true );

		if ( ! $fecha ) return 'proximo';

		$inicio_ts = self::marca_tiempo( $fecha, $hora_inicio );
		$fin_ts    = $hora_fin ? self::marca_tiempo( $fecha, $hora_fin ) : ( $inicio_ts + 2 * HOUR_IN_SECONDS );

		// Comparamos contra la hora real (UTC), ya que $inicio_ts/$fin_ts se
		// calcularon convirtiendo la hora local del evento a UTC. Mezclar
		// current_time('timestamp') con strtotime() aquí produce resultados
		// incorrectos si la zona horaria de WordPress no es UTC.
		$ahora = time();

		if ( $ahora < $inicio_ts )  return 'proximo';
		if ( $ahora <= $fin_ts )    return 'en_curso';
		return 'finalizado';
	}

	/**
	 * Convierte una fecha (Y-m-d) y hora (H:i) del evento —expresadas en la
	 * zona horaria configurada en Ajustes → Generales— a un timestamp UTC
	 * comparable de forma segura contra time().
	 */
	private static function marca_tiempo( $fecha, $hora ) {
		try {
			$dt = new DateTime( $fecha . ' ' . $hora, wp_timezone() );
			return $dt->getTimestamp();
		} catch ( Exception $e ) {
			return strtotime( $fecha . ' ' . $hora );
		}
	}

	public static function etiqueta_estado( $estado ) {
		$mapa = array(
			'proximo'    => __( 'Próximo', 'eventos-charlas' ),
			'en_curso'   => __( 'En curso', 'eventos-charlas' ),
			'finalizado' => __( 'Finalizado', 'eventos-charlas' ),
		);
		return isset( $mapa[ $estado ] ) ? $mapa[ $estado ] : $estado;
	}

	public static function fecha_legible( $evento_id ) {
		$fecha = get_post_meta( $evento_id, '_ec_fecha', true );
		if ( ! $fecha ) return '';
		$ts = strtotime( $fecha );
		return date_i18n( 'j \d\e F \d\e Y', $ts );
	}

	public static function rango_horario( $evento_id ) {
		$inicio = get_post_meta( $evento_id, '_ec_hora_inicio', true );
		$fin    = get_post_meta( $evento_id, '_ec_hora_fin', true );
		if ( $inicio && $fin ) {
			return sprintf( '%s - %s', self::formatear_hora( $inicio ), self::formatear_hora( $fin ) );
		}
		return $inicio ? self::formatear_hora( $inicio ) : '';
	}

	public static function formatear_hora( $hora24 ) {
		$ts = strtotime( $hora24 );
		return $ts ? date_i18n( 'g:i a', $ts ) : $hora24;
	}

	public static function capacidad( $evento_id ) {
		return (int) get_post_meta( $evento_id, '_ec_capacidad', true );
	}

	public static function ocupados( $evento_id ) {
		return EC_DB::contar_ocupados( $evento_id );
	}

	public static function disponibles( $evento_id ) {
		$disponibles = self::capacidad( $evento_id ) - self::ocupados( $evento_id );
		return max( 0, $disponibles );
	}

	public static function es_pago( $evento_id ) {
		return (float) get_post_meta( $evento_id, '_ec_precio', true ) > 0;
	}

	public static function precio( $evento_id ) {
		return (float) get_post_meta( $evento_id, '_ec_precio', true );
	}

	public static function usa_woocommerce( $evento_id ) {
		return self::es_pago( $evento_id ) && get_post_meta( $evento_id, '_ec_vender_woocommerce', true ) === '1' && class_exists( 'WooCommerce' );
	}

	public static function precio_formateado( $evento_id ) {
		$precio = self::precio( $evento_id );
		if ( $precio <= 0 ) return __( 'Gratuito', 'eventos-charlas' );
		if ( function_exists( 'wc_price' ) ) return wp_strip_all_tags( wc_price( $precio ) );
		return number_format( $precio, 2 );
	}

	public static function lugar( $evento_id ) {
		return get_post_meta( $evento_id, '_ec_lugar', true );
	}

	public static function modalidad( $evento_id ) {
		return get_post_meta( $evento_id, '_ec_modalidad', true ) ?: 'presencial';
	}

	public static function enlace_virtual( $evento_id ) {
		return get_post_meta( $evento_id, '_ec_enlace_virtual', true );
	}

	public static function recomendaciones( $evento_id ) {
		return get_post_meta( $evento_id, '_ec_recomendaciones', true );
	}

	public static function mensaje_confirmacion_raw( $evento_id ) {
		return get_post_meta( $evento_id, '_ec_mensaje_confirmacion', true );
	}

	/** Reemplaza placeholders {nombre}, {evento}, {fecha}, {hora}, {lugar}, {enlace_virtual}, {recomendaciones} */
	public static function reemplazar_placeholders( $texto, $evento_id, $nombre = '' ) {
		$placeholders = array(
			'{nombre}'          => $nombre,
			'{evento}'          => get_the_title( $evento_id ),
			'{fecha}'           => self::fecha_legible( $evento_id ),
			'{hora}'            => self::rango_horario( $evento_id ),
			'{lugar}'           => self::lugar( $evento_id ) ?: __( 'Por confirmar', 'eventos-charlas' ),
			'{enlace_virtual}'  => self::enlace_virtual( $evento_id ),
			'{recomendaciones}' => self::recomendaciones( $evento_id ),
		);
		return strtr( $texto, $placeholders );
	}

	public static function consultar_eventos_por_estado( $estado = 'todos', $args_extra = array() ) {
		$args = wp_parse_args( $args_extra, array(
			'post_type'      => EC_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => '_ec_fecha',
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
		) );

		$query   = new WP_Query( $args );
		$eventos = array();

		foreach ( $query->posts as $post ) {
			$estado_evento = self::estado_evento( $post->ID );
			if ( $estado === 'todos' || $estado === $estado_evento ) {
				$eventos[] = $post;
			}
		}

		if ( $estado === 'finalizado' ) {
			$eventos = array_reverse( $eventos ); // más recientes primero
		}

		return $eventos;
	}
}
