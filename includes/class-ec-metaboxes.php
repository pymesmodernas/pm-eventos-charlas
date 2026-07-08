<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Metaboxes {

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'registrar' ) );
		add_action( 'save_post_' . EC_CPT, array( $this, 'guardar' ), 10, 2 );
		add_filter( 'manage_' . EC_CPT . '_posts_columns', array( $this, 'columnas' ) );
		add_action( 'manage_' . EC_CPT . '_posts_custom_column', array( $this, 'render_columnas' ), 10, 2 );
	}

	public function registrar() {
		add_meta_box( 'ec_detalles', __( '📅 Detalles del evento', 'eventos-charlas' ), array( $this, 'campo_detalles' ), EC_CPT, 'normal', 'high' );
		add_meta_box( 'ec_precio', __( '💳 Precio e inscripciones', 'eventos-charlas' ), array( $this, 'campo_precio' ), EC_CPT, 'normal', 'high' );
		add_meta_box( 'ec_confirmacion', __( '✉️ Mensaje de confirmación al inscribirse', 'eventos-charlas' ), array( $this, 'campo_confirmacion' ), EC_CPT, 'normal', 'default' );
		add_meta_box( 'ec_resumen', __( '📊 Resumen de cupos', 'eventos-charlas' ), array( $this, 'campo_resumen' ), EC_CPT, 'side', 'high' );
	}

	private function nonce_field() {
		wp_nonce_field( 'ec_guardar_evento', 'ec_evento_nonce' );
	}

	public function campo_detalles( $post ) {
		$this->nonce_field();
		$fecha        = get_post_meta( $post->ID, '_ec_fecha', true );
		$hora_inicio  = get_post_meta( $post->ID, '_ec_hora_inicio', true );
		$hora_fin     = get_post_meta( $post->ID, '_ec_hora_fin', true );
		$capacidad    = get_post_meta( $post->ID, '_ec_capacidad', true );
		$modalidad    = get_post_meta( $post->ID, '_ec_modalidad', true ) ?: 'presencial';
		$lugar        = get_post_meta( $post->ID, '_ec_lugar', true );
		$enlace       = get_post_meta( $post->ID, '_ec_enlace_virtual', true );
		?>
		<table class="form-table ec-form-table">
			<tr>
				<th><label for="ec_fecha"><?php _e( 'Fecha del evento', 'eventos-charlas' ); ?></label></th>
				<td><input type="date" id="ec_fecha" name="ec_fecha" value="<?php echo esc_attr( $fecha ); ?>" required></td>
			</tr>
			<tr>
				<th><label for="ec_hora_inicio"><?php _e( 'Hora de inicio', 'eventos-charlas' ); ?></label></th>
				<td><input type="time" id="ec_hora_inicio" name="ec_hora_inicio" value="<?php echo esc_attr( $hora_inicio ); ?>" required></td>
			</tr>
			<tr>
				<th><label for="ec_hora_fin"><?php _e( 'Hora de finalización (opcional)', 'eventos-charlas' ); ?></label></th>
				<td><input type="time" id="ec_hora_fin" name="ec_hora_fin" value="<?php echo esc_attr( $hora_fin ); ?>">
				<p class="description"><?php _e( 'Si se deja vacía, se asumen 2 horas de duración para calcular si el evento está "en curso".', 'eventos-charlas' ); ?></p></td>
			</tr>
			<tr>
				<th><label for="ec_capacidad"><?php _e( 'Capacidad (cupos totales)', 'eventos-charlas' ); ?></label></th>
				<td><input type="number" min="1" id="ec_capacidad" name="ec_capacidad" value="<?php echo esc_attr( $capacidad ); ?>" required></td>
			</tr>
			<tr>
				<th><label for="ec_modalidad"><?php _e( 'Modalidad', 'eventos-charlas' ); ?></label></th>
				<td>
					<select id="ec_modalidad" name="ec_modalidad">
						<option value="presencial" <?php selected( $modalidad, 'presencial' ); ?>><?php _e( 'Presencial', 'eventos-charlas' ); ?></option>
						<option value="online" <?php selected( $modalidad, 'online' ); ?>><?php _e( 'Online', 'eventos-charlas' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="ec_lugar"><?php _e( 'Lugar / dirección', 'eventos-charlas' ); ?></label></th>
				<td><input type="text" class="large-text" id="ec_lugar" name="ec_lugar" value="<?php echo esc_attr( $lugar ); ?>" placeholder="<?php esc_attr_e( 'Ej. Salón Roble, Av. Principal 123 / o "Online"', 'eventos-charlas' ); ?>"></td>
			</tr>
			<tr class="ec-fila-enlace" style="<?php echo $modalidad === 'online' ? '' : 'display:none;'; ?>">
				<th><label for="ec_enlace_virtual"><?php _e( 'Enlace de la reunión virtual', 'eventos-charlas' ); ?></label></th>
				<td><input type="url" class="large-text" id="ec_enlace_virtual" name="ec_enlace_virtual" value="<?php echo esc_attr( $enlace ); ?>" placeholder="https://zoom.us/...">
				<p class="description"><?php _e( 'Se incluye automáticamente en el correo de confirmación si usas el placeholder {enlace_virtual}.', 'eventos-charlas' ); ?></p></td>
			</tr>
		</table>
		<script>
		jQuery(function($){
			$('#ec_modalidad').on('change', function(){
				$('.ec-fila-enlace').toggle($(this).val() === 'online');
			});
		});
		</script>
		<?php
	}

	public function campo_precio( $post ) {
		$precio     = get_post_meta( $post->ID, '_ec_precio', true );
		$vender_wc  = get_post_meta( $post->ID, '_ec_vender_woocommerce', true );
		$product_id = get_post_meta( $post->ID, '_ec_product_id', true );
		$wc_activo  = class_exists( 'WooCommerce' );
		?>
		<table class="form-table ec-form-table">
			<tr>
				<th><label for="ec_precio"><?php _e( 'Precio de la entrada', 'eventos-charlas' ); ?></label></th>
				<td>
					<input type="number" step="0.01" min="0" id="ec_precio" name="ec_precio" value="<?php echo esc_attr( $precio ); ?>" placeholder="0.00">
					<p class="description"><?php _e( 'Deja en 0 para un evento gratuito.', 'eventos-charlas' ); ?></p>
				</td>
			</tr>
			<tr class="ec-fila-wc">
				<th><label for="ec_vender_woocommerce"><?php _e( 'Vender con WooCommerce', 'eventos-charlas' ); ?></label></th>
				<td>
					<label>
						<input type="checkbox" id="ec_vender_woocommerce" name="ec_vender_woocommerce" value="1" <?php checked( $vender_wc, '1' ); ?> <?php disabled( ! $wc_activo ); ?>>
						<?php _e( 'Al reservar, el asistente será enviado al checkout de WooCommerce para pagar y quedar inscrito automáticamente.', 'eventos-charlas' ); ?>
					</label>
					<?php if ( ! $wc_activo ) : ?>
						<p class="description" style="color:#b32d2e;"><?php _e( 'WooCommerce no está activo. Actívalo para poder vender entradas en línea.', 'eventos-charlas' ); ?></p>
					<?php elseif ( $product_id ) : ?>
						<p class="description">
							<?php printf( __( 'Producto vinculado: %s', 'eventos-charlas' ), '<a href="' . esc_url( get_edit_post_link( $product_id ) ) . '" target="_blank">#' . intval( $product_id ) . '</a>' ); ?>
						</p>
					<?php else : ?>
						<p class="description"><?php _e( 'Si lo dejas desmarcado, la reserva quedará registrada como "pendiente" para que la gestiones manualmente (pago por transferencia, efectivo, etc.).', 'eventos-charlas' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		</table>
		<script>
		jQuery(function($){
			function toggleWC(){ $('.ec-fila-wc').toggle(parseFloat($('#ec_precio').val()||0) > 0); }
			toggleWC();
			$('#ec_precio').on('input', toggleWC);
		});
		</script>
		<?php
	}

	public function campo_confirmacion( $post ) {
		$mensaje = get_post_meta( $post->ID, '_ec_mensaje_confirmacion', true );
		if ( ! $mensaje ) {
			$mensaje = "Hola {nombre},\n\n¡Gracias por inscribirte a \"{evento}\"!\n\nDetalles del evento:\nFecha: {fecha}\nHora: {hora}\nLugar: {lugar}\n\nRecomendaciones:\n{recomendaciones}\n\n¡Nos vemos pronto!";
		}
		wp_editor( $mensaje, 'ec_mensaje_confirmacion', array(
			'textarea_name' => 'ec_mensaje_confirmacion',
			'textarea_rows' => 10,
			'media_buttons' => false,
			'teeny'         => true,
		) );
		?>
		<p class="description">
			<?php _e( 'Placeholders disponibles:', 'eventos-charlas' ); ?>
			<code>{nombre}</code> <code>{evento}</code> <code>{fecha}</code> <code>{hora}</code> <code>{lugar}</code> <code>{enlace_virtual}</code> <code>{recomendaciones}</code>
		</p>
		<hr>
		<p><label for="ec_recomendaciones"><strong><?php _e( 'Recomendaciones / requisitos previos para el asistente', 'eventos-charlas' ); ?></strong></label></p>
		<?php
		$recomendaciones = get_post_meta( $post->ID, '_ec_recomendaciones', true );
		wp_editor( $recomendaciones, 'ec_recomendaciones', array(
			'textarea_name' => 'ec_recomendaciones',
			'textarea_rows' => 5,
			'media_buttons' => false,
			'teeny'         => true,
		) );
		?>
		<p class="description"><?php _e( 'Ej. "Trae tu computadora", "Llega 10 minutos antes", "Documentos que debes tener a mano", etc. Se muestra en la página del evento y puede incluirse en el correo con {recomendaciones}.', 'eventos-charlas' ); ?></p>
		<?php
	}

	public function campo_resumen( $post ) {
		if ( $post->post_status !== 'auto-draft' ) {
			$capacidad   = EC_Helpers::capacidad( $post->ID );
			$ocupados    = EC_Helpers::ocupados( $post->ID );
			$disponibles = EC_Helpers::disponibles( $post->ID );
			$estado      = EC_Helpers::estado_evento( $post->ID );
			?>
			<p><span class="ec-badge ec-badge-<?php echo esc_attr( $estado ); ?>"><?php echo esc_html( EC_Helpers::etiqueta_estado( $estado ) ); ?></span></p>
			<ul class="ec-resumen-lista">
				<li><strong><?php _e( 'Capacidad total:', 'eventos-charlas' ); ?></strong> <?php echo esc_html( $capacidad ); ?></li>
				<li><strong><?php _e( 'Cupos ocupados:', 'eventos-charlas' ); ?></strong> <?php echo esc_html( $ocupados ); ?></li>
				<li><strong><?php _e( 'Cupos disponibles:', 'eventos-charlas' ); ?></strong> <?php echo esc_html( $disponibles ); ?></li>
			</ul>
			<p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ec-inscripciones&evento_id=' . $post->ID ) ); ?>" class="button button-secondary" style="width:100%;text-align:center;">
					<?php _e( 'Ver inscritos', 'eventos-charlas' ); ?>
				</a>
			</p>
			<?php
		} else {
			echo '<p>' . esc_html__( 'Guarda el evento para ver el resumen de cupos.', 'eventos-charlas' ) . '</p>';
		}
	}

	public function guardar( $post_id, $post ) {
		if ( ! isset( $_POST['ec_evento_nonce'] ) || ! wp_verify_nonce( $_POST['ec_evento_nonce'], 'ec_guardar_evento' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;

		$campos_texto = array( 'ec_fecha', 'ec_hora_inicio', 'ec_hora_fin', 'ec_modalidad', 'ec_lugar' );
		foreach ( $campos_texto as $campo ) {
			if ( isset( $_POST[ $campo ] ) ) {
				update_post_meta( $post_id, '_' . $campo, sanitize_text_field( wp_unslash( $_POST[ $campo ] ) ) );
			}
		}

		if ( isset( $_POST['ec_enlace_virtual'] ) ) {
			update_post_meta( $post_id, '_ec_enlace_virtual', esc_url_raw( wp_unslash( $_POST['ec_enlace_virtual'] ) ) );
		}

		if ( isset( $_POST['ec_capacidad'] ) ) {
			update_post_meta( $post_id, '_ec_capacidad', absint( $_POST['ec_capacidad'] ) );
		}

		if ( isset( $_POST['ec_precio'] ) ) {
			update_post_meta( $post_id, '_ec_precio', floatval( $_POST['ec_precio'] ) );
		}

		update_post_meta( $post_id, '_ec_vender_woocommerce', isset( $_POST['ec_vender_woocommerce'] ) ? '1' : '0' );

		if ( isset( $_POST['ec_mensaje_confirmacion'] ) ) {
			update_post_meta( $post_id, '_ec_mensaje_confirmacion', wp_kses_post( wp_unslash( $_POST['ec_mensaje_confirmacion'] ) ) );
		}

		if ( isset( $_POST['ec_recomendaciones'] ) ) {
			update_post_meta( $post_id, '_ec_recomendaciones', wp_kses_post( wp_unslash( $_POST['ec_recomendaciones'] ) ) );
		}

		do_action( 'ec_evento_guardado', $post_id );
	}

	public function columnas( $columnas ) {
		$nuevas = array();
		foreach ( $columnas as $key => $label ) {
			$nuevas[ $key ] = $label;
			if ( $key === 'title' ) {
				$nuevas['ec_estado']    = __( 'Estado', 'eventos-charlas' );
				$nuevas['ec_fecha']     = __( 'Fecha y hora', 'eventos-charlas' );
				$nuevas['ec_lugar']     = __( 'Lugar', 'eventos-charlas' );
				$nuevas['ec_cupos']     = __( 'Cupos', 'eventos-charlas' );
				$nuevas['ec_precio']    = __( 'Precio', 'eventos-charlas' );
			}
		}
		return $nuevas;
	}

	public function render_columnas( $columna, $post_id ) {
		switch ( $columna ) {
			case 'ec_estado':
				$estado = EC_Helpers::estado_evento( $post_id );
				echo '<span class="ec-badge ec-badge-' . esc_attr( $estado ) . '">' . esc_html( EC_Helpers::etiqueta_estado( $estado ) ) . '</span>';
				break;
			case 'ec_fecha':
				echo esc_html( EC_Helpers::fecha_legible( $post_id ) . ' · ' . EC_Helpers::rango_horario( $post_id ) );
				break;
			case 'ec_lugar':
				echo esc_html( EC_Helpers::lugar( $post_id ) ?: '—' );
				break;
			case 'ec_cupos':
				printf( '%d / %d', EC_Helpers::ocupados( $post_id ), EC_Helpers::capacidad( $post_id ) );
				break;
			case 'ec_precio':
				echo esc_html( EC_Helpers::precio_formateado( $post_id ) );
				break;
		}
	}
}
