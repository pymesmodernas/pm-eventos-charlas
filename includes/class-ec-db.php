<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Maneja la tabla personalizada de inscripciones a eventos.
 * Se usa tabla propia (en vez de comentarios/CPT) porque necesitamos
 * consultas rápidas de cupos ocupados/disponibles y filtros por estado.
 */
class EC_DB {

	public static function tabla() {
		global $wpdb;
		return $wpdb->prefix . EC_TABLE;
	}

	public static function crear_tabla() {
		global $wpdb;
		$tabla           = self::tabla();
		$charset_collate = $wpdb->get_charset_collate();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sql = "CREATE TABLE {$tabla} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			evento_id BIGINT(20) UNSIGNED NOT NULL,
			nombre VARCHAR(191) NOT NULL,
			telefono VARCHAR(60) NOT NULL,
			email VARCHAR(191) NOT NULL,
			estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
			tipo_pago VARCHAR(20) NOT NULL DEFAULT 'gratis',
			monto DECIMAL(10,2) NOT NULL DEFAULT 0,
			order_id BIGINT(20) UNSIGNED DEFAULT NULL,
			notas TEXT NULL,
			creado_en DATETIME NOT NULL,
			actualizado_en DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY evento_id (evento_id),
			KEY estado (estado),
			KEY order_id (order_id)
		) {$charset_collate};";

		dbDelta( $sql );
	}

	public static function insertar( $datos ) {
		global $wpdb;
		$ahora = current_time( 'mysql' );
		$defaults = array(
			'estado'    => 'pendiente',
			'tipo_pago' => 'gratis',
			'monto'     => 0,
			'order_id'  => null,
			'notas'     => '',
			'creado_en'      => $ahora,
			'actualizado_en' => $ahora,
		);
		$datos = wp_parse_args( $datos, $defaults );
		$wpdb->insert( self::tabla(), $datos );
		return $wpdb->insert_id;
	}

	public static function actualizar( $id, $datos ) {
		global $wpdb;
		$datos['actualizado_en'] = current_time( 'mysql' );
		return $wpdb->update( self::tabla(), $datos, array( 'id' => $id ) );
	}

	public static function obtener( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::tabla() . " WHERE id = %d", $id ) );
	}

	public static function obtener_por_evento( $evento_id, $estados = null ) {
		global $wpdb;
		$sql = "SELECT * FROM " . self::tabla() . " WHERE evento_id = %d";
		$args = array( $evento_id );
		if ( $estados ) {
			$placeholders = implode( ',', array_fill( 0, count( $estados ), '%s' ) );
			$sql .= " AND estado IN ($placeholders)";
			$args = array_merge( $args, $estados );
		}
		$sql .= " ORDER BY creado_en DESC";
		return $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
	}

	public static function contar_ocupados( $evento_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM " . self::tabla() . " WHERE evento_id = %d AND estado IN ('confirmado','pendiente')",
			$evento_id
		) );
	}

	public static function contar_confirmados( $evento_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(*) FROM " . self::tabla() . " WHERE evento_id = %d AND estado = 'confirmado'",
			$evento_id
		) );
	}

	public static function buscar_por_order_evento( $order_id, $evento_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM " . self::tabla() . " WHERE order_id = %d AND evento_id = %d LIMIT 1",
			$order_id, $evento_id
		) );
	}

	public static function todas( $args = array() ) {
		global $wpdb;
		$sql    = "SELECT * FROM " . self::tabla() . " WHERE 1=1";
		$params = array();

		if ( ! empty( $args['evento_id'] ) ) {
			$sql     .= " AND evento_id = %d";
			$params[] = $args['evento_id'];
		}
		if ( ! empty( $args['estado'] ) ) {
			$sql     .= " AND estado = %s";
			$params[] = $args['estado'];
		}
		if ( ! empty( $args['buscar'] ) ) {
			$sql     .= " AND (nombre LIKE %s OR email LIKE %s OR telefono LIKE %s)";
			$like     = '%' . $wpdb->esc_like( $args['buscar'] ) . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		$sql .= " ORDER BY creado_en DESC";

		if ( ! empty( $args['limite'] ) ) {
			$sql     .= " LIMIT %d OFFSET %d";
			$params[] = (int) $args['limite'];
			$params[] = (int) ( isset( $args['offset'] ) ? $args['offset'] : 0 );
		}

		if ( $params ) {
			return $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
		}
		return $wpdb->get_results( $sql );
	}

	/** Elimina reservas "pendiente" de eventos pagados que quedaron abandonadas en el checkout. */
	public static function limpiar_pendientes_expirados( $minutos = 30 ) {
		global $wpdb;
		// creado_en se guarda con current_time('mysql') (hora local de WordPress),
		// así que el límite debe calcularse con la misma referencia para comparar
		// correctamente (evita el mismo desfase de zona horaria que en estado_evento()).
		$limite = date( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( $minutos * 60 ) );
		$wpdb->query( $wpdb->prepare(
			"UPDATE " . self::tabla() . " SET estado = 'cancelado', actualizado_en = %s
			 WHERE estado = 'pendiente' AND tipo_pago = 'pagado' AND creado_en < %s",
			current_time( 'mysql' ), $limite
		) );
	}
}
