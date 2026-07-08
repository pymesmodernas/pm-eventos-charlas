<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Cron {

	const HOOK = 'ec_limpiar_pendientes';

	public function __construct() {
		add_action( self::HOOK, array( __CLASS__, 'ejecutar' ) );
	}

	public static function activar() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 900, 'hourly', self::HOOK );
		}
	}

	public static function desactivar() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	public static function ejecutar() {
		EC_DB::limpiar_pendientes_expirados( 30 );
	}
}
