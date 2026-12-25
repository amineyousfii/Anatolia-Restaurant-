/* Café Anatolia: behaviour layer (no dependencies).
   - sticky header state + active section in the navigation
   - mobile menu (focus trap, Escape, focus return)
   - hero entrance + one-time scroll reveals
   - menu category bar with active category
   - gallery lightbox (prev/next, Escape, arrows, swipe, focus management)
   Content is visible without this file; see interactions.css. */
(function () {
  'use strict';

  var root = document.documentElement;
  window.__anatoliaReady = true;
  root.classList.remove('no-anim');

  var params = new URLSearchParams(location.search);
  if (params.has('motion')) root.classList.add('force-motion');
  var reduceMotion = !root.classList.contains('force-motion') &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var lang = (root.lang || 'pt').slice(0, 2);
  var t = lang === 'en'
    ? { close: 'Close', prev: 'Previous photo', next: 'Next photo', prevShort: 'Previous', nextShort: 'Next', dialog: 'Photo gallery', of: 'of', openMenu: 'Open menu', closeMenu: 'Close menu' }
    : { close: 'Fechar', prev: 'Foto anterior', next: 'Foto seguinte', prevShort: 'Anterior', nextShort: 'Seguinte', dialog: 'Galeria de fotos', of: 'de', openMenu: 'Abrir menu', closeMenu: 'Fechar menu' };

  var FOCUSABLE = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

  function trapTab(container, e) {
    var items = Array.prototype.filter.call(container.querySelectorAll(FOCUSABLE), function (el) {
      return el.offsetParent !== null || el === document.activeElement;
    });
    if (!items.length) return;
    var first = items[0], last = items[items.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  function setInert(on, except) {
    ['main', '.site-footer', '.site-header'].forEach(function (sel) {
      var el = document.querySelector(sel);
      if (!el || (except && el.contains(except))) return;
      if (on) el.setAttribute('inert', ''); else el.removeAttribute('inert');
    });
  }

  /* ---------- Header state ---------- */
  var header = document.querySelector('.site-header');
  var ticking = false;

  /* ---------- Active section (nav) ---------- */
  var navLinks = Array.prototype.slice.call(document.querySelectorAll('.nav-link[href^="#"], .mobile-link[href^="#"]'));
  var navTargets = [];
  navLinks.forEach(function (a) {
    var id = a.getAttribute('href').slice(1);
    var el = document.getElementById(id);
    if (el && navTargets.indexOf(el) === -1) navTargets.push(el);
  });

  /* ---------- Menu categories ---------- */
  var catBar = document.querySelector('.menu-cats');
  var catLinks = catBar ? Array.prototype.slice.call(catBar.querySelectorAll('a[href^="#"]')) : [];
  var catTargets = catLinks.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
  var menuSection = document.getElementById('menu');
  var lastCat = null;

  function currentBy(targets, line) {
    var current = null, best = -Infinity;
    targets.forEach(function (el) {
      if (!el) return;
      var top = el.getBoundingClientRect().top;
      if (top <= line && top > best) { best = top; current = el; }
    });
    return current;
  }

  function onScroll() {
    ticking = false;
    var y = window.scrollY || window.pageYOffset;
    if (header) header.classList.toggle('is-scrolled', y > 8);

    var vh = window.innerHeight;
    var active = currentBy(navTargets, vh * 0.4);
    if (y < 40) active = navTargets[0] || active;
    navLinks.forEach(function (a) {
      var on = active && a.getAttribute('href') === '#' + active.id;
      if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
    });

    if (catLinks.length && menuSection) {
      var r = menuSection.getBoundingClientRect();
      var cat = (r.top < vh * 0.5 && r.bottom > 0) ? currentBy(catTargets, vh * 0.35) : null;
      if (!cat && r.top < vh * 0.5 && r.bottom > 0) cat = catTargets[0];
      if (cat !== lastCat) {
        lastCat = cat;
        catLinks.forEach(function (a, i) {
          if (catTargets[i] === cat) {
            a.setAttribute('aria-current', 'true');
            // keep the active chip visible in the horizontal bar (tablet/phone)
            if (catBar.scrollWidth > catBar.clientWidth) {
              var left = a.offsetLeft - (catBar.clientWidth - a.offsetWidth) / 2;
              catBar.scrollTo({ left: Math.max(0, left), behavior: reduceMotion ? 'auto' : 'smooth' });
            }
          } else {
            a.removeAttribute('aria-current');
          }
        });
      }
    }
  }

  window.addEventListener('scroll', function () {
    if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
  }, { passive: true });
  window.addEventListener('resize', onScroll);
  onScroll();

  /* ---------- Mobile menu ---------- */
  var toggle = document.querySelector('.menu-toggle');
  var panel = document.getElementById('mobile-menu');
  var menuOpen = false;

  function openMenu() {
    if (!panel || menuOpen) return;
    menuOpen = true;
    panel.hidden = false;
    void panel.offsetWidth;
    panel.classList.add('is-open');
    toggle.setAttribute('aria-expanded', 'true');
    toggle.setAttribute('aria-label', t.closeMenu);
    document.body.classList.add('is-locked');
    if (header) header.classList.add('menu-open');
    var main = document.querySelector('main');
    var footer = document.querySelector('.site-footer');
    if (main) main.setAttribute('inert', '');
    if (footer) footer.setAttribute('inert', '');
    var first = panel.querySelector('a');
    if (first) first.focus();
  }

  function closeMenu(returnFocus) {
    if (!panel || !menuOpen) return;
    menuOpen = false;
    panel.classList.remove('is-open');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', t.openMenu);
    document.body.classList.remove('is-locked');
    if (header) header.classList.remove('menu-open');
    var main = document.querySelector('main');
    var footer = document.querySelector('.site-footer');
    if (main) main.removeAttribute('inert');
    if (footer) footer.removeAttribute('inert');
    var done = function () { if (!menuOpen) panel.hidden = true; };
    if (reduceMotion) done(); else setTimeout(done, 230);
    if (returnFocus) toggle.focus();
    onScroll();
  }

  if (toggle && panel) {
    toggle.addEventListener('click', function () { if (menuOpen) closeMenu(true); else openMenu(); });
    panel.addEventListener('click', function (e) {
      var a = e.target.closest('a');
      if (a) closeMenu(false);
    });
    document.addEventListener('keydown', function (e) {
      if (!menuOpen) return;
      if (e.key === 'Escape') { e.preventDefault(); closeMenu(true); }
      if (e.key === 'Tab') {
        // trap focus inside the header (toggle + panel)
        var scope = header;
        trapTab(scope, e);
      }
    });
    window.addEventListener('resize', function () { if (window.innerWidth > 767) closeMenu(false); });
  }

  /* ---------- Hero entrance ---------- */
  var hero = document.querySelector('.hero');
  if (hero) {
    var heroImg = hero.querySelector('.hero-img');
    var ready = function () { requestAnimationFrame(function () { hero.classList.add('is-ready'); }); };
    if (reduceMotion || !heroImg) ready();
    else {
      var fallback = setTimeout(ready, 900);
      var go = function () { clearTimeout(fallback); ready(); };
      if (heroImg.complete) go();
      else if (heroImg.decode) heroImg.decode().then(go, go);
      else heroImg.addEventListener('load', go, { once: true });
    }
  }

  /* ---------- Reveals (once) ---------- */
  var revealEls = Array.prototype.slice.call(document.querySelectorAll('[data-reveal]'));
  revealEls.forEach(function (el) {
    var d = el.getAttribute('data-reveal-delay');
    if (d) el.style.setProperty('--reveal-delay', d + 'ms');
  });
  if (reduceMotion || !('IntersectionObserver' in window)) {
    revealEls.forEach(function (el) { el.classList.add('is-revealed'); });
  } else {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-revealed');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    revealEls.forEach(function (el) { io.observe(el); });
  }

  /* ---------- Lightbox ---------- */
  var links = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
  if (links.length) {
    var lb = document.createElement('div');
    lb.className = 'lb';
    lb.hidden = true;
    lb.setAttribute('role', 'dialog');
    lb.setAttribute('aria-modal', 'true');
    lb.setAttribute('aria-label', t.dialog);
    lb.innerHTML =
      '<div class="lb-top"><p class="lb-count" aria-live="polite"></p>' +
      '<button type="button" class="lb-btn lb-close">' + t.close + '</button></div>' +
      '<div class="lb-stage">' +
      '<button type="button" class="lb-btn lb-arrow lb-prev" aria-label="' + t.prev + '">&#8592;</button>' +
      '<figure class="lb-figure"><img class="lb-img" alt=""><figcaption class="lb-caption"></figcaption></figure>' +
      '<button type="button" class="lb-btn lb-arrow lb-next" aria-label="' + t.next + '">&#8594;</button>' +
      '</div>' +
      '<div class="lb-bottom-nav"><button type="button" class="lb-btn lb-prev2">&#8592; ' + t.prevShort + '</button>' +
      '<button type="button" class="lb-btn lb-next2">' + t.nextShort + ' &#8594;</button></div>';
    document.body.appendChild(lb);

    var img = lb.querySelector('.lb-img');
    var cap = lb.querySelector('.lb-caption');
    var count = lb.querySelector('.lb-count');
    var index = 0, opener = null, isOpen = false;

    function show(i) {
      index = (i + links.length) % links.length;
      var a = links[index];
      var thumb = a.querySelector('img');
      img.classList.add('is-loading');
      var next = new Image();
      next.onload = next.onerror = function () {
        img.src = a.href;
        img.alt = thumb ? thumb.alt : '';
        img.classList.remove('is-loading');
      };
      next.src = a.href;
      cap.textContent = a.getAttribute('data-caption') || '';
      count.textContent = (index + 1) + ' ' + t.of + ' ' + links.length;
      // preload neighbours
      [index + 1, index - 1].forEach(function (n) {
        var l = links[(n + links.length) % links.length];
        var p = new Image(); p.src = l.href;
      });
    }

    function open(i, trigger) {
      opener = trigger;
      isOpen = true;
      lb.hidden = false;
      void lb.offsetWidth;
      lb.classList.add('is-open');
      document.body.classList.add('is-locked');
      setInert(true);
      show(i);
      lb.querySelector('.lb-close').focus();
    }

    function close() {
      if (!isOpen) return;
      isOpen = false;
      lb.classList.remove('is-open');
      document.body.classList.remove('is-locked');
      setInert(false);
      var done = function () { if (!isOpen) lb.hidden = true; };
      if (reduceMotion) done(); else setTimeout(done, 230);
      if (opener) opener.focus();
    }

    links.forEach(function (a, i) {
      a.addEventListener('click', function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
        e.preventDefault();
        open(i, a);
      });
    });

    lb.querySelector('.lb-close').addEventListener('click', close);
    lb.querySelector('.lb-prev').addEventListener('click', function () { show(index - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function () { show(index + 1); });
    lb.querySelector('.lb-prev2').addEventListener('click', function () { show(index - 1); });
    lb.querySelector('.lb-next2').addEventListener('click', function () { show(index + 1); });
    lb.addEventListener('click', function (e) {
      if (e.target === lb || e.target.classList.contains('lb-stage') || e.target.classList.contains('lb-figure')) close();
    });

    document.addEventListener('keydown', function (e) {
      if (!isOpen) return;
      if (e.key === 'Escape') { e.preventDefault(); close(); }
      else if (e.key === 'ArrowRight') { e.preventDefault(); show(index + 1); }
      else if (e.key === 'ArrowLeft') { e.preventDefault(); show(index - 1); }
      else if (e.key === 'Tab') trapTab(lb, e);
    });

    var startX = null;
    lb.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (startX === null) return;
      var dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 45) show(index + (dx < 0 ? 1 : -1));
      startX = null;
    });
  }
})();
