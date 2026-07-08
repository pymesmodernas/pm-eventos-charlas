<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class EC_CPT {

	public static function registrar() {

		$labels = array(
			'name'                  => __( 'Eventos', 'eventos-charlas' ),
			'singular_name'         => __( 'Evento', 'eventos-charlas' ),
			'add_new'               => __( 'Añadir evento', 'eventos-charlas' ),
			'add_new_item'          => __( 'Añadir nuevo evento', 'eventos-charlas' ),
			'edit_item'             => __( 'Editar evento', 'eventos-charlas' ),
			'new_item'              => __( 'Nuevo evento', 'eventos-charlas' ),
			'view_item'             => __( 'Ver evento', 'eventos-charlas' ),
			'search_items'          => __( 'Buscar eventos', 'eventos-charlas' ),
			'not_found'             => __( 'No se encontraron eventos', 'eventos-charlas' ),
			'not_found_in_trash'    => __( 'No hay eventos en la papelera', 'eventos-charlas' ),
			'all_items'             => __( 'Todos los eventos', 'eventos-charlas' ),
			'featured_image'        => __( 'Foto de portada del evento', 'eventos-charlas' ),
			'set_featured_image'    => __( 'Establecer portada', 'eventos-charlas' ),
			'remove_featured_image' => __( 'Quitar portada', 'eventos-charlas' ),
			'menu_name'             => __( 'Eventos', 'eventos-charlas' ),
		);

		register_post_type( EC_CPT, array(
			'labels'          => $labels,
			'public'          => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-calendar-alt',
			'menu_position'   => 26,
			'supports'        => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'has_archive'     => false, // el archivo se maneja vía shortcode para máxima flexibilidad de diseño.
			'rewrite'         => array( 'slug' => 'eventos' ),
			'show_in_rest'    => true,
			'capability_type' => 'post',
		) );

		register_taxonomy( EC_TAX, EC_CPT, array(
			'labels' => array(
				'name'          => __( 'Tipos de evento', 'eventos-charlas' ),
				'singular_name' => __( 'Tipo de evento', 'eventos-charlas' ),
				'menu_name'     => __( 'Tipos de evento', 'eventos-charlas' ),
			),
			'hierarchical'      => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'tipo-evento' ),
		) );

		if ( ! term_exists( 'Charla empresarial', EC_TAX ) ) {
			wp_insert_term( 'Charla empresarial', EC_TAX );
			wp_insert_term( 'Asesoría personalizada 1 a 1', EC_TAX );
			wp_insert_term( 'Taller', EC_TAX );
			wp_insert_term( 'Webinar', EC_TAX );
		}
	}
}
