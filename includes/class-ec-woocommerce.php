<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Crea/sincroniza un producto WooCommerce oculto por cada evento pago que lo requiera,
 * gestiona los datos personalizados en el carrito/checkout y confirma la inscripción
 * cuando el pedido se completa. El evento SIEMPRE se muestra con su propio diseño;
 * WooCommerce solo se usa como motor de pago/checkout.
 */
class EC_Woocommerce {

	public function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) return;

		add_action( 'ec_evento_guardado', array( $this, 'sincronizar_producto' ) );

		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'agregar_datos_carrito' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'mostrar_datos_carrito' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'guardar_datos_pedido' ), 10, 4 );

		add_action( 'woocommerce_order_status_processing', array( $this, 'confirmar_inscripcion' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'confirmar_inscripcion' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'cancelar_inscripcion' ) );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'cancelar_inscripcion' ) );
		add_action( 'woocommerce_order_status_failed', array( $this, 'cancelar_inscripcion' ) );

		// Ocultar los productos-evento del catálogo/tienda normal.
		add_filter( 'woocommerce_product_query_meta_query', array( $this, 'ocultar_de_consultas' ) );
	}

	public function sincronizar_producto( $evento_id ) {
		$vender = get_post_meta( $evento_id, '_ec_vender_woocommerce', true ) === '1';
		$precio = floatval( get_post_meta( $evento_id, '_ec_precio', true ) );
		$product_id = (int) get_post_meta( $evento_id, '_ec_product_id', true );

		if ( ! $vender || $precio <= 0 ) {
			// Si se desactiva la venta, despublicamos el producto (no se elimina por seguridad de pedidos históricos).
			if ( $product_id && get_post( $product_id ) ) {
				wp_update_post( array( 'ID' => $product_id, 'post_status' => 'draft' ) );
			}
			return;
		}

		if ( $product_id && get_post( $product_id ) ) {
			$producto = wc_get_product( $product_id );
			if ( $producto ) {
				$producto->set_name( get_the_title( $evento_id ) );
				$producto->set_regular_price( $precio );
				$producto->set_price( $precio );
				$producto->set_status( 'publish' );
				$producto->save();
				return;
			}
		}

		$producto = new WC_Product_Simple();
		$producto->set_name( get_the_title( $evento_id ) );
		$producto->set_regular_price( $precio );
		$producto->set_price( $precio );
		$producto->set_virtual( true );
		$producto->set_catalog_visibility( 'hidden' );
		$producto->set_status( 'publish' );
		$producto->set_sold_individually( true );
		$nuevo_id = $producto->save();

		update_post_meta( $evento_id, '_ec_product_id', $nuevo_id );
		update_post_meta( $nuevo_id, '_ec_evento_id', $evento_id );
	}

	public function ocultar_de_consultas( $meta_query ) {
		$meta_query[] = array(
			'key'     => '_ec_evento_id',
			'compare' => 'NOT EXISTS',
		);
		return $meta_query;
	}

	public function agregar_datos_carrito( $cart_item_data, $product_id ) {
		if ( isset( $_REQUEST['ec_evento_id'], $_REQUEST['ec_nombre'], $_REQUEST['ec_telefono'], $_REQUEST['ec_email'] ) ) {
			$cart_item_data['ec_evento_id']    = absint( $_REQUEST['ec_evento_id'] );
			$cart_item_data['ec_nombre']       = sanitize_text_field( wp_unslash( $_REQUEST['ec_nombre'] ) );
			$cart_item_data['ec_telefono']     = sanitize_text_field( wp_unslash( $_REQUEST['ec_telefono'] ) );
			$cart_item_data['ec_email']        = sanitize_email( wp_unslash( $_REQUEST['ec_email'] ) );
			$cart_item_data['ec_inscripcion_id'] = isset( $_REQUEST['ec_inscripcion_id'] ) ? absint( $_REQUEST['ec_inscripcion_id'] ) : 0;
			$cart_item_data['unique_key']      = md5( microtime() . wp_rand() );
		}
		return $cart_item_data;
	}

	public function mostrar_datos_carrito( $item_data, $cart_item ) {
		if ( ! empty( $cart_item['ec_evento_id'] ) ) {
			$item_data[] = array( 'name' => __( 'Evento', 'eventos-charlas' ), 'value' => get_the_title( $cart_item['ec_evento_id'] ) );
			$item_data[] = array( 'name' => __( 'Asistente', 'eventos-charlas' ), 'value' => $cart_item['ec_nombre'] );
			$item_data[] = array( 'name' => __( 'Correo', 'eventos-charlas' ), 'value' => $cart_item['ec_email'] );
		}
		return $item_data;
	}

	public function guardar_datos_pedido( $item, $cart_item_key, $values, $order ) {
		if ( ! empty( $values['ec_evento_id'] ) ) {
			$item->add_meta_data( '_ec_evento_id', $values['ec_evento_id'] );
			$item->add_meta_data( '_ec_nombre', $values['ec_nombre'] );
			$item->add_meta_data( '_ec_telefono', $values['ec_telefono'] );
			$item->add_meta_data( '_ec_email', $values['ec_email'] );
			$item->add_meta_data( '_ec_inscripcion_id', $values['ec_inscripcion_id'] );
		}
	}

	public function confirmar_inscripcion( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) return;

		foreach ( $order->get_items() as $item ) {
			$evento_id = $item->get_meta( '_ec_evento_id' );
			if ( ! $evento_id ) continue;

			$inscripcion_id = $item->get_meta( '_ec_inscripcion_id' );
			$fila = $inscripcion_id ? EC_DB::obtener( $inscripcion_id ) : null;

			if ( $fila && $fila->estado === 'confirmado' ) continue; // ya procesado, evita duplicar correo

			$datos = array(
				'estado'    => 'confirmado',
				'tipo_pago' => 'pagado',
				'monto'     => $item->get_total(),
				'order_id'  => $order_id,
			);

			if ( $fila ) {
				EC_DB::actualizar( $inscripcion_id, $datos );
				$nombre = $fila->nombre;
				$email  = $fila->email;
			} else {
				$nombre = $item->get_meta( '_ec_nombre' );
				$email  = $item->get_meta( '_ec_email' );
				$datos  = array_merge( $datos, array(
					'evento_id' => $evento_id,
					'nombre'    => $nombre,
					'telefono'  => $item->get_meta( '_ec_telefono' ),
					'email'     => $email,
				) );
				EC_DB::insertar( $datos );
			}

			EC_Emails::enviar_confirmacion( $evento_id, $nombre, $email );
		}
	}

	public function cancelar_inscripcion( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) return;

		foreach ( $order->get_items() as $item ) {
			$evento_id      = $item->get_meta( '_ec_evento_id' );
			$inscripcion_id = $item->get_meta( '_ec_inscripcion_id' );
			if ( $evento_id && $inscripcion_id ) {
				EC_DB::actualizar( $inscripcion_id, array( 'estado' => 'cancelado' ) );
			}
		}
	}
}
