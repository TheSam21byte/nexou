/**
 * NexoU (E2) — Accesibilidad por teclado de los menús desplegables nativos de phpBB.
 * - Fase 3: Escape cierra el menú abierto y devuelve el foco a su disparador.
 * - Fase 5: los disparadores <span class="dropdown-trigger"> de prosilver (filtros "Ordenar",
 *   herramientas de moderación rápida…) no podían recibir el foco; reciben tabindex="0" y
 *   role="button", y Enter/Espacio disparan el clic que phpBB ya escucha.
 * Reutiliza la API nativa (phpbb.dropdownHandles / phpbb.toggleDropdown); no cambia otro comportamiento.
 * Cargado con INCLUDEJS desde nexou_header_user.html.
 */
(function($) {
	'use strict';

	$('span.dropdown-trigger').each(function() {
		var $trigger = $(this);
		if ($trigger.attr('tabindex') === undefined) {
			$trigger.attr({ tabindex: '0', role: 'button', 'aria-haspopup': 'true' });
		}
	});

	$(document).on('keydown', 'span.dropdown-trigger', function(e) {
		if (e.key === 'Enter' || e.key === ' ') {
			e.preventDefault();
			$(this).trigger('click');
		}
	});

	$(document).on('keydown', function(e) {
		if (e.key !== 'Escape' || !window.phpbb || !phpbb.dropdownHandles) {
			return;
		}

		var $handles = $(phpbb.dropdownHandles);
		if (!$handles.length) {
			return;
		}

		var $trigger = $handles.last();
		$handles.each(phpbb.toggleDropdown);
		$trigger.trigger('focus');
	});
})(jQuery);
