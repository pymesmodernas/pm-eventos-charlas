(function ($) {
	'use strict';

	$(document).on('click', '.ec-abrir-modal', function () {
		var id = $(this).data('modal');
		var $modal = $('#' + id);
		$modal.addClass('is-abierto').attr('aria-hidden', 'false');
	});

	$(document).on('click', '[data-ec-cerrar]', function () {
		$(this).closest('.ec-modal').removeClass('is-abierto').attr('aria-hidden', 'true');
	});

	$(document).on('keyup', function (e) {
		if (e.key === 'Escape') {
			$('.ec-modal.is-abierto').removeClass('is-abierto').attr('aria-hidden', 'true');
		}
	});

	// Pestañas del archivo de eventos (Próximos / En curso / Pasados).
	$(document).on('click', '.ec-tab', function () {
		var $tab = $(this);
		var estado = $tab.data('estado');
		var $wrap = $tab.closest('.ec-archivo');
		var $grid = $wrap.find('#ec-grid-eventos');

		$wrap.find('.ec-tab').removeClass('is-active').attr('aria-selected', 'false');
		$tab.addClass('is-active').attr('aria-selected', 'true');

		$grid.css('opacity', 0.4);

		$.post(EC_Data.ajax_url, {
			action: 'ec_filtrar_eventos',
			nonce: EC_Data.nonce,
			estado: estado
		}).done(function (resp) {
			if (resp.success) {
				$grid.html(resp.data.html);
			}
			$grid.css('opacity', 1);
		}).fail(function () {
			$grid.css('opacity', 1);
		});
	});

	// Envío del formulario de registro/reserva.
	$(document).on('submit', '.ec-form-registro', function (e) {
		e.preventDefault();
		var $form = $(this);
		var $boton = $form.find('.ec-form-submit');
		var $aviso = $form.find('.ec-form-aviso');
		var eventoId = $form.data('evento-id');

		$aviso.text('');
		$boton.prop('disabled', true).text(EC_Data.texto_cargando);

		$.post(EC_Data.ajax_url, {
			action: 'ec_registrar',
			nonce: EC_Data.nonce,
			evento_id: eventoId,
			nombre: $form.find('[name="nombre"]').val(),
			telefono: $form.find('[name="telefono"]').val(),
			email: $form.find('[name="email"]').val()
		}).done(function (resp) {
			if (!resp.success) {
				$aviso.text(resp.data && resp.data.mensaje ? resp.data.mensaje : EC_Data.texto_error);
				$boton.prop('disabled', false).text($boton.data('texto-original') || $boton.text());
				return;
			}

			if (resp.data.tipo === 'redirigir_checkout') {
				window.location.href = resp.data.checkout_url;
				return;
			}

			var $contenedor = $form.closest('.ec-modal-contenido');
			$form.hide();
			$contenedor.find('.ec-form-exito-mensaje').text(resp.data.mensaje);
			$contenedor.find('.ec-form-exito').prop('hidden', false);
		}).fail(function () {
			$aviso.text(EC_Data.texto_error);
			$boton.prop('disabled', false);
		});
	});

}(jQuery));
