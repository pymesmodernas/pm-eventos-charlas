<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_ec_guardar_ajustes', array( $this, 'guardar_ajustes' ) );
		add_action( 'admin_post_ec_exportar_csv', array( $this, 'exportar_csv' ) );
	}

	public function menu() {
		add_submenu_page( 'edit.php?post_type=' . EC_CPT, __( 'Dashboard', 'eventos-charlas' ), __( '📊 Dashboard', 'eventos-charlas' ), 'edit_posts', 'ec-dashboard', array( $this, 'pagina_dashboard' ) );
		add_submenu_page( 'edit.php?post_type=' . EC_CPT, __( 'Inscripciones', 'eventos-charlas' ), __( '👥 Inscripciones', 'eventos-charlas' ), 'edit_posts', 'ec-inscripciones', array( $this, 'pagina_inscripciones' ) );
		add_submenu_page( 'edit.php?post_type=' . EC_CPT, __( 'Ajustes', 'eventos-charlas' ), __( '⚙️ Ajustes', 'eventos-charlas' ), 'manage_options', 'ec-ajustes', array( $this, 'pagina_ajustes' ) );
	}

	/* ---------------------------------------------------------------- */
	/* DASHBOARD                                                         */
	/* ---------------------------------------------------------------- */

	public function pagina_dashboard() {
		$filtro  = isset( $_GET['estado'] ) ? sanitize_key( $_GET['estado'] ) : 'todos';
		$eventos = EC_Helpers::consultar_eventos_por_estado( $filtro );

		$todos       = EC_Helpers::consultar_eventos_por_estado( 'todos' );
		$proximos    = EC_Helpers::consultar_eventos_por_estado( 'proximo' );
		$en_curso    = EC_Helpers::consultar_eventos_por_estado( 'en_curso' );
		$finalizados = EC_Helpers::consultar_eventos_por_estado( 'finalizado' );

		$total_inscritos = 0;
		foreach ( $todos as $evento ) {
			$total_inscritos += EC_Helpers::ocupados( $evento->ID );
		}
		?>
		<div class="wrap ec-wrap">
			<h1><?php _e( 'Dashboard de Eventos', 'eventos-charlas' ); ?></h1>
			<p class="description"><?php _e( 'Vista general de todos tus eventos: próximos, en curso y finalizados, con cupos y participantes.', 'eventos-charlas' ); ?></p>

			<div class="ec-cards">
				<div class="ec-card"><span class="ec-card-num"><?php echo count( $todos ); ?></span><span class="ec-card-label"><?php _e( 'Eventos totales', 'eventos-charlas' ); ?></span></div>
				<div class="ec-card ec-card-proximo"><span class="ec-card-num"><?php echo count( $proximos ); ?></span><span class="ec-card-label"><?php _e( 'Próximos', 'eventos-charlas' ); ?></span></div>
				<div class="ec-card ec-card-en_curso"><span class="ec-card-num"><?php echo count( $en_curso ); ?></span><span class="ec-card-label"><?php _e( 'En curso', 'eventos-charlas' ); ?></span></div>
				<div class="ec-card ec-card-finalizado"><span class="ec-card-num"><?php echo count( $finalizados ); ?></span><span class="ec-card-label"><?php _e( 'Finalizados', 'eventos-charlas' ); ?></span></div>
				<div class="ec-card ec-card-inscritos"><span class="ec-card-num"><?php echo $total_inscritos; ?></span><span class="ec-card-label"><?php _e( 'Inscritos totales', 'eventos-charlas' ); ?></span></div>
			</div>

			<h2 class="nav-tab-wrapper">
				<?php
				$tabs = array( 'todos' => __( 'Todos', 'eventos-charlas' ), 'proximo' => __( 'Próximos', 'eventos-charlas' ), 'en_curso' => __( 'En curso', 'eventos-charlas' ), 'finalizado' => __( 'Finalizados', 'eventos-charlas' ) );
				foreach ( $tabs as $key => $label ) :
					$url = admin_url( 'edit.php?post_type=' . EC_CPT . '&page=ec-dashboard&estado=' . $key );
					?>
					<a href="<?php echo esc_url( $url ); ?>" class="nav-tab <?php echo $filtro === $key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>

			<table class="widefat striped ec-tabla-dashboard">
				<thead>
					<tr>
						<th><?php _e( 'Evento', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Estado', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Fecha y hora', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Lugar / modalidad', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Cupos', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Precio', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Recomendaciones', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Acciones', 'eventos-charlas' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $eventos ) : ?>
					<tr><td colspan="8"><?php _e( 'No hay eventos en esta categoría.', 'eventos-charlas' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $eventos as $evento ) :
					$estado      = EC_Helpers::estado_evento( $evento->ID );
					$capacidad   = EC_Helpers::capacidad( $evento->ID );
					$ocupados    = EC_Helpers::ocupados( $evento->ID );
					$disponibles = EC_Helpers::disponibles( $evento->ID );
					$porcentaje  = $capacidad ? min( 100, round( ( $ocupados / $capacidad ) * 100 ) ) : 0;
					?>
					<tr>
						<td>
							<strong><?php echo esc_html( get_the_title( $evento->ID ) ); ?></strong>
						</td>
						<td><span class="ec-badge ec-badge-<?php echo esc_attr( $estado ); ?>"><?php echo esc_html( EC_Helpers::etiqueta_estado( $estado ) ); ?></span></td>
						<td><?php echo esc_html( EC_Helpers::fecha_legible( $evento->ID ) ); ?><br><small><?php echo esc_html( EC_Helpers::rango_horario( $evento->ID ) ); ?></small></td>
						<td>
							<?php echo esc_html( EC_Helpers::lugar( $evento->ID ) ?: '—' ); ?>
							<br><small><?php echo EC_Helpers::modalidad( $evento->ID ) === 'online' ? esc_html__( 'Online', 'eventos-charlas' ) : esc_html__( 'Presencial', 'eventos-charlas' ); ?></small>
						</td>
						<td style="min-width:140px;">
							<div class="ec-barra-cupos"><div class="ec-barra-cupos-fill" style="width:<?php echo esc_attr( $porcentaje ); ?>%"></div></div>
							<small><?php printf( __( '%1$d ocupados · %2$d disponibles de %3$d', 'eventos-charlas' ), $ocupados, $disponibles, $capacidad ); ?></small>
						</td>
						<td><?php echo esc_html( EC_Helpers::precio_formateado( $evento->ID ) ); ?></td>
						<td><?php echo wp_kses_post( wp_trim_words( EC_Helpers::recomendaciones( $evento->ID ), 8 ) ) ?: '—'; ?></td>
						<td>
							<a href="<?php echo esc_url( get_edit_post_link( $evento->ID ) ); ?>" class="button button-small"><?php _e( 'Editar', 'eventos-charlas' ); ?></a>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . EC_CPT . '&page=ec-inscripciones&evento_id=' . $evento->ID ) ); ?>" class="button button-small button-primary"><?php _e( 'Inscritos', 'eventos-charlas' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------- */
	/* INSCRIPCIONES                                                     */
	/* ---------------------------------------------------------------- */

	public function pagina_inscripciones() {
		$evento_id = isset( $_GET['evento_id'] ) ? absint( $_GET['evento_id'] ) : 0;
		$estado    = isset( $_GET['estado'] ) ? sanitize_key( $_GET['estado'] ) : '';
		$buscar    = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

		$args = array_filter( array( 'evento_id' => $evento_id, 'estado' => $estado, 'buscar' => $buscar ) );
		$inscripciones = EC_DB::todas( $args );

		$eventos_todos = get_posts( array( 'post_type' => EC_CPT, 'posts_per_page' => -1, 'post_status' => 'publish' ) );
		?>
		<div class="wrap ec-wrap">
			<h1><?php _e( 'Inscripciones', 'eventos-charlas' ); ?></h1>

			<form method="get" class="ec-filtros-inscripciones">
				<input type="hidden" name="post_type" value="<?php echo esc_attr( EC_CPT ); ?>">
				<input type="hidden" name="page" value="ec-inscripciones">

				<select name="evento_id">
					<option value=""><?php _e( 'Todos los eventos', 'eventos-charlas' ); ?></option>
					<?php foreach ( $eventos_todos as $ev ) : ?>
						<option value="<?php echo esc_attr( $ev->ID ); ?>" <?php selected( $evento_id, $ev->ID ); ?>><?php echo esc_html( $ev->post_title ); ?></option>
					<?php endforeach; ?>
				</select>

				<select name="estado">
					<option value=""><?php _e( 'Todos los estados', 'eventos-charlas' ); ?></option>
					<option value="confirmado" <?php selected( $estado, 'confirmado' ); ?>><?php _e( 'Confirmado', 'eventos-charlas' ); ?></option>
					<option value="pendiente" <?php selected( $estado, 'pendiente' ); ?>><?php _e( 'Pendiente', 'eventos-charlas' ); ?></option>
					<option value="cancelado" <?php selected( $estado, 'cancelado' ); ?>><?php _e( 'Cancelado', 'eventos-charlas' ); ?></option>
				</select>

				<input type="search" name="s" value="<?php echo esc_attr( $buscar ); ?>" placeholder="<?php esc_attr_e( 'Buscar por nombre, correo o teléfono…', 'eventos-charlas' ); ?>">
				<button class="button"><?php _e( 'Filtrar', 'eventos-charlas' ); ?></button>

				<a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ec_exportar_csv&evento_id=' . $evento_id . '&estado=' . $estado ), 'ec_exportar_csv' ) ); ?>">
					<?php _e( '⬇ Exportar CSV', 'eventos-charlas' ); ?>
				</a>
			</form>

			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php _e( 'Evento', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Nombre', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Teléfono', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Correo', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Estado', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Pago', 'eventos-charlas' ); ?></th>
						<th><?php _e( 'Fecha de registro', 'eventos-charlas' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php if ( ! $inscripciones ) : ?>
					<tr><td colspan="7"><?php _e( 'No hay inscripciones que coincidan con el filtro.', 'eventos-charlas' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $inscripciones as $ins ) : ?>
					<tr>
						<td><?php echo esc_html( get_the_title( $ins->evento_id ) ); ?></td>
						<td><?php echo esc_html( $ins->nombre ); ?></td>
						<td><?php echo esc_html( $ins->telefono ); ?></td>
						<td><a href="mailto:<?php echo esc_attr( $ins->email ); ?>"><?php echo esc_html( $ins->email ); ?></a></td>
						<td><span class="ec-badge ec-badge-inscripcion-<?php echo esc_attr( $ins->estado ); ?>"><?php echo esc_html( ucfirst( $ins->estado ) ); ?></span></td>
						<td><?php echo esc_html( ucfirst( str_replace( '_', ' ', $ins->tipo_pago ) ) ); ?></td>
						<td><?php echo esc_html( date_i18n( 'd/m/Y g:i a', strtotime( $ins->creado_en ) ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public function exportar_csv() {
		check_admin_referer( 'ec_exportar_csv' );
		if ( ! current_user_can( 'edit_posts' ) ) wp_die( __( 'No autorizado', 'eventos-charlas' ) );

		$evento_id = isset( $_GET['evento_id'] ) ? absint( $_GET['evento_id'] ) : 0;
		$estado    = isset( $_GET['estado'] ) ? sanitize_key( $_GET['estado'] ) : '';
		$args      = array_filter( array( 'evento_id' => $evento_id, 'estado' => $estado ) );
		$inscripciones = EC_DB::todas( $args );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=inscripciones-eventos.csv' );

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Evento', 'Nombre', 'Telefono', 'Correo', 'Estado', 'Tipo de pago', 'Monto', 'Fecha de registro' ) );
		foreach ( $inscripciones as $ins ) {
			fputcsv( $out, array(
				get_the_title( $ins->evento_id ), $ins->nombre, $ins->telefono, $ins->email,
				$ins->estado, $ins->tipo_pago, $ins->monto, $ins->creado_en,
			) );
		}
		fclose( $out );
		exit;
	}

	/* ---------------------------------------------------------------- */
	/* AJUSTES                                                           */
	/* ---------------------------------------------------------------- */

	public function pagina_ajustes() {
		$settings = get_option( 'ec_settings', array() );
		?>
		<div class="wrap ec-wrap">
			<h1><?php _e( 'Ajustes de Eventos & Charlas', 'eventos-charlas' ); ?></h1>

			<?php if ( isset( $_GET['guardado'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php _e( 'Ajustes guardados correctamente.', 'eventos-charlas' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="ec_guardar_ajustes">
				<?php wp_nonce_field( 'ec_guardar_ajustes' ); ?>

				<table class="form-table">
					<tr>
						<th><label for="remitente_nombre"><?php _e( 'Nombre del remitente de correos', 'eventos-charlas' ); ?></label></th>
						<td><input type="text" class="regular-text" id="remitente_nombre" name="remitente_nombre" value="<?php echo esc_attr( $settings['remitente_nombre'] ?? '' ); ?>"></td>
					</tr>
					<tr>
						<th><label for="remitente_email"><?php _e( 'Correo del remitente', 'eventos-charlas' ); ?></label></th>
						<td><input type="email" class="regular-text" id="remitente_email" name="remitente_email" value="<?php echo esc_attr( $settings['remitente_email'] ?? '' ); ?>"></td>
					</tr>
					<tr>
						<th><label for="color_primario"><?php _e( 'Color principal del diseño de eventos', 'eventos-charlas' ); ?></label></th>
						<td><input type="color" id="color_primario" name="color_primario" value="<?php echo esc_attr( $settings['color_primario'] ?? '#5b3df0' ); ?>"></td>
					</tr>
					<tr>
						<th><?php _e( 'Notificaciones', 'eventos-charlas' ); ?></th>
						<td>
							<label><input type="checkbox" name="aviso_admin" value="1" <?php checked( ! empty( $settings['aviso_admin'] ) ); ?>> <?php _e( 'Avisarme por correo cada vez que alguien se inscribe a un evento', 'eventos-charlas' ); ?></label>
						</td>
					</tr>
				</table>

				<p class="description">
					<?php _e( 'Recuerda que el mensaje de confirmación y las recomendaciones se personalizan de forma individual en cada evento, desde su pantalla de edición.', 'eventos-charlas' ); ?>
				</p>

				<?php submit_button( __( 'Guardar ajustes', 'eventos-charlas' ) ); ?>
			</form>

			<hr>
			<h2><?php _e( 'Cómo mostrar tus eventos', 'eventos-charlas' ); ?></h2>
			<p><?php _e( 'Inserta el siguiente shortcode en cualquier página para mostrar el archivo de eventos con pestañas de Próximos / En curso / Pasados:', 'eventos-charlas' ); ?></p>
			<code>[eventos_archivo]</code>
		</div>
		<?php
	}

	public function guardar_ajustes() {
		check_admin_referer( 'ec_guardar_ajustes' );
		if ( ! current_user_can( 'manage_options' ) ) wp_die( __( 'No autorizado', 'eventos-charlas' ) );

		$settings = array(
			'remitente_nombre' => sanitize_text_field( wp_unslash( $_POST['remitente_nombre'] ?? '' ) ),
			'remitente_email'  => sanitize_email( wp_unslash( $_POST['remitente_email'] ?? '' ) ),
			'color_primario'   => sanitize_hex_color( wp_unslash( $_POST['color_primario'] ?? '#5b3df0' ) ),
			'aviso_admin'      => isset( $_POST['aviso_admin'] ) ? 1 : 0,
		);
		update_option( 'ec_settings', $settings );

		wp_redirect( admin_url( 'edit.php?post_type=' . EC_CPT . '&page=ec-ajustes&guardado=1' ) );
		exit;
	}
}
