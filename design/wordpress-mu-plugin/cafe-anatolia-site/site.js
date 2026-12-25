/* Café Anatolia site script.
   1. Image viewer for the Gallery page tiles (a.ca-tile) and the menu posters.
   2. Header shadow after scrolling (#masthead.is-scrolled); on Home, the clear header over the hero photo.
   3. Phone menu: Escape closes it, focus moves into it when it opens and back to the button when it closes.
   4. Phone menu links to an anchor on the same page land below the sticky header.
   5. Gentle entrance for blocks marked .reveal.
   The current page link is marked by WordPress (current-menu-item, aria-current="page").
   No dependencies. Everything still works without this file: tiles open the photo file. */
(function () {
	'use strict';

	if (document.body.classList.contains('elementor-editor-active')) {
		return;
	}

	var isPt = (document.documentElement.lang || '').toLowerCase().indexOf('pt') === 0;
	var t = isPt
		? { dialog: 'Imagem ampliada', close: 'Fechar', prev: 'Imagem anterior', next: 'Imagem seguinte', of: 'de', zoomIn: 'Ampliar', zoomOut: 'Reduzir' }
		: { dialog: 'Enlarged image', close: 'Close', prev: 'Previous image', next: 'Next image', of: 'of', zoomIn: 'Zoom in', zoomOut: 'Zoom out' };

	/* ---------- 1. Image viewer (gallery photos and menu posters) ----------
	   openViewer(items, index, opts, trigger): items = [{ src, alt, caption }]; opts.zoom adds a zoom
	   toggle (fit ↔ actual size, drag or scroll to move around). Prev/next only when there are several. */
	var box = document.createElement('div');
	box.className = 'ca-lightbox';
	box.setAttribute('role', 'dialog');
	box.setAttribute('aria-modal', 'true');
	box.setAttribute('aria-label', t.dialog);
	box.hidden = true;
	box.innerHTML =
		'<figure class="ca-lightbox__figure">' +
		'<div class="ca-lightbox__stage"><img class="ca-lightbox__img" alt=""></div>' +
		'<figcaption class="ca-lightbox__caption"><span class="ca-lightbox__name"></span><span class="ca-lightbox__count"></span></figcaption>' +
		'</figure>' +
		'<button type="button" class="ca-lightbox__btn ca-lightbox__close" aria-label="' + t.close + '">&times;</button>' +
		'<button type="button" class="ca-lightbox__btn ca-lightbox__zoom" aria-pressed="false" aria-label="' + t.zoomIn + '">+</button>' +
		'<button type="button" class="ca-lightbox__btn ca-lightbox__prev" aria-label="' + t.prev + '">&lsaquo;</button>' +
		'<button type="button" class="ca-lightbox__btn ca-lightbox__next" aria-label="' + t.next + '">&rsaquo;</button>';
	document.body.appendChild(box);

	var stage = box.querySelector('.ca-lightbox__stage');
	var imgEl = box.querySelector('.ca-lightbox__img');
	var nameEl = box.querySelector('.ca-lightbox__name');
	var countEl = box.querySelector('.ca-lightbox__count');
	var closeBtn = box.querySelector('.ca-lightbox__close');
	var zoomBtn = box.querySelector('.ca-lightbox__zoom');
	var prevBtn = box.querySelector('.ca-lightbox__prev');
	var nextBtn = box.querySelector('.ca-lightbox__next');
	var viewItems = [];
	var current = 0;
	var opener = null;
	var canZoom = false;
	var inerted = [];

	var setZoom = function (on) {
		if (!canZoom) { on = false; }
		box.classList.toggle('is-zoomed', on);
		zoomBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
		zoomBtn.setAttribute('aria-label', on ? t.zoomOut : t.zoomIn);
		zoomBtn.textContent = on ? '−' : '+';
		if (on) {
			// start in the top-left corner of the full-size image
			stage.scrollTop = 0;
			stage.scrollLeft = 0;
		}
	};

	var show = function (index) {
		current = (index + viewItems.length) % viewItems.length;
		var item = viewItems[current];
		setZoom(false);
		imgEl.src = item.src;
		imgEl.alt = item.alt;
		nameEl.textContent = item.caption;
		countEl.textContent = viewItems.length > 1 ? (current + 1) + ' ' + t.of + ' ' + viewItems.length : '';
	};

	var visibleButtons = function () {
		return [closeBtn, zoomBtn, prevBtn, nextBtn].filter(function (b) { return !b.hidden; });
	};

	var openViewer = function (items, index, opts, trigger) {
		viewItems = items;
		canZoom = !!(opts && opts.zoom);
		opener = trigger || null;
		zoomBtn.hidden = !canZoom;
		prevBtn.hidden = nextBtn.hidden = items.length < 2;
		box.classList.toggle('can-zoom', canZoom);
		show(index);
		box.hidden = false;
		// the rest of the page is out of reach while the viewer is open
		inerted = Array.prototype.filter.call(document.body.children, function (el) { return el !== box && !el.inert; });
		inerted.forEach(function (el) { el.inert = true; });
		document.documentElement.classList.add('ca-lightbox-open');
		window.requestAnimationFrame(function () { box.classList.add('is-open'); });
		closeBtn.focus();
	};

	var close = function () {
		box.classList.remove('is-open');
		box.hidden = true;
		setZoom(false);
		inerted.forEach(function (el) { el.inert = false; });
		inerted = [];
		document.documentElement.classList.remove('ca-lightbox-open');
		imgEl.removeAttribute('src');
		if (opener) { opener.focus(); }
	};

	var plainClick = function (event) {
		// ctrl/cmd/shift-click and middle-click keep their normal meaning (open the file in a new tab)
		return !(event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0);
	};

	closeBtn.addEventListener('click', close);
	zoomBtn.addEventListener('click', function () { setZoom(!box.classList.contains('is-zoomed')); });
	prevBtn.addEventListener('click', function () { show(current - 1); });
	nextBtn.addEventListener('click', function () { show(current + 1); });
	box.addEventListener('click', function (event) {
		if (event.target === box) { close(); }
	});

	// Zoomed: click (without dragging) on the image toggles the zoom; dragging moves the image around.
	var drag = null;
	imgEl.addEventListener('pointerdown', function (event) {
		if (!canZoom) { return; }
		drag = { x: event.clientX, y: event.clientY, left: stage.scrollLeft, top: stage.scrollTop, moved: false };
		if (box.classList.contains('is-zoomed')) { imgEl.setPointerCapture(event.pointerId); }
	});
	imgEl.addEventListener('pointermove', function (event) {
		if (!drag || !box.classList.contains('is-zoomed')) { return; }
		var dx = event.clientX - drag.x, dy = event.clientY - drag.y;
		if (Math.abs(dx) + Math.abs(dy) > 4) { drag.moved = true; }
		stage.scrollLeft = drag.left - dx;
		stage.scrollTop = drag.top - dy;
	});
	imgEl.addEventListener('pointerup', function () {
		if (drag && !drag.moved && canZoom) { setZoom(!box.classList.contains('is-zoomed')); }
		drag = null;
	});
	imgEl.addEventListener('pointercancel', function () { drag = null; });

	document.addEventListener('keydown', function (event) {
		if (box.hidden) { return; }
		if (event.key === 'Escape') {
			event.preventDefault();
			close();
		} else if (event.key === 'ArrowLeft' && viewItems.length > 1 && !box.classList.contains('is-zoomed')) {
			show(current - 1);
		} else if (event.key === 'ArrowRight' && viewItems.length > 1 && !box.classList.contains('is-zoomed')) {
			show(current + 1);
		} else if (canZoom && (event.key === 'z' || event.key === 'Z')) {
			setZoom(!box.classList.contains('is-zoomed'));
		} else if (canZoom && (event.key === '+' || event.key === '=')) {
			setZoom(true);
		} else if (canZoom && (event.key === '-' || event.key === '_')) {
			setZoom(false);
		} else if (event.key === 'Tab') {
			// keep focus inside the dialog
			var focusables = visibleButtons();
			var i = focusables.indexOf(document.activeElement);
			event.preventDefault();
			var nextIndex = event.shiftKey ? (i <= 0 ? focusables.length - 1 : i - 1) : (i + 1) % focusables.length;
			focusables[nextIndex].focus();
		}
	});

	// swipe left / right on touch screens (not while zoomed: then a swipe moves the image)
	var touchX = null;
	box.addEventListener('touchstart', function (event) {
		touchX = event.changedTouches[0].clientX;
	}, { passive: true });
	box.addEventListener('touchend', function (event) {
		if (touchX === null || viewItems.length < 2 || box.classList.contains('is-zoomed')) { touchX = null; return; }
		var dx = event.changedTouches[0].clientX - touchX;
		touchX = null;
		if (Math.abs(dx) > 50) { show(dx < 0 ? current + 1 : current - 1); }
	}, { passive: true });

	// Gallery tiles: one set, captions from the tile caption (or the photo's alt text).
	var tiles = Array.prototype.slice.call(document.querySelectorAll('.ca-gallery a.ca-tile, #gallery a.g-tile'));
	if (tiles.length) {
		var galleryItems = tiles.map(function (tile) {
			var img = tile.querySelector('img');
			var name = tile.querySelector('.ca-tile-cap, .g-caption, .g-board-name');
			var alt = img ? img.getAttribute('alt') || '' : '';
			return { src: tile.getAttribute('href'), alt: alt, caption: name ? name.textContent.trim() : alt };
		});
		tiles.forEach(function (tile, index) {
			tile.addEventListener('click', function (event) {
				if (!plainClick(event)) { return; }
				event.preventDefault();
				openViewer(galleryItems, index, { zoom: false }, tile);
			});
		});
	}

	// Single images with zoom (the menu posters): <a href="image" data-ca-viewer data-ca-viewer-alt="…">.
	document.addEventListener('click', function (event) {
		var a = event.target.closest ? event.target.closest('a[data-ca-viewer]') : null;
		if (!a || !plainClick(event)) { return; }
		event.preventDefault();
		var alt = a.getAttribute('data-ca-viewer-alt') || '';
		openViewer([{ src: a.getAttribute('href'), alt: alt, caption: alt }], 0, { zoom: true }, a);
	});

	/* The reviews are quoted in their original English: tell screen readers (and translators) so. */
	if (isPt) {
		Array.prototype.forEach.call(document.querySelectorAll('.ca-review-text, #reviews .review-text'), function (p) { p.setAttribute('lang', 'en'); });
	}

	/* ---------- 2. Header: shadow after scrolling; on Home, clear over the hero photo ----------
	   Home (html.ca-hero-overlay, set in the head): the header stays clear while the photo is under it and the
	   phone menu is closed, then becomes the compact ivory header. The switch point does not depend on the
	   header's own height (it changes with the switch), so it cannot flicker. On phones the admin bar (logged-in
	   users) scrolls away, so the fixed header follows it up to the top of the screen. */
	var header = document.getElementById('masthead');
	var root = document.documentElement;
	var hero = root.classList.contains('ca-hero-overlay') ? document.querySelector('.elementor .ca-hero') : null;
	if (root.classList.contains('ca-hero-overlay') && (!hero || !header)) {
		root.classList.remove('ca-hero-overlay', 'ca-header-clear'); // no hero on this page: normal header
		hero = null;
	}
	var adminBar = document.getElementById('wpadminbar');
	var menuOpen = false;
	var updateHeader = function () {};
	if (header) {
		updateHeader = function () {
			var y = window.scrollY;
			header.classList.toggle('is-scrolled', y > 8);
			if (!hero) { return; }
			if (adminBar && window.innerWidth <= 600) {
				header.style.top = Math.max(0, adminBar.offsetHeight - y) + 'px';
			} else if (header.style.top) {
				header.style.top = '';
			}
			var tall = parseFloat(window.getComputedStyle(root).getPropertyValue('--ca-header-tall')) || 76;
			var clear = !menuOpen && hero.getBoundingClientRect().bottom > header.getBoundingClientRect().top + tall;
			root.classList.toggle('ca-header-clear', clear);
		};
		window.addEventListener('scroll', updateHeader, { passive: true });
		window.addEventListener('resize', updateHeader);
		updateHeader();
	}

	/* ---------- 3. Phone menu (Astra's dropdown) ----------
	   Astra opens and closes the panel and sets aria-expanded on its button; this adds the keyboard parts:
	   focus goes to the first link when the panel opens, Escape closes it, focus returns to the button. */
	var toggle = header ? header.querySelector('#ast-mobile-header .menu-toggle') : null;
	var panel = header ? header.querySelector('#ast-mobile-header .ast-mobile-header-content') : null;
	if (toggle && panel) {
		panel.id = panel.id || 'ca-mobile-menu';
		toggle.setAttribute('aria-controls', panel.id);
		toggle.setAttribute('aria-label', isPt ? 'Menu' : 'Menu');
		var isOpen = function () { return toggle.getAttribute('aria-expanded') === 'true'; };
		var lastOpen = isOpen();
		new MutationObserver(function () {
			var open = isOpen();
			if (open === lastOpen) { return; }
			lastOpen = open;
			menuOpen = open; // Home: the open menu always sits on the ivory header
			updateHeader();
			if (open) {
				var first = panel.querySelector('a[href]');
				// after Astra has made the panel visible
				window.requestAnimationFrame(function () { if (first) { first.focus({ preventScroll: true }); } });
			}
		}).observe(toggle, { attributes: true, attributeFilter: ['aria-expanded'] });
		document.addEventListener('keydown', function (event) {
			if (event.key !== 'Escape' || !isOpen() || !box.hidden) { return; }
			event.preventDefault();
			toggle.click();
			toggle.focus();
		});
	}

	/* ---------- 5. Gentle entrance for blocks marked .reveal ----------
	   Only blocks that start below the screen are hidden (by this script, never in the HTML), then fade
	   in with a 12px rise as they come into view. Off under "reduce motion" unless ?motion is on. */
	var calmPage = window.matchMedia('(prefers-reduced-motion: reduce)').matches && !document.documentElement.classList.contains('ca-motion');
	var revealEls = Array.prototype.slice.call(document.querySelectorAll('.elementor .reveal'));
	if (!calmPage && revealEls.length && 'IntersectionObserver' in window) {
		var viewH = window.innerHeight || document.documentElement.clientHeight;
		var pending = revealEls.filter(function (el) { return el.getBoundingClientRect().top > viewH * 0.92; });
		if (pending.length) {
			document.documentElement.classList.add('js-reveal');
			pending.forEach(function (el) { el.classList.add('is-pending'); });
			var observerAlive = false;
			var revealObserver = new IntersectionObserver(function (entries) {
				observerAlive = true;
				var batch = entries.filter(function (e) { return e.isIntersecting; }).map(function (e) { return e.target; });
				batch.sort(function (a, b) {
					var ra = a.getBoundingClientRect(), rb = b.getBoundingClientRect();
					return (ra.top - rb.top) || (ra.left - rb.left);
				});
				batch.forEach(function (el, i) {
					revealObserver.unobserve(el);
					el.style.transitionDelay = (Math.min(i, 3) * 60) + 'ms'; // blocks entering together: small stagger, max 180ms
					el.classList.add('is-in');
					el.classList.remove('is-pending');
					var done = function () {
						el.style.transitionDelay = '';
						el.classList.remove('is-in');
						el.removeEventListener('transitionend', done);
					};
					el.addEventListener('transitionend', done);
				});
			}, { rootMargin: '0px 0px -8% 0px', threshold: 0 });
			pending.forEach(function (el) { revealObserver.observe(el); });
			// Safety net: the observer always reports once right after observe(). If it never does (a
			// throttled or unusual browser), show everything rather than leave content hidden.
			setTimeout(function () {
				if (observerAlive) { return; }
				revealObserver.disconnect();
				document.documentElement.classList.remove('js-reveal');
				pending.forEach(function (el) { el.classList.remove('is-pending'); });
			}, 3000);
		}
	}

	/* ---------- 4. Phone menu links land below the sticky header ----------
	   The theme closes the phone menu after the jump, which leaves the section top under the header.
	   Jump again once the menu has closed; scrollIntoView respects the CSS scroll offsets. */
	document.addEventListener('click', function (e) {
		var link = e.target.closest ? e.target.closest('.ast-mobile-header-content a[href*="#"]') : null;
		if (!link || !link.hash || link.pathname.replace(/\/$/, '') !== location.pathname.replace(/\/$/, '')) {
			return;
		}
		var target = document.getElementById(decodeURIComponent(link.hash.slice(1)));
		if (!target) {
			return;
		}
		setTimeout(function () { target.scrollIntoView({ block: 'start' }); }, 80);
	});
})();
