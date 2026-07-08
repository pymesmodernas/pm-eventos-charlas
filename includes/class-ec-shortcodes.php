<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Shortcodes {

	public function __construct() {
		add_shortcode( 'eventos_archivo', array( $this, 'render_archivo' ) );
		add_shortcode( 'evento_registro', array( $this, 'render_form_registro' ) );
	}

	public function render_archivo( $atts ) {
		$atts = shortcode_atts( array(
			'filtro_inicial' => 'proximo', // proximo | en_curso | finalizado | todos
			'tipo'           => '',        // slug de taxonomía ec_tipo_evento (opcional)
		), $atts, 'eventos_archivo' );

		$args_extra = array();
		if ( $atts['tipo'] ) {
			$args_extra['tax_query'] = array( array(
				'taxonomy' => EC_TAX,
				'field'    => 'slug',
				'terms'    => sanitize_title( $atts['tipo'] ),
			) );
		}

		$pestañas = array(
			'proximo'    => __( 'Próximos', 'eventos-charlas' ),
			'en_curso'   => __( 'En curso', 'eventos-charlas' ),
			'finalizado' => __( 'Pasados', 'eventos-charlas' ),
		);

		$inicial = array_key_exists( $atts['filtro_inicial'], $pestañas ) ? $atts['filtro_inicial'] : 'proximo';
		$eventos = EC_Helpers::consultar_eventos_por_estado( $inicial, $args_extra );

		ob_start();
		?>
		<div class="ec-archivo" data-ec-tipo="<?php echo esc_attr( $atts['tipo'] ); ?>">
			<div class="ec-tabs" role="tablist">
				<?php foreach ( $pestañas as $key => $label ) : ?>
					<button type="button"
						class="ec-tab <?php echo $key === $inicial ? 'is-active' : ''; ?>"
						data-estado="<?php echo esc_attr( $key ); ?>"
						role="tab" aria-selected="<?php echo $key === $inicial ? 'true' : 'false'; ?>">
						<?php echo esc_html( $label ); ?>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="ec-grid" id="ec-grid-eventos">
				<?php
				if ( $eventos ) {
					foreach ( $eventos as $evento ) {
						include EC_PLUGIN_DIR . 'templates/content-archive-evento.php';
					}
				} else {
					echo '<p class="ec-sin-eventos">' . esc_html__( 'No hay eventos en esta categoría por el momento.', 'eventos-charlas' ) . '</p>';
				}
				?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/** Permite insertar el formulario de registro de un evento específico en cualquier lugar (por id o dentro del bucle). */
	public function render_form_registro( $atts ) {
		$atts = shortcode_atts( array( 'id' => get_the_ID() ), $atts, 'evento_registro' );
		$evento_id = absint( $atts['id'] );
		if ( ! $evento_id || get_post_type( $evento_id ) !== EC_CPT ) return '';

		ob_start();
		include EC_PLUGIN_DIR . 'templates/modal-registro.php';
		return ob_get_clean();
	}
}
