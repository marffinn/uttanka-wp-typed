/**
 * Typed.js Shortcodes — initialize every [data-tjs-options] element.
 */
(function () {
	'use strict';

	function parseOptions(el) {
		var raw = el.getAttribute('data-tjs-options');
		if (!raw) return null;
		try {
			var options = JSON.parse(raw);
			if (options.loopCount === 'infinite' || options.loopCount === 'Infinity') {
				options.loopCount = Infinity;
			}
			return options;
		} catch (e) {
			return null;
		}
	}

	function initOne(el) {
		if (el.getAttribute('data-tjs-ready') === '1') return;
		if (typeof Typed === 'undefined') return;

		var options = parseOptions(el);
		if (!options) return;

		try {
			// eslint-disable-next-line no-new
			new Typed(el, options);
			el.setAttribute('data-tjs-ready', '1');
		} catch (err) {
			if (window.console && console.warn) {
				console.warn('Typed.js Shortcodes: failed to init', el, err);
			}
		}
	}

	function initAll(root) {
		var scope = root && root.querySelectorAll ? root : document;
		var nodes = scope.querySelectorAll('[data-tjs-options]:not([data-tjs-ready="1"])');
		for (var i = 0; i < nodes.length; i++) {
			initOne(nodes[i]);
		}
	}

	function boot() {
		initAll(document);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}

	// Support dynamically inserted content (page builders, AJAX, etc.).
	if (typeof MutationObserver !== 'undefined') {
		var obs = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var m = mutations[i];
				if (m.addedNodes && m.addedNodes.length) {
					initAll(m.target);
				}
			}
		});
		obs.observe(document.documentElement, { childList: true, subtree: true });
	}

	// Expose for manual re-init if needed.
	window.TJS = window.TJS || {};
	window.TJS.init = initAll;
})();
