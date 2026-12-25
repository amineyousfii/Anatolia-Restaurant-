/* Café Anatolia menu: Turkish | Portuguese switch on top of the server-rendered menu.
   The address shows the open menu (#menu-turco / #menu-portugues), so the link can be shared; without a
   link target the cuisine picked earlier in the visit opens again. Without this script both menus show
   one after the other. No dependencies. */
(function () {
	'use strict';
	var root = document.querySelector('[data-cam]');
	if (!root) { return; }
	var tablist = root.querySelector('.cam-tabs');
	var tabs = Array.prototype.slice.call(root.querySelectorAll('.cam-tab'));
	var panels = tabs.map(function (t) { return document.getElementById(t.getAttribute('aria-controls')); });
	if (!tablist || !tabs.length || panels.indexOf(null) !== -1) { return; }

	function calm() {
		return window.matchMedia('(prefers-reduced-motion: reduce)').matches && !document.documentElement.classList.contains('ca-motion');
	}

	root.classList.add('is-tabbed');
	tablist.hidden = false;
	panels.forEach(function (p, i) {
		p.setAttribute('role', 'tabpanel');
		p.setAttribute('aria-labelledby', tabs[i].id);
	});

	var current = -1;
	function select(menuId, focus, keepUrl) {
		var idx = panels.findIndex(function (p) { return p.id === menuId; });
		if (idx < 0) { return; }
		var changed = idx !== current;
		current = idx;
		tabs.forEach(function (t, i) {
			var on = i === idx;
			t.setAttribute('aria-selected', on ? 'true' : 'false');
			t.tabIndex = on ? 0 : -1;
			panels[i].hidden = !on;
		});
		if (changed && !calm()) {
			var p = panels[idx];
			p.classList.add('is-entering');
			requestAnimationFrame(function () { requestAnimationFrame(function () { p.classList.remove('is-entering'); }); });
		}
		if (focus) { tabs[idx].focus(); }
		if (!keepUrl && history.replaceState) {
			history.replaceState(null, '', location.pathname + location.search + '#' + menuId);
		}
		try { sessionStorage.setItem(KEY, menuId); } catch (e) { /* private mode */ }
	}
	var KEY = 'caMenuCuisine';

	tabs.forEach(function (t, i) {
		t.addEventListener('click', function () { select(panels[i].id, false); });
	});
	tablist.addEventListener('keydown', function (e) {
		var i = tabs.indexOf(document.activeElement);
		if (i < 0) { return; }
		var next = null;
		if (e.key === 'ArrowRight') { next = (i + 1) % tabs.length; }
		else if (e.key === 'ArrowLeft') { next = (i - 1 + tabs.length) % tabs.length; }
		else if (e.key === 'Home') { next = 0; }
		else if (e.key === 'End') { next = tabs.length - 1; }
		if (next === null) { return; }
		e.preventDefault();
		select(panels[next].id, true);
	});

	// A link to a menu (#menu-portugues) or a category (#saladas) opens that menu and shows the target.
	function fromHash(initial) {
		var id = decodeURIComponent(location.hash.slice(1));
		var el = id && document.getElementById(id);
		if (!el || !root.contains(el)) { return false; }
		var panel = el.closest('.cam-menu');
		if (!panel) { return false; }
		select(panel.id, false, true);
		// Hiding the other menu moved the target: jump to it again (uses the CSS scroll offsets).
		requestAnimationFrame(function () { el.scrollIntoView({ block: 'start', behavior: initial || calm() ? 'auto' : 'smooth' }); });
		return true;
	}
	// No link target: the cuisine chosen earlier in this visit (for example before switching language), else the first.
	if (!fromHash(true)) {
		var remembered = null;
		try { remembered = sessionStorage.getItem(KEY); } catch (e) { /* private mode */ }
		var known = remembered && panels.some(function (p) { return p.id === remembered; });
		select(known ? remembered : panels[0].id, false, true);
	}
	window.addEventListener('hashchange', function () { fromHash(false); });

	window.CAMenu = { select: select };
})();
