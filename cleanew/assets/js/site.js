/* cleanew site script: no jQuery, no plugins. Each part runs only if its markup is on the page. */
(function () {
	'use strict';
	var d = document, w = window;
	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function on(el, ev, fn, o) { if (el) { el.addEventListener(ev, fn, o || false); } }
	function cookie(name, val, days) {
		if (val === undefined) {
			var m = d.cookie.match(new RegExp('(?:^|; )' + encodeURIComponent(name) + '=([^;]*)'));
			return m ? decodeURIComponent(m[1]) : null;
		}
		var e = '';
		if (days) { var t = new Date(); t.setTime(t.getTime() + days * 864e5); e = '; expires=' + t.toUTCString(); }
		d.cookie = encodeURIComponent(name) + '=' + encodeURIComponent(val) + e + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
	}
	/* slide helpers (jQuery slideUp/slideDown look-alikes) */
	function slide(el, open, ms, done) {
		ms = ms || 250;
		el.style.overflow = 'hidden';
		var start = open ? 0 : el.scrollHeight;
		if (open) { el.style.display = 'block'; }
		var end = open ? el.scrollHeight : 0;
		el.style.height = start + 'px';
		el.style.transition = 'height ' + ms + 'ms ease';
		requestAnimationFrame(function () {
			requestAnimationFrame(function () { el.style.height = end + 'px'; });
		});
		setTimeout(function () {
			el.style.transition = ''; el.style.height = ''; el.style.overflow = '';
			if (!open) { el.style.display = 'none'; }
			if (done) { done(); }
		}, ms + 20);
	}

	/* 1. Mobile side menu */
	var nav = $('.floatingnav');
	if (nav) {
		nav.style.transition = 'right 900ms ease';
		on($('.menuicon'), 'click', function (e) { e.preventDefault(); nav.style.right = '0px'; this.classList.add('opened'); });
		on($('.closemenu'), 'click', function (e) { e.preventDefault(); nav.style.right = '-370px'; this.classList.remove('opened'); });
	}

	/* 2. Collapsible sub-menus in the side menu (SmartMenus behaviour) */
	var menu = $('#main-menu');
	if (menu) {
		menu.setAttribute('data-smartmenus-id', '1');
		$$('li', menu).forEach(function (li, i) {
			var a = li.querySelector(':scope > a'), sub = li.querySelector(':scope > ul');
			if (!a || !sub) { return; }
			a.classList.add('has-submenu');
			a.id = a.id || 'sm-1-' + i;
			a.setAttribute('aria-haspopup', 'true');
			a.setAttribute('aria-expanded', 'false');
			sub.setAttribute('role', 'group');
			sub.setAttribute('aria-labelledby', a.id);
			sub.setAttribute('aria-hidden', 'true');
			var arrow = d.createElement('span');
			arrow.className = 'sub-arrow';
			a.appendChild(arrow);
			function toggle(open) {
				if (open) {
					$$(':scope > li > ul', li.parentNode).forEach(function (u) {
						if (u !== sub && u.style.display === 'block') {
							slide(u, false); u.setAttribute('aria-hidden', 'true');
							var pa = u.parentNode.querySelector(':scope > a');
							if (pa) { pa.classList.remove('highlighted'); pa.setAttribute('aria-expanded', 'false'); }
						}
					});
				}
				a.classList.toggle('highlighted', open);
				a.setAttribute('aria-expanded', open ? 'true' : 'false');
				sub.setAttribute('aria-hidden', open ? 'false' : 'true');
				slide(sub, open);
			}
			on(a, 'click', function (e) {
				var isOpen = sub.style.display === 'block';
				if (e.target === arrow) { e.preventDefault(); toggle(!isOpen); return; }
				if (!isOpen) { e.preventDefault(); toggle(true); }
			});
		});
	}

	/* 3. Testimonial carousel (OWL Carousel v1 markup: 1 item, dots, autoplay 5s) */
	$$('#sidebar-owl-demo, #owl-demo').forEach(function (el) {
		var single = el.id === 'sidebar-owl-demo';
		var items = $$(':scope > *', el);
		if (!items.length) { return; }
		el.classList.add('owl-theme');
		var outer = d.createElement('div'), wrap = d.createElement('div');
		outer.className = 'owl-wrapper-outer'; wrap.className = 'owl-wrapper';
		items.forEach(function (it) { var o = d.createElement('div'); o.className = 'owl-item'; o.appendChild(it); wrap.appendChild(o); });
		outer.appendChild(wrap); el.appendChild(outer);
		var ctrl = d.createElement('div'); ctrl.className = 'owl-controls clickable';
		var pag = d.createElement('div'); pag.className = 'owl-pagination';
		el.appendChild(ctrl);
		var pos = 0, perView = 1, pages = 1, timer;
		function per() {
			if (single) { return 1; }
			var ww = w.innerWidth;
			return ww <= 479 ? 1 : ww <= 979 ? 2 : 3;
		}
		function layout() {
			perView = per();
			var width = outer.offsetWidth, iw = Math.round(width / perView);
			$$('.owl-item', wrap).forEach(function (o) { o.style.width = iw + 'px'; });
			wrap.style.width = (iw * items.length * 2) + 'px';
			wrap.style.display = 'block';
			wrap.style.left = '0px';
			pages = Math.max(1, Math.ceil(items.length / perView));
			if (single) {
				pag.innerHTML = '';
				for (var i = 0; i < items.length; i++) {
					var p = d.createElement('div'); p.className = 'owl-page'; p.innerHTML = '<span class=""></span>';
					(function (n) { on(p, 'click', function () { go(n, 400); restart(); }); })(i);
					pag.appendChild(p);
				}
				if (!pag.parentNode) { ctrl.appendChild(pag); }
			}
			go(Math.min(pos, items.length - perView), 0);
		}
		function go(n, ms) {
			var max = Math.max(0, items.length - perView);
			if (n > max) { n = 0; ms = 1000; }
			if (n < 0) { n = max; }
			pos = n;
			var iw = outer.offsetWidth / perView;
			wrap.style.transition = ms ? 'transform ' + ms + 'ms ease' : 'none';
			wrap.style.transform = 'translate3d(' + (-Math.round(iw) * n) + 'px,0,0)';
			$$('.owl-page', pag).forEach(function (p, i) { p.classList.toggle('active', i === n); });
			$$('.owl-item', wrap).forEach(function (o, i) { o.classList.toggle('active', i >= n && i < n + perView); });
		}
		function restart() { clearInterval(timer); timer = setInterval(function () { go(pos + 1, single ? 800 : 200); }, 5000); }
		if (!single) {
			var btns = d.createElement('div'); btns.className = 'owl-buttons';
			btns.innerHTML = '<div class="owl-prev">prev</div><div class="owl-next">next</div>';
			ctrl.appendChild(btns);
			on(btns.firstChild, 'click', function () { go(pos - 1, 200); restart(); });
			on(btns.lastChild, 'click', function () { go(pos + 1, 200); restart(); });
		}
		/* swipe */
		var sx = null;
		on(outer, 'touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
		on(outer, 'touchend', function (e) {
			if (sx === null) { return; }
			var dx = e.changedTouches[0].clientX - sx; sx = null;
			if (Math.abs(dx) > 40) { go(pos + (dx < 0 ? 1 : -1), 400); restart(); }
		}, { passive: true });
		on(el, 'mouseenter', function () { clearInterval(timer); });
		on(el, 'mouseleave', restart);
		el.style.opacity = '1'; el.style.display = 'block';
		el.classList.add('owl-loaded');
		layout(); restart();
		var rt; on(w, 'resize', function () { clearTimeout(rt); rt = setTimeout(layout, 200); });
	});

	/* 4. FAQ accordion */
	$$('#faqs .faq-title').forEach(function (t) {
		var ans = t.nextElementSibling, state = false;
		if (!ans) { return; }
		ans.style.display = 'none';
		t.setAttribute('role', 'button'); t.setAttribute('tabindex', '0'); t.setAttribute('aria-expanded', 'false');
		function flip() { state = !state; t.classList.toggle('active', state); t.setAttribute('aria-expanded', state ? 'true' : 'false'); slide(ans, state, 400); }
		on(t, 'click', flip);
		on(t, 'keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); flip(); } });
	});

	/* 5. Sticky phone */
	var phone = d.getElementById('myPhone');
	if (phone) {
		var top = phone.offsetTop, ticking = false;
		on(w, 'scroll', function () {
			if (ticking) { return; }
			ticking = true;
			requestAnimationFrame(function () { phone.classList.toggle('stickyPhone', w.pageYOffset > top); ticking = false; });
		}, { passive: true });
	}

	/* 6. Table of contents: open/close and smooth scroll */
	$$('.lwptoc').forEach(function (toc) {
		var lbl = $('.lwptoc_toggle_label', toc), items = $('.lwptoc_items', toc);
		on(lbl, 'click', function (e) {
			e.preventDefault();
			var open = items.style.display === 'none';
			items.style.display = open ? 'block' : 'none';
			var other = lbl.getAttribute('data-label'); lbl.setAttribute('data-label', lbl.textContent); lbl.textContent = other;
		});
		var off = parseInt(toc.getAttribute('data-smooth-scroll-offset') || '0', 10);
		$$('.lwptoc_items a', toc).forEach(function (a) {
			on(a, 'click', function (e) {
				var t = d.getElementById(decodeURIComponent(a.hash.slice(1)));
				if (!t) { return; }
				e.preventDefault();
				w.scrollTo({ top: t.getBoundingClientRect().top + w.pageYOffset - off, behavior: 'smooth' });
				history.replaceState(null, '', a.hash);
			});
		});
	});

	/* 7. Google reviews slider (Slick look: 1 slide, arrows, autoplay 3s) */
	$$('.mainslider').forEach(function (ul) {
		var slides = $$(':scope > li', ul);
		if (slides.length < 2) { return; }
		var cur = 0, timer;
		ul.classList.add('slick-initialized', 'slick-slider'); ul.setAttribute('role', 'region'); ul.setAttribute('aria-label', 'המלצות');
		var list = d.createElement('div'); list.className = 'slick-list draggable';
		var track = d.createElement('div'); track.className = 'slick-track'; track.setAttribute('role', 'list');
		slides.forEach(function (s, i) { s.classList.add('slick-slide'); s.setAttribute('data-slick-index', i); track.appendChild(s); });
		list.appendChild(track);
		var prev = d.createElement('button'), next = d.createElement('button');
		prev.className = 'slick-prev slick-arrow'; prev.type = 'button'; prev.setAttribute('aria-label', 'הקודם'); prev.textContent = 'Previous';
		next.className = 'slick-next slick-arrow'; next.type = 'button'; next.setAttribute('aria-label', 'הבא'); next.textContent = 'Next';
		ul.appendChild(prev); ul.appendChild(list); ul.appendChild(next);
		var sw = 0;
		function size() {
			sw = list.clientWidth;
			slides.forEach(function (s) { s.style.width = sw + 'px'; });
			track.style.width = (sw * slides.length) + 'px';
			show(cur, true);
		}
		function show(n, instant) {
			cur = (n + slides.length) % slides.length;
			track.style.transition = instant ? 'none' : 'transform 500ms ease';
			track.style.transform = 'translate3d(' + (-sw * cur) + 'px,0,0)';
			slides.forEach(function (s, i) { var a = i === cur; s.classList.toggle('slick-current', a); s.classList.toggle('slick-active', a); s.setAttribute('aria-hidden', a ? 'false' : 'true'); });
		}
		var rs; on(w, 'resize', function () { clearTimeout(rs); rs = setTimeout(size, 150); });
		function restart() { clearInterval(timer); timer = setInterval(function () { show(cur + 1); }, 3000); }
		on(prev, 'click', function () { show(cur - 1); restart(); });
		on(next, 'click', function () { show(cur + 1); restart(); });
		on(ul, 'mouseenter', function () { clearInterval(timer); });
		on(ul, 'mouseleave', restart);
		var sx = null;
		on(list, 'touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
		on(list, 'touchend', function (e) { if (sx === null) { return; } var dx = e.changedTouches[0].clientX - sx; sx = null; if (Math.abs(dx) > 40) { show(cur + (dx < 0 ? 1 : -1)); restart(); } }, { passive: true });
		size(); restart();
	});

	/* 8. Lead forms (Contact Form 7 look and messages) */
	$$('.wpcf7').forEach(function (box) {
		box.classList.remove('no-js'); box.classList.add('js');
		var form = $('form', box);
		if (!form) { return; }
		var t = form.querySelector('input[name="cn_t"]');
		if (t) { t.value = String(Date.now()); }
		var out = $('.wpcf7-response-output', form), terms = $('.cf7tc-checkbox', form), termsErr = $('.cf7tc-error', form);
		var btn = $('.wpcf7-submit', form);
		if (btn && !$('.wpcf7-spinner', form)) { var sp = d.createElement('span'); sp.className = 'wpcf7-spinner'; btn.parentNode.insertBefore(sp, btn.nextSibling); }
		on(terms, 'change', function () { if (terms.checked) { termsErr.style.display = 'none'; terms.classList.remove('cf7tc-error-state'); } });
		function status(s) {
			form.setAttribute('data-status', s);
			['init', 'submitting', 'invalid', 'sent', 'failed', 'spam'].forEach(function (c) { form.classList.toggle(c, c === s); });
		}
		function clear() {
			$$('.wpcf7-not-valid-tip', form).forEach(function (tip) { if (!tip.classList.contains('cf7tc-error')) { tip.parentNode.removeChild(tip); } });
			$$('.wpcf7-not-valid', form).forEach(function (f) { f.classList.remove('wpcf7-not-valid'); f.setAttribute('aria-invalid', 'false'); });
			out.textContent = ''; out.setAttribute('aria-hidden', 'true');
		}
		function invalid(name, msg) {
			if (name === 'cf7tc_terms_accepted') {
				termsErr.style.display = 'block'; terms.classList.add('cf7tc-error-state'); return;
			}
			var wrap = form.querySelector('.wpcf7-form-control-wrap[data-name="' + name + '"]');
			if (!wrap) { return; }
			var f = wrap.querySelector('input,textarea,select');
			if (f) { f.classList.add('wpcf7-not-valid'); f.setAttribute('aria-invalid', 'true'); }
			var tip = d.createElement('span'); tip.className = 'wpcf7-not-valid-tip'; tip.setAttribute('aria-hidden', 'true'); tip.textContent = msg;
			wrap.appendChild(tip);
		}
		on(form, 'submit', function (e) {
			e.preventDefault();
			if (form.getAttribute('data-status') === 'submitting') { return; }
			clear();
			var bad = false;
			$$('.wpcf7-validates-as-required', form).forEach(function (f) {
				if (f === terms) { if (!f.checked) { invalid('cf7tc_terms_accepted'); bad = true; } return; }
				if (!f.value.trim()) { invalid(f.name, 'שדה זה הינו חובה'); bad = true; }
			});
			if (bad) {
				status('invalid');
				out.textContent = 'בשדה אחד או יותר יש שגיאה. אנא בדוק ונסה שוב.'; out.setAttribute('aria-hidden', 'false');
				if (terms && !terms.checked && !$('.wpcf7-not-valid', form)) { terms.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
				return;
			}
			status('submitting');
			var fd = new FormData(form); fd.append('action', 'cn_form');
			fetch(w.cnSite.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res.status === 'mail_sent') {
						status('sent'); form.reset();
						out.textContent = res.message; out.setAttribute('aria-hidden', 'false');
						box.dispatchEvent(new CustomEvent('wpcf7mailsent', { bubbles: true, detail: { contactFormId: box.getAttribute('data-wpcf7-id') } }));
						if (w.dataLayer) { w.dataLayer.push({ event: 'lead_form_sent', form_id: box.getAttribute('data-wpcf7-id') }); }
						location = res.redirect || w.cnSite.ty;
						return;
					}
					if (res.invalid_fields) { Object.keys(res.invalid_fields).forEach(function (k) { invalid(k, res.invalid_fields[k]); }); }
					status(res.status === 'validation_failed' ? 'invalid' : res.status === 'spam' ? 'spam' : 'failed');
					out.textContent = res.message || ''; out.setAttribute('aria-hidden', 'false');
				})
				.catch(function () { status('failed'); out.textContent = 'אחד מהשדות אינו תקין'; out.setAttribute('aria-hidden', 'false'); });
		});
	});

	/* 9. Accessibility toolbar (AccessibleWP behaviour) */
	var tb = d.getElementById('acwp-toolbar'), tbBtnWrap = d.getElementById('acwp-toolbar-btn-wrap');
	if (tb && tbBtnWrap) {
		setTimeout(function () { tbBtnWrap.classList.add('show'); }, 250);
		var body = d.body, tags = 'p,h1,h2,h3,h4,h5,h6,label';
		function fontScale(factor, on1) {
			$$(tags).forEach(function (el) {
				if (!el.hasAttribute('data-acwp-fontsize')) {
					var cs = getComputedStyle(el);
					el.setAttribute('data-acwp-fontsize', parseFloat(cs.fontSize));
					el.setAttribute('data-acwp-lineheight', cs.lineHeight);
				}
				if (on1) { el.style.fontSize = parseFloat(el.getAttribute('data-acwp-fontsize')) * factor + 'px'; el.style.lineHeight = 'normal'; }
				else { el.style.fontSize = ''; el.style.lineHeight = ''; }
			});
		}
		function apply(name, val) {
			var cb = d.getElementById('acwp-toggler-' + name);
			if (cb) { cb.checked = val; }
			if (name === 'incfont' || name === 'decfont') {
				var other = name === 'incfont' ? 'decfont' : 'incfont';
				if (val) { var ocb = d.getElementById('acwp-toggler-' + other); if (ocb) { ocb.checked = false; } body.classList.remove('acwp-' + other); cookie(other, '', -1); }
				body.classList.toggle('acwp-' + name, val);
				tb.classList.toggle('incresed', name === 'incfont' && val);
				fontScale(name === 'incfont' ? 1.6 : 0.8, val);
				return;
			}
			body.classList.toggle('acwp-' + name, val);
		}
		['keyboard', 'animations', 'contrast', 'incfont', 'decfont', 'readable', 'marktitles', 'underline'].forEach(function (n) {
			if (cookie(n) === 'yes') { apply(n, true); }
		});
		$$('.acwp-toggler label', tb).forEach(function (lbl) {
			var name = lbl.getAttribute('data-name');
			function flip(e) {
				if (e) { e.preventDefault(); }
				var val = !body.classList.contains('acwp-' + name);
				apply(name, val);
				if (val) { cookie(name, 'yes', 1); } else { cookie(name, '', -1); }
			}
			on(lbl, 'click', flip);
			on(lbl, 'keydown', function (e) { if (e.key === 'Enter') { flip(e); } });
		});
		on(d.getElementById('acwp-toolbar-btn'), 'click', function () {
			tbBtnWrap.classList.remove('show'); tb.classList.add('acwp-toolbar-active');
			setTimeout(function () { tb.classList.add('acwp-toolbar-show'); }, 100);
		});
		on(d.getElementById('acwp-close-toolbar'), 'click', function () {
			tbBtnWrap.classList.add('show'); tb.classList.remove('acwp-toolbar-show');
			setTimeout(function () { tb.classList.remove('acwp-toolbar-active'); }, 500);
		});
	}

	/* 10. WhatsApp button */
	var wa = d.getElementById('ht-ctc-chat'), waData = $('.ht_ctc_chat_data');
	if (wa && waData) {
		wa.style.display = 'block';
		wa.style.cursor = 'pointer'; wa.style.zIndex = '99999999';
		function openWa() {
			var url = 'https://wa.me/' + waData.getAttribute('data-number') + '?text=' + encodeURIComponent(waData.getAttribute('data-text'));
			if (w.dataLayer) { w.dataLayer.push({ event: 'Click to Chat' }); }
			w.open(url, '_blank', 'noopener');
		}
		on(wa, 'click', openWa);
		on(wa, 'keydown', function (e) { if (e.key === 'Enter') { openWa(); } });
	}

	/* 11. Cookie notice */
	var cn = d.getElementById('cookie-notice');
	if (cn) {
		if (cookie('cookie_notice_accepted') === null) {
			cn.classList.remove('cookie-notice-hidden'); cn.classList.add('cookie-notice-visible');
		}
		function accept(e) {
			if (e) { e.preventDefault(); }
			cookie('cookie_notice_accepted', 'true', 30);
			cn.classList.add('cookie-notice-hidden'); cn.classList.remove('cookie-notice-visible');
		}
		on(d.getElementById('cn-accept-cookie'), 'click', accept);
		on(d.getElementById('cn-close-notice'), 'click', accept);
		var more = d.getElementById('cn-more-info');
		on(more, 'click', function (e) { e.preventDefault(); w.open(more.getAttribute('data-link-url'), more.getAttribute('data-link-target') || '_blank'); });
	}

	/* 12. YouTube: load the player on click */
	$$('.cn-yt').forEach(function (yt) {
		on(yt, 'click', function () {
			var f = d.createElement('iframe');
			f.src = 'https://www.youtube-nocookie.com/embed/' + yt.getAttribute('data-id') + '?autoplay=1&rel=0';
			f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
			f.allowFullscreen = true; f.title = 'YouTube';
			yt.innerHTML = ''; yt.appendChild(f);
		}, { once: true });
	});
})();
