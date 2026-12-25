/* Café Anatolia booking app.
   Mounts into #ca-reserve-app (reservations) and #ca-order-links (ordering links).
   Everything is checked again on the server; nothing is stored in the browser except the
   private test key (sessionStorage, test mode only). No external requests. */
(function () {
	'use strict';

	var BOOT = window.CAB_BOOT || {};
	var LANG = BOOT.lang === 'en' ? 'en' : 'pt';
	var LOCALE = LANG === 'en' ? 'en-GB' : 'pt-PT';
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	var T = {
		pt: {
			loading: 'A carregar…',
			switchLabel: 'Encomendar ou reservar',
			tabOrder: 'Encomendar online',
			tabReserve: 'Reservar mesa',
			test: 'Modo de teste: as reservas feitas aqui não são reais e ficam marcadas como TESTE.',
			closedTitle: 'Reservas online em breve',
			closedText: 'Por agora, para reservar mesa, ligue-nos.',
			call: 'Ligar',
			step: 'Passo',
			of: 'de',
			steps: ['Data e hora', 'Os seus dados', 'Confirmar'],
			party: 'Número de pessoas',
			fewer: 'Menos uma pessoa',
			more: 'Mais uma pessoa',
			people: function (n) { return n === 1 ? '1 pessoa' : n + ' pessoas'; },
			group: function (max) { return 'Mais de ' + max + ' pessoas? '; },
			groupLink: 'Contacte-nos para grupos',
			date: 'Data',
			prevMonth: 'Mês anterior',
			nextMonth: 'Mês seguinte',
			today: 'hoje',
			selected: 'selecionado',
			st: { available: 'com mesas', full: 'esgotado', closed: 'fechado', past: 'indisponível', out_of_window: 'indisponível', too_soon: 'indisponível', party: 'indisponível' },
			legendAvail: 'Com mesas',
			legendNone: 'Sem mesas ou fechado',
			checking: 'A verificar disponibilidade…',
			time: 'Hora',
			pickDate: 'Escolha um dia no calendário para ver as horas.',
			slotsFor: function (d) { return 'Horas disponíveis para ' + d; },
			none: 'Não há mesas disponíveis para esta seleção. Experimente outra data ou outro número de pessoas.',
			nearby: 'Dias próximos com mesas:',
			timeCleared: 'A hora escolhida já não está disponível. Escolha outra.',
			cont: 'Continuar',
			back: 'Voltar',
			needDateTime: 'Escolha um dia e uma hora para continuar.',
			name: 'Nome completo',
			email: 'Email',
			phone: 'Telefone',
			optional: '(opcional)',
			requests: 'Pedidos especiais',
			requestsPh: 'Necessidades de acessibilidade, uma cadeira de bebé ou outra coisa que devamos saber.',
			requestsNote: 'Os pedidos especiais estão sujeitos a disponibilidade.',
			errName: 'Escreva o seu nome (pelo menos 2 letras).',
			errEmail: 'Escreva um email válido, por exemplo nome@exemplo.pt.',
			errPhone: 'Escreva um número de telefone válido.',
			errPhoneReq: 'Escreva o seu número de telefone.',
			errLong: 'Use no máximo 500 caracteres.',
			review: 'Confirme o seu pedido',
			edit: 'Alterar',
			when: 'Data e hora',
			guests: 'Pessoas',
			contact: 'Contacto',
			privacy: 'Usamos os seus dados apenas para gerir esta reserva.',
			privacyLink: 'Política de privacidade',
			submitRequest: 'Pedir mesa',
			submitConfirm: 'Confirmar reserva',
			requestNote: 'A equipa confirma cada pedido. Receberá a confirmação por email.',
			sending: 'A enviar…',
			lisbon: 'hora de Lisboa',
			okPendingTitle: 'Pedido recebido',
			okPendingText: 'O seu pedido ainda não está confirmado. A equipa vai confirmá-lo e avisá-lo por email.',
			okConfirmedTitle: 'Mesa confirmada',
			okConfirmedText: 'Está tudo pronto. Esperamos por si.',
			emailSent: function (e) { return 'Enviámos os detalhes para ' + e + '.'; },
			emailNotSent: 'Não conseguimos enviar o email de confirmação. Guarde a referência acima.',
			reference: 'Referência',
			status: 'Estado',
			stPending: 'A aguardar confirmação',
			stConfirmed: 'Confirmada',
			stCancelled: 'Cancelada',
			stCompleted: 'Concluída',
			addCal: 'Adicionar ao calendário',
			manage: 'Guarde o link do email para ver ou cancelar a reserva.',
			newBooking: 'Fazer outra reserva',
			testDone: 'Reserva de TESTE: não é real.',
			cancel: 'Cancelar reserva',
			cancelAsk: 'Quer mesmo cancelar esta reserva?',
			cancelYes: 'Sim, cancelar',
			cancelNo: 'Não',
			cancelled: 'A sua reserva foi cancelada.',
			manageTitle: 'A sua reserva',
			notFound: 'Não encontrámos esta reserva. Verifique o link do email ou ligue-nos.',
			errNetwork: 'Não foi possível contactar o servidor. Verifique a ligação e tente outra vez. Os seus dados foram mantidos.',
			errBusy: 'Estamos a processar outro pedido. Tente outra vez dentro de momentos.',
			errTaken: 'Essa hora acabou de ficar ocupada. Escolha outra hora; os seus dados foram mantidos.',
			errDuplicate: 'Já tem uma reserva para este dia e esta hora.',
			errRate: 'Demasiadas tentativas. Espere um pouco ou ligue-nos.',
			errVerify: 'Não conseguimos validar o formulário. Recarregue a página e tente outra vez.',
			errFields: 'Verifique os campos assinalados.',
			retry: 'Tentar outra vez',
			orderCall: 'Ligar para encomendar',
			orderOn: function (n) { return 'Encomendar na ' + n; },
			orderFb: 'Encomendar pelo Facebook'
		},
		en: {
			loading: 'Loading…',
			switchLabel: 'Order or reserve',
			tabOrder: 'Order online',
			tabReserve: 'Reserve a Table',
			test: 'Test mode: bookings made here are not real and are marked TEST.',
			closedTitle: 'Online booking is coming soon',
			closedText: 'For now, call us to reserve a table.',
			call: 'Call',
			step: 'Step',
			of: 'of',
			steps: ['Date and time', 'Your details', 'Review'],
			party: 'Party size',
			fewer: 'One fewer guest',
			more: 'One more guest',
			people: function (n) { return n === 1 ? '1 guest' : n + ' guests'; },
			group: function (max) { return 'More than ' + max + ' guests? '; },
			groupLink: 'Contact us for a group booking',
			date: 'Date',
			prevMonth: 'Previous month',
			nextMonth: 'Next month',
			today: 'today',
			selected: 'selected',
			st: { available: 'tables available', full: 'fully booked', closed: 'closed', past: 'unavailable', out_of_window: 'unavailable', too_soon: 'unavailable', party: 'unavailable' },
			legendAvail: 'Tables available',
			legendNone: 'Fully booked or closed',
			checking: 'Checking availability…',
			time: 'Time',
			pickDate: 'Choose a day in the calendar to see the times.',
			slotsFor: function (d) { return 'Available times for ' + d; },
			none: 'No tables are available for this selection. Please try another date or party size.',
			nearby: 'Nearby dates with tables:',
			timeCleared: 'Your chosen time is no longer available. Please choose another.',
			cont: 'Continue',
			back: 'Back',
			needDateTime: 'Choose a day and a time to continue.',
			name: 'Full name',
			email: 'Email address',
			phone: 'Phone number',
			optional: '(optional)',
			requests: 'Special requests',
			requestsPh: 'Accessibility needs, a high chair, or anything else we should know.',
			requestsNote: 'Special requests are subject to availability.',
			errName: 'Please enter your name (at least 2 letters).',
			errEmail: 'Please enter a valid email address, like name@example.com.',
			errPhone: 'Please enter a valid phone number.',
			errPhoneReq: 'Please enter your phone number.',
			errLong: 'Please use 500 characters or fewer.',
			review: 'Review your booking',
			edit: 'Edit',
			when: 'Date and time',
			guests: 'Guests',
			contact: 'Contact',
			privacy: 'We only use your details to manage this booking.',
			privacyLink: 'Privacy policy',
			submitRequest: 'Request a table',
			submitConfirm: 'Confirm reservation',
			requestNote: 'Our team confirms every request. You will get the confirmation by email.',
			sending: 'Sending…',
			lisbon: 'Lisbon time',
			okPendingTitle: 'Request received',
			okPendingText: 'Your request is not confirmed yet. Our team will confirm it and let you know by email.',
			okConfirmedTitle: 'Table confirmed',
			okConfirmedText: 'You are all set. We look forward to welcoming you.',
			emailSent: function (e) { return 'We have sent the details to ' + e + '.'; },
			emailNotSent: 'We could not send the confirmation email. Please keep the reference above.',
			reference: 'Reference',
			status: 'Status',
			stPending: 'Waiting for confirmation',
			stConfirmed: 'Confirmed',
			stCancelled: 'Cancelled',
			stCompleted: 'Completed',
			addCal: 'Add to calendar',
			manage: 'Keep the link in your email to see or cancel your booking.',
			newBooking: 'Make another booking',
			testDone: 'TEST booking: not real.',
			cancel: 'Cancel booking',
			cancelAsk: 'Do you really want to cancel this booking?',
			cancelYes: 'Yes, cancel',
			cancelNo: 'No',
			cancelled: 'Your booking has been cancelled.',
			manageTitle: 'Your booking',
			notFound: 'We could not find this booking. Check the link in your email or call us.',
			errNetwork: 'We could not reach the server. Check your connection and try again. Your details have been kept.',
			errBusy: 'We are processing another request. Please try again in a moment.',
			errTaken: 'That time has just been taken. Please choose another time; your details have been kept.',
			errDuplicate: 'You already have a booking for this date and time.',
			errRate: 'Too many attempts. Please wait a little or call us.',
			errVerify: 'We could not verify the form. Please reload the page and try again.',
			errFields: 'Please check the highlighted fields.',
			retry: 'Try again',
			orderCall: 'Call to order',
			orderOn: function (n) { return 'Order on ' + n; },
			orderFb: 'Order via Facebook'
		}
	}[LANG];

	/* ---------- tiny helpers ---------- */
	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach(function (k) {
				var v = attrs[k];
				if (v === null || v === undefined || v === false) { return; }
				if (k === 'text') { node.textContent = v; }
				else if (k === 'className') { node.className = v; }
				else if (k.indexOf('on') === 0 && typeof v === 'function') { node.addEventListener(k.slice(2), v); }
				else { node.setAttribute(k, v === true ? '' : v); }
			});
		}
		(children || []).forEach(function (c) {
			if (c === null || c === undefined || c === false) { return; }
			node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
		});
		return node;
	}
	function uuid() {
		if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
		var s = '';
		for (var i = 0; i < 32; i++) { s += Math.floor(Math.random() * 16).toString(16); }
		return s.slice(0, 8) + '-' + s.slice(8, 12) + '-' + s.slice(12, 16) + '-' + s.slice(16, 20) + '-' + s.slice(20);
	}
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function ymd(y, m, d) { return y + '-' + pad(m) + '-' + pad(d); }
	function parts(s) { var p = s.split('-'); return { y: +p[0], m: +p[1], d: +p[2] || 1 }; }
	// Dates are calendar dates in Lisbon; format them at UTC noon so no browser time zone can shift the day.
	function asDate(s) { var p = parts(s); return new Date(Date.UTC(p.y, p.m - 1, p.d, 12)); }
	function fmtLong(s) { return new Intl.DateTimeFormat(LOCALE, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' }).format(asDate(s)); }
	function fmtMonth(ym) { var t = new Intl.DateTimeFormat(LOCALE, { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(asDate(ym + '-01')); return t.charAt(0).toUpperCase() + t.slice(1); }
	function addMonths(ym, n) { var p = parts(ym); var d = new Date(Date.UTC(p.y, p.m - 1 + n, 1)); return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1); }
	function addDays(s, n) { var d = asDate(s); d.setUTCDate(d.getUTCDate() + n); return ymd(d.getUTCFullYear(), d.getUTCMonth() + 1, d.getUTCDate()); }

	function previewKey() {
		var m = /[?&]cab_preview=([A-Za-z0-9]+)/.exec(location.search);
		try {
			if (m) { sessionStorage.setItem('cab_preview', m[1]); return m[1]; }
			return sessionStorage.getItem('cab_preview') || '';
		} catch (e) { return m ? m[1] : ''; }
	}
	var PREVIEW = previewKey();

	function api(path, opts) {
		opts = opts || {};
		var headers = { 'Accept': 'application/json' };
		if (BOOT.nonce) { headers['X-WP-Nonce'] = BOOT.nonce; }
		if (PREVIEW) { headers['X-CAB-Preview'] = PREVIEW; }
		if (opts.body) { headers['Content-Type'] = 'application/json'; }
		var ctrl = window.AbortController ? new AbortController() : null;
		var timer = ctrl ? setTimeout(function () { ctrl.abort(); }, 20000) : null;
		return fetch(BOOT.rest + path, {
			method: opts.method || 'GET',
			headers: headers,
			body: opts.body ? JSON.stringify(opts.body) : undefined,
			credentials: 'same-origin',
			signal: ctrl ? ctrl.signal : undefined
		}).then(function (res) {
			if (timer) { clearTimeout(timer); }
			return res.json().catch(function () { return {}; }).then(function (data) {
				return { ok: res.ok, status: res.status, data: data };
			});
		}, function () {
			if (timer) { clearTimeout(timer); }
			return { ok: false, status: 0, data: {} };
		});
	}

	/* ---------- ordering links ---------- */
	function renderOrder(mount, cfg) {
		var links = (cfg.order && cfg.order.links) || {};
		var names = { uber: 'Uber Eats', glovo: 'Glovo', bolt: 'Bolt Food' };
		var list = el('div', { className: 'cab-order-links' });
		Object.keys(names).forEach(function (k) {
			if (links[k]) {
				list.appendChild(el('a', { className: 'cab-btn cab-btn-outline', href: links[k], target: '_blank', rel: 'noopener', text: T.orderOn(names[k]) }));
			}
		});
		if (links.facebook) {
			list.appendChild(el('a', { className: 'cab-btn cab-btn-outline', href: links.facebook, target: '_blank', rel: 'noopener', text: T.orderFb }));
		}
		mount.textContent = '';
		if (list.children.length) { mount.appendChild(list); }
	}

	/* ---------- reservation app ---------- */
	function ReserveApp(mount, cfg) {
		this.mount = mount;
		this.cfg = cfg;
		var start = Math.max(cfg.partyMin || 1, Math.min(2, cfg.partyMax || 2));
		this.s = {
			step: 1,
			party: start,
			month: cfg.today.slice(0, 7),
			days: {},
			monthLoading: false,
			date: null,
			time: null,
			slots: null,
			nearby: [],
			slotsLoading: false,
			details: { name: '', email: '', phone: '', requests: '' },
			errors: {},
			notice: '',
			submitting: false,
			idem: uuid(),
			result: null,
			focusDate: null
		};
		this.monthReq = 0;
		this.dayReq = 0;
	}

	ReserveApp.prototype.start = function () {
		var q = /[?&]cab_ref=(CA-[A-Z0-9]{6})&cab_t=([a-f0-9]{32})/.exec(location.search);
		if (q) {
			// Take the private link out of the address bar (bookmarks, screenshots, shared screens).
			if (history.replaceState) { history.replaceState(null, '', location.pathname + '#reserve'); }
			this.loadManage(q[1], q[2]);
			return;
		}
		this.render();
		this.loadMonth();
	};

	ReserveApp.prototype.announce = function (msg) {
		if (this.live) { this.live.textContent = ''; var live = this.live; setTimeout(function () { live.textContent = msg; }, 40); }
	};

	ReserveApp.prototype.loadMonth = function () {
		var self = this, id = ++this.monthReq, s = this.s;
		s.monthLoading = true;
		this.renderCalendar();
		api('month?month=' + s.month + '&party=' + s.party).then(function (r) {
			if (id !== self.monthReq) { return; }
			s.monthLoading = false;
			if (!r.ok) { s.notice = r.status === 0 ? T.errNetwork : T.errBusy; s.days = {}; self.render(); return; }
			s.days = r.data.days || {};
			self.renderCalendar();
			if (s.date && s.date.slice(0, 7) === s.month) { self.loadDay(); }
		});
	};

	ReserveApp.prototype.loadDay = function () {
		var self = this, id = ++this.dayReq, s = this.s;
		if (!s.date) { return; }
		s.slotsLoading = true;
		this.renderSlots();
		api('day?date=' + s.date + '&party=' + s.party).then(function (r) {
			if (id !== self.dayReq) { return; }
			s.slotsLoading = false;
			if (!r.ok) { s.slots = []; s.nearby = []; s.notice = T.errNetwork; self.renderSlots(); return; }
			s.slots = r.data.slots || [];
			s.nearby = r.data.nearby || [];
			if (s.time && s.slots.indexOf(s.time) === -1) {
				s.time = null;
				self.announce(T.timeCleared);
				s.notice = T.timeCleared;
			}
			self.renderSlots();
			self.announce(s.slots.length ? T.slotsFor(fmtLong(s.date)) + ': ' + s.slots.length : T.none);
		});
	};

	ReserveApp.prototype.setParty = function (n) {
		var s = this.s;
		n = Math.max(this.cfg.partyMin, Math.min(this.cfg.partyMax, n));
		if (n === s.party) { return; }
		s.party = n;
		this.announce(T.people(n));
		this.renderParty();
		this.loadMonth();
	};

	// Days inside the booking window can be chosen even when they have no table, so the guest
	// sees why ("no tables…") and the nearby dates that do. Past days and days outside the window cannot.
	function canPick(st) { return st === 'available' || st === 'full' || st === 'closed' || st === 'party' || st === 'too_soon'; }

	ReserveApp.prototype.pickDate = function (d) {
		var s = this.s;
		if (!canPick(s.days[d])) { return; }
		if (s.days[d] !== 'available') { s.time = null; }
		s.date = d;
		s.focusDate = d;
		s.notice = '';
		this.renderCalendar(true);
		this.loadDay();
	};

	ReserveApp.prototype.render = function () {
		var s = this.s;
		this.mount.textContent = '';
		var root = el('div', { className: 'cab', lang: LANG === 'en' ? 'en-GB' : 'pt-PT' });
		this.live = el('p', { className: 'cab-sr', 'aria-live': 'polite', role: 'status' });
		root.appendChild(this.live);
		if (this.cfg.test) { root.appendChild(el('p', { className: 'cab-test', text: T.test })); }
		if (s.result) { root.appendChild(this.viewResult()); }
		else {
			root.appendChild(this.viewSteps());
			if (s.notice) { root.appendChild(el('p', { className: 'cab-notice', role: 'alert', tabindex: '-1', text: s.notice })); }
			if (s.step === 1) { root.appendChild(this.viewStep1()); }
			if (s.step === 2) { root.appendChild(this.viewStep2()); }
			if (s.step === 3) { root.appendChild(this.viewStep3()); }
		}
		this.mount.appendChild(root);
		this.root = root;
	};

	ReserveApp.prototype.viewSteps = function () {
		var s = this.s;
		var ol = el('ol', { className: 'cab-steps', 'aria-label': T.step + ' ' + s.step + ' ' + T.of + ' 3' });
		T.steps.forEach(function (label, i) {
			ol.appendChild(el('li', { className: 'cab-step' + (i + 1 === s.step ? ' is-current' : '') + (i + 1 < s.step ? ' is-done' : ''), 'aria-current': i + 1 === s.step ? 'step' : null }, [
				el('span', { className: 'cab-step-num', 'aria-hidden': 'true', text: String(i + 1) }),
				el('span', { text: label })
			]));
		});
		return ol;
	};

	/* Step 1: party, calendar, times */
	ReserveApp.prototype.viewStep1 = function () {
		var self = this;
		var wrap = el('div', { className: 'cab-step1' });
		this.partyBox = el('div', { className: 'cab-field' });
		wrap.appendChild(this.partyBox);
		this.calBox = el('div', { className: 'cab-field' });
		wrap.appendChild(this.calBox);
		this.slotBox = el('div', { className: 'cab-field' });
		wrap.appendChild(this.slotBox);
		var err = el('p', { className: 'cab-error', id: 'cab-step1-error' });
		wrap.appendChild(el('div', { className: 'cab-actions' }, [
			err,
			el('button', {
				type: 'button', className: 'cab-btn cab-btn-primary', text: T.cont, 'aria-describedby': 'cab-step1-error',
				onclick: function () {
					if (!self.s.date || !self.s.time) { err.textContent = T.needDateTime; return; }
					self.go(2);
				}
			})
		]));
		this.renderParty();
		this.renderCalendar();
		this.renderSlots();
		return wrap;
	};

	ReserveApp.prototype.renderParty = function () {
		if (!this.partyBox) { return; }
		var self = this, s = this.s, cfg = this.cfg;
		var act = document.activeElement;
		var refocus = act && this.partyBox.contains(act) ? act.getAttribute('aria-label') : null;
		this.partyBox.textContent = '';
		this.partyBox.appendChild(el('p', { className: 'cab-label', id: 'cab-party-label', text: T.party }));
		// aria-disabled (not disabled) at the limits, so a keyboard user's focus never jumps to the other button.
		var fewer = el('button', { type: 'button', className: 'cab-stepper-btn', 'aria-label': T.fewer, 'aria-disabled': s.party <= cfg.partyMin ? 'true' : null, text: '−', onclick: function () { self.setParty(s.party - 1); } });
		var more = el('button', { type: 'button', className: 'cab-stepper-btn', 'aria-label': T.more, 'aria-disabled': s.party >= cfg.partyMax ? 'true' : null, text: '+', onclick: function () { self.setParty(s.party + 1); } });
		this.partyBox.appendChild(el('div', { className: 'cab-stepper', role: 'group', 'aria-labelledby': 'cab-party-label' }, [
			fewer,
			el('output', { className: 'cab-stepper-value', 'aria-live': 'polite', text: T.people(s.party) }),
			more
		]));
		// Keep keyboard focus on the button that was pressed.
		if (refocus) { (refocus === T.fewer ? fewer : more).focus(); }
		this.partyBox.appendChild(el('p', { className: 'cab-hint' }, [
			T.group(cfg.partyMax),
			el('a', { href: 'tel:' + cfg.phoneE164, text: T.groupLink + ' (' + cfg.phone + ')' })
		]));
	};

	ReserveApp.prototype.renderCalendar = function (keepFocus) {
		if (!this.calBox) { return; }
		var self = this, s = this.s, cfg = this.cfg;
		var p = parts(s.month);
		var first = new Date(Date.UTC(p.y, p.m - 1, 1));
		var daysIn = new Date(Date.UTC(p.y, p.m, 0)).getUTCDate();
		var lead = (first.getUTCDay() + 6) % 7; // Monday first
		var minMonth = cfg.today.slice(0, 7), maxMonth = cfg.lastDay.slice(0, 7);
		var focusable = s.focusDate && s.focusDate.slice(0, 7) === s.month ? s.focusDate : null;
		if (!focusable) {
			focusable = s.date && s.date.slice(0, 7) === s.month ? s.date : null;
		}
		if (!focusable) {
			var keys = Object.keys(s.days).filter(function (d) { return s.days[d] === 'available'; });
			focusable = keys.length ? keys[0] : (s.month === minMonth ? cfg.today : s.month + '-01');
		}
		// The calendar is rebuilt when a month loads: keep keyboard focus where it was (a day or a month button).
		var active = document.activeElement, restoreNav = null;
		if (active && this.calBox.contains(active)) {
			if (active.classList.contains('cab-cal-nav')) { restoreNav = active.getAttribute('aria-label'); } else { keepFocus = true; }
		}

		this.calBox.textContent = '';
		this.calBox.appendChild(el('p', { className: 'cab-label', id: 'cab-cal-label', text: T.date }));
		var head = el('div', { className: 'cab-cal-head' }, [
			el('button', { type: 'button', className: 'cab-cal-nav', 'aria-label': T.prevMonth, disabled: s.month <= minMonth, text: '‹', onclick: function () { self.changeMonth(-1); } }),
			el('h4', { className: 'cab-cal-title', id: 'cab-cal-title', 'aria-live': 'polite', text: fmtMonth(s.month) }),
			el('button', { type: 'button', className: 'cab-cal-nav', 'aria-label': T.nextMonth, disabled: s.month >= maxMonth, text: '›', onclick: function () { self.changeMonth(1); } })
		]);
		this.calBox.appendChild(head);

		var grid = el('table', { className: 'cab-cal' + (s.monthLoading ? ' is-loading' : ''), role: 'grid', 'aria-labelledby': 'cab-cal-title', 'aria-busy': s.monthLoading ? 'true' : 'false' });
		var thead = el('thead'), hr = el('tr');
		var wk = new Intl.DateTimeFormat(LOCALE, { weekday: 'short', timeZone: 'UTC' });
		var wkLong = new Intl.DateTimeFormat(LOCALE, { weekday: 'long', timeZone: 'UTC' });
		for (var i = 0; i < 7; i++) {
			var ref = new Date(Date.UTC(2024, 0, 1 + i, 12)); // 1 Jan 2024 was a Monday
			// Three letters (pt-PT "short" is still "segunda"); the full name stays available to screen readers.
			hr.appendChild(el('th', { scope: 'col', abbr: wkLong.format(ref), text: wk.format(ref).replace('.', '').slice(0, 3) }));
		}
		thead.appendChild(hr);
		grid.appendChild(thead);
		var tbody = el('tbody'), row = el('tr');
		for (var b = 0; b < lead; b++) { row.appendChild(el('td', { role: 'gridcell' })); }
		for (var d = 1; d <= daysIn; d++) {
			var date = ymd(p.y, p.m, d);
			var st = s.monthLoading ? 'loading' : (s.days[date] || 'past');
			var isToday = date === cfg.today, isSel = date === s.date;
			var label = fmtLong(date) + (isToday ? ', ' + T.today : '') + (st !== 'loading' ? ', ' + (T.st[st] || st) : '') + (isSel ? ', ' + T.selected : '');
			var btn = el('button', {
				type: 'button',
				className: 'cab-day is-' + st + (isToday ? ' is-today' : '') + (isSel ? ' is-selected' : ''),
				'data-date': date,
				tabindex: date === focusable ? '0' : '-1',
				'aria-label': label,
				'aria-pressed': isSel ? 'true' : 'false',
				'aria-disabled': canPick(st) ? null : 'true'
			}, [el('span', { text: String(d) })]);
			row.appendChild(el('td', { role: 'gridcell' }, [btn]));
			if ((lead + d) % 7 === 0) { tbody.appendChild(row); row = el('tr'); }
		}
		if (row.children.length) {
			while (row.children.length < 7) { row.appendChild(el('td', { role: 'gridcell' })); }
			tbody.appendChild(row);
		}
		grid.appendChild(tbody);
		grid.addEventListener('click', function (e) {
			var t = e.target.closest('.cab-day');
			if (t) { self.pickDate(t.getAttribute('data-date')); }
		});
		grid.addEventListener('keydown', function (e) { self.calKey(e); });
		this.calBox.appendChild(grid);
		if (!reduceMotion) {
			grid.classList.add('is-entering');
			requestAnimationFrame(function () { grid.classList.remove('is-entering'); });
		}
		this.calBox.appendChild(el('div', { className: 'cab-legend', 'aria-hidden': 'true' }, [
			el('span', { className: 'cab-legend-item' }, [el('span', { className: 'cab-legend-swatch is-available' }), T.legendAvail]),
			el('span', { className: 'cab-legend-item' }, [el('span', { className: 'cab-legend-swatch is-none' }), T.legendNone])
		]));
		if (keepFocus) {
			var f = grid.querySelector('[data-date="' + (s.focusDate || s.date) + '"]') || grid.querySelector('.cab-day[tabindex="0"]');
			if (f) { f.focus(); }
		} else if (restoreNav) {
			var nb = head.querySelector('[aria-label="' + restoreNav + '"]');
			if (nb && !nb.disabled) { nb.focus(); } else { var fd = grid.querySelector('.cab-day[tabindex="0"]'); if (fd) { fd.focus(); } }
		}
	};

	ReserveApp.prototype.calKey = function (e) {
		var t = e.target.closest('.cab-day');
		if (!t) { return; }
		var s = this.s, date = t.getAttribute('data-date'), next = null;
		switch (e.key) {
			case 'ArrowLeft': next = addDays(date, -1); break;
			case 'ArrowRight': next = addDays(date, 1); break;
			case 'ArrowUp': next = addDays(date, -7); break;
			case 'ArrowDown': next = addDays(date, 7); break;
			case 'Home': next = addDays(date, -((asDate(date).getUTCDay() + 6) % 7)); break;
			case 'End': next = addDays(date, 6 - ((asDate(date).getUTCDay() + 6) % 7)); break;
			case 'PageUp': this.changeMonth(-1, true); e.preventDefault(); return;
			case 'PageDown': this.changeMonth(1, true); e.preventDefault(); return;
			case 'Enter':
			case ' ':
				e.preventDefault();
				this.pickDate(date);
				return;
			default: return;
		}
		e.preventDefault();
		if (next < this.cfg.today || next > this.cfg.lastDay.slice(0, 7) + '-31') { return; }
		s.focusDate = next;
		if (next.slice(0, 7) !== s.month) {
			s.month = next.slice(0, 7);
			this.loadMonth();
			this.renderCalendar(true);
			return;
		}
		var target = this.calBox.querySelector('[data-date="' + next + '"]');
		if (target) {
			this.calBox.querySelectorAll('.cab-day').forEach(function (b) { b.setAttribute('tabindex', '-1'); });
			target.setAttribute('tabindex', '0');
			target.focus();
		}
	};

	ReserveApp.prototype.changeMonth = function (n, keepFocus) {
		var s = this.s, next = addMonths(s.month, n);
		if (next < this.cfg.today.slice(0, 7) || next > this.cfg.lastDay.slice(0, 7)) { return; }
		s.month = next;
		s.days = {};
		s.focusDate = keepFocus ? (next === this.cfg.today.slice(0, 7) ? this.cfg.today : next + '-01') : null;
		this.loadMonth();
		if (keepFocus) { this.renderCalendar(true); }
	};

	ReserveApp.prototype.renderSlots = function () {
		if (!this.slotBox) { return; }
		var self = this, s = this.s;
		var act = document.activeElement;
		var focusSlot = act && this.slotBox.contains(act) && act.classList.contains('cab-slot') ? act.textContent : null;
		this.slotBox.textContent = '';
		this.slotBox.appendChild(el('p', { className: 'cab-label', id: 'cab-slots-label', text: s.date ? T.slotsFor(fmtLong(s.date)) : T.time }));
		if (!s.date) { this.slotBox.appendChild(el('p', { className: 'cab-hint', text: T.pickDate })); return; }
		if (s.slotsLoading) { this.slotBox.appendChild(el('p', { className: 'cab-loading', text: T.checking })); return; }
		if (!s.slots || !s.slots.length) {
			this.slotBox.appendChild(el('p', { className: 'cab-empty', text: T.none }));
			if (s.nearby && s.nearby.length) {
				var near = el('div', { className: 'cab-nearby' }, [el('p', { className: 'cab-hint', text: T.nearby })]);
				s.nearby.forEach(function (d) {
					near.appendChild(el('button', {
						type: 'button', className: 'cab-chip', text: fmtLong(d),
						onclick: function () { s.month = d.slice(0, 7); s.date = d; s.focusDate = d; s.time = null; self.loadMonth(); self.loadDay(); }
					}));
				});
				this.slotBox.appendChild(near);
			}
			return;
		}
		var group = el('div', { className: 'cab-slots', role: 'group', 'aria-labelledby': 'cab-slots-label' });
		s.slots.forEach(function (t) {
			group.appendChild(el('button', {
				type: 'button', className: 'cab-slot' + (t === s.time ? ' is-selected' : ''), 'aria-pressed': t === s.time ? 'true' : 'false', text: t,
				onclick: function () {
					s.time = t; s.notice = '';
					group.querySelectorAll('.cab-slot').forEach(function (b) { var on = b.textContent === t; b.classList.toggle('is-selected', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
					var err = document.getElementById('cab-step1-error'); if (err) { err.textContent = ''; }
				}
			}));
		});
		this.slotBox.appendChild(group);
		if (focusSlot) {
			var again = [].filter.call(group.querySelectorAll('.cab-slot'), function (b) { return b.textContent === focusSlot; })[0];
			if (again) { again.focus(); }
		}
		this.slotBox.appendChild(el('p', { className: 'cab-hint', text: T.lisbon }));
	};

	/* Step 2: details */
	ReserveApp.prototype.viewStep2 = function () {
		var self = this, s = this.s, cfg = this.cfg;
		var form = el('form', { className: 'cab-form', novalidate: true, onsubmit: function (e) {
			e.preventDefault();
			var hp = form.querySelector('#cab-f-website');
			s.hp = hp ? hp.value : '';
			if (self.validate()) { self.go(3); }
		} });
		function field(name, label, type, attrs, help) {
			var id = 'cab-f-' + name, errId = id + '-error', helpId = help ? id + '-help' : null;
			var input = el(type === 'textarea' ? 'textarea' : 'input', Object.assign({
				id: id, name: name, className: 'cab-input',
				'aria-invalid': s.errors[name] ? 'true' : 'false',
				'aria-describedby': [helpId, errId].filter(Boolean).join(' '),
				oninput: function (e) { s.details[name] = e.target.value; if (s.errors[name]) { delete s.errors[name]; e.target.setAttribute('aria-invalid', 'false'); document.getElementById(errId).textContent = ''; } },
				onblur: function () { self.validate(name); }
			}, type === 'textarea' ? {} : { type: type }, attrs));
			input.value = s.details[name] || '';
			return el('div', { className: 'cab-field' }, [
				el('label', { className: 'cab-label', for: id }, [label]),
				input,
				help ? el('p', { className: 'cab-hint', id: helpId, text: help }) : null,
				el('p', { className: 'cab-error', id: errId, text: s.errors[name] || '' })
			]);
		}
		form.appendChild(field('name', T.name, 'text', { autocomplete: 'name', required: true, maxlength: '120' }));
		form.appendChild(field('email', T.email, 'email', { autocomplete: 'email', inputmode: 'email', required: true, maxlength: '190' }));
		form.appendChild(field('phone', cfg.phoneRequired ? T.phone : T.phone + ' ' + T.optional, 'tel', { autocomplete: 'tel', inputmode: 'tel', required: cfg.phoneRequired, maxlength: '30' }));
		form.appendChild(field('requests', T.requests + ' ' + T.optional, 'textarea', { rows: '3', maxlength: '500', placeholder: T.requestsPh }, T.requestsNote));
		// Hidden from people, tempting for bots.
		form.appendChild(el('div', { className: 'cab-hp', 'aria-hidden': 'true' }, [el('label', { for: 'cab-f-website', text: 'Website' }), el('input', { id: 'cab-f-website', name: 'website', type: 'text', tabindex: '-1', autocomplete: 'off' })]));
		form.appendChild(el('div', { className: 'cab-actions' }, [
			el('button', { type: 'button', className: 'cab-btn cab-btn-ghost', text: T.back, onclick: function () { self.go(1); } }),
			el('button', { type: 'submit', className: 'cab-btn cab-btn-primary', text: T.cont })
		]));
		return form;
	};

	ReserveApp.prototype.validate = function (only) {
		var s = this.s, d = s.details, cfg = this.cfg, e = {};
		var name = (d.name || '').trim(), email = (d.email || '').trim(), phone = (d.phone || '').trim();
		if (name.length < 2) { e.name = T.errName; }
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) { e.email = T.errEmail; }
		if (phone && (!/^[0-9 +().-]{6,30}$/.test(phone) || phone.replace(/\D/g, '').length < 6)) { e.phone = T.errPhone; }
		else if (!phone && cfg.phoneRequired) { e.phone = T.errPhoneReq; }
		if ((d.requests || '').length > 500) { e.requests = T.errLong; }
		if (only) {
			if (e[only]) { s.errors[only] = e[only]; } else { delete s.errors[only]; }
			var input = document.getElementById('cab-f-' + only), err = document.getElementById('cab-f-' + only + '-error');
			if (input && err && (only !== 'name' || name) && (only !== 'email' || email)) {
				err.textContent = s.errors[only] || '';
				input.setAttribute('aria-invalid', s.errors[only] ? 'true' : 'false');
			}
			return !e[only];
		}
		s.errors = e;
		if (Object.keys(e).length) {
			this.render();
			var firstBad = this.mount.querySelector('[aria-invalid="true"]');
			if (firstBad) { firstBad.focus(); }
			this.announce(T.errFields);
			return false;
		}
		return true;
	};

	/* Step 3: review and submit */
	ReserveApp.prototype.viewStep3 = function () {
		var self = this, s = this.s, cfg = this.cfg;
		var instant = cfg.mode === 'instant';
		// Each "Edit" opens its step with focus on the matching control.
		function row(label, value, step, focusSel) {
			return el('div', { className: 'cab-sum-row' }, [
				el('dt', { text: label }),
				el('dd', {}, [el('span', { text: value }), el('button', { type: 'button', className: 'cab-link', text: T.edit, 'aria-label': T.edit + ': ' + label, onclick: function () { self.go(step, focusSel); } })])
			]);
		}
		var contact = s.details.email + (s.details.phone ? ', ' + s.details.phone : '');
		var dl = el('dl', { className: 'cab-summary' }, [
			row(T.guests, T.people(s.party), 1, '.cab-stepper-btn:not([aria-disabled="true"])'),
			row(T.when, fmtLong(s.date) + ', ' + s.time + ' (' + T.lisbon + ')', 1, '.cab-day[tabindex="0"]'),
			row(T.name, s.details.name.trim(), 2, '#cab-f-name'),
			row(T.contact, contact, 2, '#cab-f-email'),
			s.details.requests.trim() ? row(T.requests, s.details.requests.trim(), 2, '#cab-f-requests') : null
		]);
		var btn = el('button', { type: 'button', className: 'cab-btn cab-btn-primary cab-submit', text: s.submitting ? T.sending : (instant ? T.submitConfirm : T.submitRequest), disabled: s.submitting, 'aria-busy': s.submitting ? 'true' : 'false', onclick: function () { self.submit(); } });
		var privacy = el('p', { className: 'cab-hint' }, [T.privacy + ' ', BOOT.privacyUrl ? el('a', { href: BOOT.privacyUrl, text: T.privacyLink }) : null]);
		return el('div', { className: 'cab-step3' }, [
			el('h4', { className: 'cab-h', tabindex: '-1', text: T.review }),
			dl,
			instant ? null : el('p', { className: 'cab-hint', text: T.requestNote }),
			cfg.cancelPolicy ? el('p', { className: 'cab-hint', text: cfg.cancelPolicy }) : null,
			privacy,
			el('div', { className: 'cab-actions' }, [
				el('button', { type: 'button', className: 'cab-btn cab-btn-ghost', text: T.back, disabled: s.submitting, onclick: function () { self.go(2); } }),
				btn
			])
		]);
	};

	ReserveApp.prototype.go = function (step, focusSel) {
		this.s.step = step;
		this.s.notice = '';
		this.render();
		if (!calm() && this.root) {
			var root = this.root;
			root.classList.add('cab-entering');
			requestAnimationFrame(function () { requestAnimationFrame(function () { root.classList.remove('cab-entering'); }); });
		}
		var h = this.mount.querySelector(focusSel || (step === 3 ? '.cab-h' : (step === 2 ? '#cab-f-name' : '.cab-day[tabindex="0"]')));
		if (h) { h.focus({ preventScroll: true }); }
		this.mount.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' });
		if (step === 1) { this.loadMonth(); }
	};

	ReserveApp.prototype.submit = function () {
		var self = this, s = this.s;
		if (s.submitting) { return; }
		s.submitting = true;
		this.render();
		this.announce(T.sending);
		var hp = s.hp || '';
		api('reservations', {
			method: 'POST',
			body: {
				party: s.party, date: s.date, time: s.time,
				name: s.details.name.trim(), email: s.details.email.trim(), phone: s.details.phone.trim(), requests: s.details.requests.trim(),
				lang: LANG, idem: s.idem, ft: this.cfg.ft, website: hp
			}
		}).then(function (r) {
			s.submitting = false;
			var code = r.data && r.data.code;
			if (r.ok) {
				s.result = r.data;
				self.render();
				var h = self.mount.querySelector('.cab-result-title');
				if (h) { h.focus(); }
				self.announce(h ? h.textContent : '');
				return;
			}
			if (r.status === 422 && r.data.data && r.data.data.fields) {
				var map = { name: T.errName, email: T.errEmail, phone: T.errPhone, requests: T.errLong };
				s.errors = {};
				Object.keys(r.data.data.fields).forEach(function (f) { if (map[f]) { s.errors[f] = r.data.data.fields[f] === 'required' && f === 'phone' ? T.errPhoneReq : map[f]; } });
				s.step = Object.keys(s.errors).length ? 2 : 1;
				s.notice = T.errFields;
			} else if (code === 'cab_unavailable') {
				s.step = 1; s.time = null; s.idem = uuid(); s.notice = T.errTaken;
			} else if (code === 'cab_duplicate') {
				s.notice = T.errDuplicate;
			} else if (code === 'cab_rate') {
				s.notice = T.errRate;
			} else if (code === 'cab_busy') {
				s.notice = T.errBusy;
			} else if (code === 'cab_rejected') {
				s.notice = T.errVerify;
			} else {
				s.notice = T.errNetwork; // keep the same idempotency key: retrying cannot create a second booking.
			}
			self.render();
			if (s.step === 1) { self.loadMonth(); }
			// The message is an alert; moving focus to it also gives keyboard users a starting point again.
			var note = self.mount.querySelector('.cab-notice');
			if (note) { note.focus({ preventScroll: true }); self.mount.scrollIntoView({ block: 'nearest', behavior: reduceMotion ? 'auto' : 'smooth' }); } else { self.announce(s.notice); }
		});
	};

	ReserveApp.prototype.statusLabel = function (st) {
		return { pending: T.stPending, confirmed: T.stConfirmed, cancelled: T.stCancelled, completed: T.stCompleted }[st] || st;
	};

	ReserveApp.prototype.viewResult = function () {
		var self = this, r = this.s.result, cfg = this.cfg;
		var title, text;
		if (r.status === 'cancelled') { title = T.stCancelled; text = T.cancelled; }
		else if (r.status === 'confirmed') { title = this.s.managing ? T.manageTitle : T.okConfirmedTitle; text = this.s.managing ? '' : T.okConfirmedText; }
		else if (r.status === 'pending') { title = this.s.managing ? T.manageTitle : T.okPendingTitle; text = this.s.managing ? '' : T.okPendingText; }
		else { title = T.manageTitle; text = ''; }
		var box = el('div', { className: 'cab-result' + (reduceMotion ? '' : ' is-entering') + ' is-' + r.status }, [
			r.test ? el('p', { className: 'cab-test', text: T.testDone }) : null,
			el('h4', { className: 'cab-result-title', tabindex: '-1', text: title }),
			text ? el('p', { className: 'cab-result-text', text: text }) : null,
			el('dl', { className: 'cab-summary' }, [
				el('div', { className: 'cab-sum-row' }, [el('dt', { text: T.reference }), el('dd', {}, [el('strong', { className: 'cab-ref', text: r.reference })])]),
				el('div', { className: 'cab-sum-row' }, [el('dt', { text: T.status }), el('dd', { text: this.statusLabel(r.status) })]),
				el('div', { className: 'cab-sum-row' }, [el('dt', { text: T.when }), el('dd', { text: fmtLong(r.date) + ', ' + r.time + ' (' + T.lisbon + ')' })]),
				el('div', { className: 'cab-sum-row' }, [el('dt', { text: T.guests }), el('dd', { text: T.people(r.party) })]),
				el('div', { className: 'cab-sum-row' }, [el('dt', { text: r.restaurant }), el('dd', { text: r.address })])
			])
		]);
		if (r.emailSent === true) { box.appendChild(el('p', { className: 'cab-hint', text: T.emailSent(r.email) })); }
		else if (r.emailSent === false) { box.appendChild(el('p', { className: 'cab-notice', text: T.emailNotSent })); }
		if (r.status !== 'cancelled' && !this.s.managing) { box.appendChild(el('p', { className: 'cab-hint', text: T.manage })); }
		var actions = el('div', { className: 'cab-actions' });
		if (r.icsUrl) { actions.appendChild(el('a', { className: 'cab-btn cab-btn-outline', href: r.icsUrl, text: T.addCal })); }
		if (r.canCancel && this.s.managing) {
			var confirmBox = el('div', { className: 'cab-confirm', hidden: true }, [
				el('p', { text: T.cancelAsk }),
				el('div', { className: 'cab-actions' }, [
					el('button', { type: 'button', className: 'cab-btn cab-btn-primary', text: T.cancelYes, onclick: function (e) { e.target.disabled = true; self.cancelBooking(); } }),
					el('button', { type: 'button', className: 'cab-btn cab-btn-ghost', text: T.cancelNo, onclick: function () { confirmBox.hidden = true; } })
				])
			]);
			actions.appendChild(el('button', { type: 'button', className: 'cab-btn cab-btn-ghost', text: T.cancel, onclick: function () { confirmBox.hidden = false; confirmBox.querySelector('button').focus(); } }));
			box.appendChild(actions);
			box.appendChild(confirmBox);
		} else {
			box.appendChild(actions);
		}
		if (cfg.open) {
			box.appendChild(el('button', { type: 'button', className: 'cab-link', text: T.newBooking, onclick: function () { self.reset(); } }));
		}
		if (!reduceMotion) { requestAnimationFrame(function () { box.classList.remove('is-entering'); }); }
		return box;
	};

	ReserveApp.prototype.reset = function () {
		var s = this.s;
		s.result = null; s.managing = null; s.step = 1; s.time = null; s.date = null; s.slots = null; s.idem = uuid(); s.notice = '';
		if (/[?&]cab_ref=/.test(location.search) && history.replaceState) { history.replaceState(null, '', location.pathname + '#reserve'); }
		if (!this.cfg.open) { renderClosed(this.mount, this.cfg); return; }
		this.render();
		this.loadMonth();
	};

	ReserveApp.prototype.loadManage = function (ref, token) {
		var self = this;
		this.s.managing = { ref: ref, token: token };
		this.mount.textContent = '';
		this.mount.appendChild(el('p', { className: 'cab-loading', text: T.loading }));
		api('manage?ref=' + encodeURIComponent(ref) + '&token=' + encodeURIComponent(token)).then(function (r) {
			if (!r.ok) {
				self.mount.textContent = '';
				self.mount.appendChild(el('div', { className: 'cab' }, [el('p', { className: 'cab-notice', role: 'alert', text: r.status === 0 ? T.errNetwork : T.notFound })]));
				return;
			}
			self.s.result = r.data;
			self.render();
		});
	};

	ReserveApp.prototype.cancelBooking = function () {
		var self = this, m = this.s.managing;
		api('cancel', { method: 'POST', body: { ref: m.ref, token: m.token } }).then(function (r) {
			if (r.ok) { self.s.result = r.data; }
			else { self.s.result = Object.assign({}, self.s.result, { canCancel: false }); }
			self.render();
			var h = self.mount.querySelector('.cab-result-title');
			if (h) { h.focus(); }
			self.announce(r.ok ? T.cancelled : T.errNetwork);
		});
	};

	function renderClosed(mount, cfg) {
		mount.textContent = '';
		mount.appendChild(el('div', { className: 'cab cab-closed' }, [
			el('p', { className: 'cab-closed-title', text: T.closedTitle }),
			el('p', { className: 'cab-hint', text: T.closedText }),
			el('a', { className: 'cab-btn cab-btn-primary', href: 'tel:' + cfg.phoneE164, text: T.call + ' ' + cfg.phone })
		]));
	}

	/* ---------- Order online | Reserve a Table switch ----------
	   Turns the two Elementor panels (#order, #reserve inside .booking-panels) into one switchable area.
	   Without this script both panels show side by side / stacked, as built in Elementor. */
	function calm() {
		return reduceMotion && !document.documentElement.classList.contains('ca-motion');
	}

	function initSwitch() {
		var orderPanel = document.getElementById('order');
		var reservePanel = document.getElementById('reserve');
		var grid = orderPanel && orderPanel.parentElement;
		if (!orderPanel || !reservePanel || !grid || reservePanel.parentElement !== grid) { return; }
		var panels = { order: orderPanel, reserve: reservePanel };
		var keys = ['order', 'reserve'];
		var tabs = {};
		var list = el('div', { className: 'cab-switch', role: 'tablist', 'aria-label': T.switchLabel });
		keys.forEach(function (k) {
			var b = el('button', { type: 'button', className: 'cab-switch-tab', role: 'tab', id: 'cab-tab-' + k, 'aria-controls': k, text: k === 'order' ? T.tabOrder : T.tabReserve });
			b.addEventListener('click', function () { select(k, false, true); });
			tabs[k] = b;
			list.appendChild(b);
			panels[k].setAttribute('role', 'tabpanel');
			panels[k].setAttribute('aria-labelledby', b.id);
		});
		grid.parentElement.insertBefore(list, grid);
		grid.classList.add('is-tabbed');

		var current = null;
		function select(k, focus, fromClick) {
			if (!panels[k]) { return; }
			var changed = k !== current;
			current = k;
			keys.forEach(function (key) {
				var on = key === k;
				tabs[key].setAttribute('aria-selected', on ? 'true' : 'false');
				tabs[key].tabIndex = on ? 0 : -1;
				panels[key].hidden = !on;
			});
			if (changed && current && !calm()) {
				var p = panels[k];
				p.classList.add('cab-entering');
				requestAnimationFrame(function () { requestAnimationFrame(function () { p.classList.remove('cab-entering'); }); });
			}
			if (focus) { tabs[k].focus(); }
			if (fromClick && history.replaceState) { history.replaceState(null, '', location.pathname + location.search + '#' + k); }
		}
		list.addEventListener('keydown', function (e) {
			var i = keys.indexOf(current);
			var next = null;
			if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { next = keys[(i + 1) % 2]; }
			else if (e.key === 'Home') { next = keys[0]; }
			else if (e.key === 'End') { next = keys[1]; }
			if (next === null) { return; }
			e.preventDefault();
			select(next, true, true);
		});

		// #order / #reserve links (header button, contact, emails) open the matching option and show it.
		function fromHash(initial) {
			var h = location.hash.slice(1);
			var k = h === 'reserve' || h === 'ca-reserve-app' ? 'reserve' : (h === 'order' || h === 'ca-order-links' ? 'order' : null);
			if (!k) { return false; }
			select(k, false, false);
			var show = function () { list.scrollIntoView({ block: 'start', behavior: initial || calm() ? 'auto' : 'smooth' }); };
			if (initial) {
				// On a fresh page load the browser keeps jumping to the #fragment until the page has loaded:
				// show the switch (and the chosen option under it) after that.
				if (document.readyState === 'complete') { setTimeout(show, 50); } else { window.addEventListener('load', function () { setTimeout(show, 50); }, { once: true }); }
			} else {
				requestAnimationFrame(show);
			}
			return true;
		}
		if (/[?&]cab_ref=/.test(location.search)) { select('reserve', false, false); }
		else if (!fromHash(true)) { select('order', false, false); }
		window.addEventListener('hashchange', function () { fromHash(false); });
		window.CABTabs = { select: select };
	}

	/* ---------- boot ---------- */
	function boot() {
		initSwitch();
		var reserve = document.getElementById('ca-reserve-app');
		var order = document.getElementById('ca-order-links');
		if (!reserve && !order) { return; }
		if (reserve) { reserve.appendChild(el('p', { className: 'cab-loading', text: T.loading })); }
		api('config?lang=' + LANG).then(function (r) {
			if (!r.ok) {
				if (reserve) { reserve.textContent = ''; reserve.appendChild(el('p', { className: 'cab-notice', text: T.errNetwork })); }
				return;
			}
			var cfg = r.data;
			if (order) { renderOrder(order, cfg); }
			if (!reserve) { return; }
			var managing = /[?&]cab_ref=/.test(location.search);
			if (!cfg.open && !managing) { renderClosed(reserve, cfg); return; }
			new ReserveApp(reserve, cfg).start();
		});
	}

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
