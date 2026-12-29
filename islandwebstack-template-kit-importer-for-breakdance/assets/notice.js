/**
 * Remembers that the "Breakdance is missing" notice of IslandWebStack Template Kit
 * Importer for Breakdance was dismissed. Loaded only where that notice shows.
 */
(function () {
	'use strict';

	var cfg = window.IWSTKI_NOTICE || {};

	document.addEventListener('click', function (e) {
		if (!e.target.closest || !e.target.closest('.iwstki-bd-notice .notice-dismiss')) return;
		var body = new URLSearchParams();
		body.append('action', 'iwstki_dismiss_notice');
		body.append('nonce', cfg.nonce || '');
		fetch(cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body });
	});
})();
