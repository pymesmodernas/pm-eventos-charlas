<?php
/**
 * Plugin Name: Eventos & Charlas
 * Plugin URI: https://pymesmodernas.com
 * Description: Gestión completa de eventos, charlas empresariales y asesorías personalizadas: registro de eventos, página de archivo, inscripciones gratuitas y venta de entradas vía WooCommerce, mensajes de confirmación personalizables y dashboard administrativo.
 * Version: 1.0.0
 * Author: Pymes Modernas
 * Author URI: https://pymesmodernas.com
 * Text Domain: eventos-charlas
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'EC_PLUGIN_FILE', __FILE__ );
define( 'EC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'EC_VERSION', '1.0.0' );
define( 'EC_CPT', 'ec_evento' );
define( 'EC_TAX', 'ec_tipo_evento' );
define( 'EC_TABLE', 'ec_inscripciones' );

require_once EC_PLUGIN_DIR . 'includes/class-ec-db.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-cpt.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-helpers.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-metaboxes.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-emails.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-woocommerce.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-ajax.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-shortcodes.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-admin.php';
require_once EC_PLUGIN_DIR . 'includes/class-ec-cron.php';

final class Eventos_Charlas_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		register_activation_hook( EC_PLUGIN_FILE, array( $this, 'activar' ) );
		register_deactivation_hook( EC_PLUGIN_FILE, array( $this, 'desactivar' ) );

		add_action( 'plugins_loaded', array( $this, 'cargar_textdomain' ) );
		add_action( 'init', array( 'EC_CPT', 'registrar' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets_publicos' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets_admin' ) );
		add_filter( 'template_include', array( $this, 'plantilla_single_evento' ) );

		new EC_Metaboxes();
		new EC_Woocommerce();
		new EC_Ajax();
		new EC_Shortcodes();
		new EC_Admin();
		new EC_Cron();
	}

	public function activar() {
		EC_CPT::registrar();
		EC_DB::crear_tabla();
		EC_Cron::activar();
		if ( ! get_option( 'ec_settings' ) ) {
			update_option( 'ec_settings', array(
				'remitente_nombre' => get_bloginfo( 'name' ),
				'remitente_email'  => get_bloginfo( 'admin_email' ),
				'color_primario'   => '#5b3df0',
				'aviso_admin'      => 1,
				'pagina_archivo'   => 0,
			) );
		}
		flush_rewrite_rules();
	}

	public function desactivar() {
		EC_Cron::desactivar();
		flush_rewrite_rules();
	}

	public function cargar_textdomain() {
		load_plugin_textdomain( 'eventos-charlas', false, dirname( plugin_basename( EC_PLUGIN_FILE ) ) . '/languages' );
	}

	public function assets_publicos() {
		wp_enqueue_style( 'ec-frontend', EC_PLUGIN_URL . 'assets/css/ec-frontend.css', array(), EC_VERSION );
		wp_enqueue_script( 'ec-frontend', EC_PLUGIN_URL . 'assets/js/ec-frontend.js', array( 'jquery' ), EC_VERSION, true );

		$settings = get_option( 'ec_settings', array() );

		wp_localize_script( 'ec-frontend', 'EC_Data', array(
			'ajax_url'      => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'ec_nonce' ),
			'color'         => isset( $settings['color_primario'] ) ? $settings['color_primario'] : '#5b3df0',
			'texto_cargando'=> __( 'Procesando...', 'eventos-charlas' ),
			'texto_error'   => __( 'Ocurrió un error, por favor intenta de nuevo.', 'eventos-charlas' ),
		) );

		wp_add_inline_style( 'ec-frontend', ':root{--ec-color-primario:' . esc_html( isset( $settings['color_primario'] ) ? $settings['color_primario'] : '#5b3df0' ) . ';}' );
	}

	public function assets_admin( $hook ) {
		global $post_type;
		$es_pantalla_ec = ( $post_type === EC_CPT ) || strpos( $hook, 'ec-' ) !== false || strpos( $hook, 'eventos-charlas' ) !== false;
		if ( $es_pantalla_ec ) {
			wp_enqueue_style( 'ec-admin', EC_PLUGIN_URL . 'assets/css/ec-admin.css', array(), EC_VERSION );
			wp_enqueue_script( 'ec-admin', EC_PLUGIN_URL . 'assets/js/ec-admin.js', array( 'jquery' ), EC_VERSION, true );
			wp_enqueue_media();
		}
	}

	/**
	 * Usa la plantilla propia del plugin para la vista individual del evento,
	 * manteniendo la estética del evento en vez de la del theme por defecto.
	 */
	public function plantilla_single_evento( $template ) {
		if ( is_singular( EC_CPT ) ) {
			$plantilla_personalizada = EC_PLUGIN_DIR . 'templates/single-evento.php';
			if ( file_exists( $plantilla_personalizada ) ) {
				return $plantilla_personalizada;
			}
		}
		return $template;
	}
}

Eventos_Charlas_Plugin::instance();
