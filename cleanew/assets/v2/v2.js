/* Cleanew redesign (v2): menu, before/after, price calculator, city finder, availability. No dependencies. */
(function () {
	'use strict';
	var d = document, C = window.cnV2 || {};
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function fmt(n) { return Math.round(n).toLocaleString('he-IL'); }

	/* Keep the preview on while browsing (secret key links only). */
	if (C.pv || C.pva) {
		var k = C.pv ? ['cnv2', C.pv] : ['cnpv', '1'];
		$$('a[href]').forEach(function (a) {
			try {
				var u = new URL(a.href, location.href);
				if (u.origin !== location.origin || /wp-(admin|login)/.test(u.pathname) || (u.hash && u.pathname === location.pathname)) { return; }
				u.searchParams.set(k[0], k[1]); a.href = u.toString();
			} catch (e) {}
		});
	}

	/* Menu */
	var nav = d.getElementById('v2nav'), burger = d.querySelector('.hd__burger');
	function setNav(open) {
		if (!nav) { return; }
		nav.classList.toggle('is-open', open); d.body.classList.toggle('nav-open', open);
		if (burger) { burger.setAttribute('aria-expanded', open ? 'true' : 'false'); }
		if (open) { var f = nav.querySelector('button'); if (f) { f.focus(); } } else if (burger) { burger.focus(); }
	}
	if (burger) { burger.addEventListener('click', function () { setNav(true); }); }
	$$('[data-nav-close]').forEach(function (b) { b.addEventListener('click', function () { setNav(false); }); });
	d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav && nav.classList.contains('is-open')) { setNav(false); } });
	d.addEventListener('click', function (e) {
		if (nav && burger && nav.classList.contains('is-open') && !nav.contains(e.target) && !burger.contains(e.target)) { setNav(false); }
	});
	$$('.hd__nav .menu-item-has-children > a').forEach(function (a) {
		a.addEventListener('click', function (e) {
			if (window.matchMedia('(max-width:1100px)').matches) {
				var li = a.parentNode;
				if (!li.classList.contains('is-open')) { e.preventDefault(); li.classList.add('is-open'); }
			}
		});
	});

	/* Before / after */
	/* One photo holds both halves (before on the right, after on the left). Each panel
	   shows its half, covering the panel; dragging the seam changes the panel widths. */
	function fit(f) {
		var st = f.querySelector('.ba__stage'); if (!st || !f._w) { return; }
		var W = st.clientWidth, H = st.clientHeight, x = (f._x == null ? 50 : f._x) / 100;
		[['--pa', W * x, 0], ['--pb', W * (1 - x), 1]].forEach(function (p) {
			var pw = Math.max(p[1], 1), hw = f._w / 2, s = Math.max(pw / hw, H / f._h), bw = f._w * s;
			var ox = (pw - hw * s) / 2 - (p[2] ? hw * s : 0), oy = (H - f._h * s) / 2;
			st.style.setProperty(p[0], ox.toFixed(1) + 'px ' + oy.toFixed(1) + 'px');
			st.style.setProperty(p[0] + 's', bw.toFixed(1) + 'px auto');
		});
	}
	function load(f) {
		var v = f.style.getPropertyValue('--ba-img'), a = v.indexOf('('), b = v.lastIndexOf(')');
		if (a < 0 || b < a) { return; }
		var u = v.slice(a + 1, b).replace(/^["']|["']$/g, '');
		var im = new Image(); im.onload = function () { f._w = im.naturalWidth; f._h = im.naturalHeight; fit(f); }; im.src = u;
	}
	$$('.ba').forEach(function (f) {
		var st = f.querySelector('.ba__stage'), r = f.querySelector('.ba__range');
		if (!st || !r) { return; }
		function set() { f._x = 100 - r.value; st.style.setProperty('--x', f._x + '%'); fit(f); }
		r.addEventListener('input', set); set(); load(f);
		if (window.ResizeObserver) { new ResizeObserver(function () { fit(f); }).observe(st); }
	});
	$$('.ba-thumbs button').forEach(function (b) {
		b.addEventListener('click', function () {
			var f = d.querySelector('.ba--switch'); if (!f) { return; }
			f.style.setProperty('--ba-img', 'url("' + b.getAttribute('data-ba-src') + '")'); load(f);
			var cap = f.querySelector('figcaption'), alt = b.getAttribute('data-ba-alt');
			if (cap) { cap.textContent = alt; }
			$$('.ba__side', f).forEach(function (s) { s.setAttribute('aria-label', (s.classList.contains('ba__side--after') ? 'אחרי: ' : 'לפני: ') + alt); });
			$$('.ba-thumbs button').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
		});
	});

	/* Price calculator (real price list), 3 steps. The price shows only after a name and phone are sent. */
	$$('.calc').forEach(function (f) {
		var P; try { P = JSON.parse(f.getAttribute('data-prices')); } catch (e) { return; }
		var lead; try { lead = JSON.parse(f.getAttribute('data-lead') || 'null'); } catch (e) { lead = null; }
		var out = f.querySelector('.calc__price'), wa = f.querySelector('.calc__wa'), step = 1, t0 = Date.now();
		var msg = f.querySelector('.calc__msg'), go = f.querySelector('.calc__go'), next = f.querySelector('.calc__next'), back = f.querySelector('.calc__back');
		var steps = $$('.calc__step', f), dots = $$('.calc__steps li', f), m2o = f.querySelector('.calc__m2 output');
		function val(n) { var el = f.querySelector('[name="' + n + '"]:checked') || f.querySelector('select[name="' + n + '"],input[name="' + n + '"]:not([type=radio]):not([type=checkbox])'); return el ? el.value : ''; }
		function show(sel, on) { var el = f.querySelector(sel); if (el) { el.hidden = !on; } }
		function r50(n) { return Math.round(n / 50) * 50; }
		var price = { lo: 0, hi: 0, desc: '' };
		function calc() {
			var s = P[val('svc')] || P[Object.keys(P)[0]], lo = 0, hi = 0, desc = s.label.replace(/\s*\(.*\)$/, '');
			show('.calc__rooms', s.by === 'rooms'); show('.calc__floor', s.by === 'm2'); show('.calc__m2', s.by === 'm2'); show('.calc__biz', s.by === 'size');
			if (s.by === 'rooms') {
				var n = val('rooms'), row = s.rows[n] || s.rows[Object.keys(s.rows).pop()];
				desc += ', ' + (n === '1' ? 'חדר אחד' : n + (n === '6' ? '+' : '') + ' חדרים');
				if (row) { lo = row[0]; hi = row[1]; }
			} else if (s.by === 'm2') {
				var m = Math.max(10, Math.min(2000, parseFloat(val('m2')) || 0)), r = s.rows[val('floor')];
				if (m2o) { m2o.textContent = m; }
				desc += ', ' + val('floor') + ', ' + m + ' מ"ר';
				if (r) { lo = r[0] * m; hi = r[1] * m; }
			} else {
				var b = s.rows[val('biz')]; desc += ', ' + val('biz');
				if (b) { lo = b[0]; hi = b[1]; }
			}
			/* The condition narrows the real range: kept = lower half, regular = middle, heavy = upper half. */
			var c = parseInt(val('cond'), 10), w = hi - lo;
			if (hi && w > 0) { var a = [[0, .5], [.25, .75], [.5, 1]][isNaN(c) ? 1 : c]; var b0 = lo; lo = r50(b0 + w * a[0]); hi = r50(b0 + w * a[1]); }
			var cl = ['שמור', 'רגיל', 'מוזנח'][isNaN(c) ? 1 : c]; desc += ', מצב ' + cl;
			var ex = $$('[name="extra"]:checked', f).map(function (x) { return x.value; });
			if (ex.length) { desc += ', תוספות: ' + ex.join(', '); }
			if (val('when')) { desc += ', מועד: ' + val('when'); }
			price = { lo: lo, hi: hi, desc: desc };
			out.textContent = hi ? fmt(lo) + ' - ' + fmt(hi) + ' ₪' : 'לפי הצעת מחיר';
			var dd = f.querySelector('.calc__desc'); if (dd) { dd.textContent = desc; }
			var sum = f.querySelector('.calc__sum');
			if (sum) { sum.innerHTML = ''; desc.split(', ').forEach(function (t) { var li = d.createElement('li'); li.textContent = t; sum.appendChild(li); }); }
			if (wa && C.wa) { wa.href = C.wa + '?text=' + encodeURIComponent('שלום, אשמח להצעת מחיר: ' + desc + (hi ? ' (במחשבון: ' + fmt(lo) + '-' + fmt(hi) + ' ₪)' : '')); }
		}
		function go2(n) {
			step = n;
			steps.forEach(function (el) { el.hidden = parseInt(el.getAttribute('data-step'), 10) !== n; });
			dots.forEach(function (el, i) { el.classList.toggle('is-on', i < n); });
			if (back) { back.hidden = n === 1; }
			if (next) { next.hidden = n === 3; }
			if (go) { go.hidden = n !== 3; }
			if (n === 3 && !lead) { reveal(); }
			msg.textContent = '';
		}
		function reveal() {
			var o = f.querySelector('.calc__out'); if (o) { o.hidden = false; }
			if (wa) { wa.hidden = false; }
			$$('.calc__step,.calc__nav,.calc__steps', f).forEach(function (el) { el.hidden = true; });
		}
		if (next) { next.addEventListener('click', function () { if (step < 3) { go2(step + 1); } }); }
		if (back) { back.addEventListener('click', function () { if (step > 1) { go2(step - 1); } }); }
		$$('.calc__tile input', f).forEach(function (el) { el.addEventListener('click', function () { if (step === 1) { calc(); setTimeout(function () { go2(2); }, 180); } }); });
		f.addEventListener('change', calc); f.addEventListener('input', calc); calc();

		f.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!lead || step !== 3) { return; }
			var nm = f.cname.value.trim(), tl = f.ctel.value.trim(), ok = true;
			[f.cname, f.ctel].forEach(function (el) { var bad = !el.value.trim(); el.classList.toggle('is-bad', bad); if (bad) { ok = false; } });
			if (tl && !/^[+]?[0-9() -]{9,}$/.test(tl)) { f.ctel.classList.add('is-bad'); ok = false; }
			f.cterms.parentNode.classList.toggle('is-bad', !f.cterms.checked);
			if (!ok || !f.cterms.checked) { msg.textContent = 'נא למלא שם, טלפון תקין ולאשר את התנאים'; return; }
			if (f.getAttribute('data-busy')) { return; }
			f.setAttribute('data-busy', '1'); go.disabled = true; msg.textContent = 'שולח...';
			calc();
			var fdt = new FormData();
			fdt.append('action', 'cn_form'); fdt.append('_wpcf7', lead.id); fdt.append('_wpcf7_unit_tag', 'calc'); fdt.append('_wpcf7_container_post', '0');
			fdt.append('cn_t', String(t0)); fdt.append('cn_website', '');
			fdt.append(lead.name, nm); fdt.append(lead.tel, tl); fdt.append(lead.note, 'מחשבון מחיר: ' + price.desc + ' | ' + out.textContent);
			fdt.append('cf7tc_terms_accepted', '1');
			fetch(C.ajax, { method: 'POST', body: fdt, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
				if (res.status === 'mail_sent') {
					msg.textContent = 'תודה ' + nm + '! קיבלנו את הפרטים ונחזור אליכם בהקדם.';
					if (window.dataLayer) { window.dataLayer.push({ event: 'lead_form_sent', form_id: String(lead.id), form_place: 'calculator' }); }
				} else {
					msg.textContent = 'לא הצלחנו לשלוח כרגע. אפשר להתקשר או לשלוח וואטסאפ.';
				}
				reveal();
			}).catch(function () { msg.textContent = 'לא הצלחנו לשלוח כרגע. אפשר להתקשר או לשלוח וואטסאפ.'; reveal(); })
				.then(function () { f.removeAttribute('data-busy'); go.disabled = false; });
		});
	});

	/* City finder (areas page) */
	var fd = d.querySelector('.finder');
	if (fd) {
		var list = []; try { list = JSON.parse(fd.getAttribute('data-cities')); } catch (e) {}
		var q = fd.querySelector('input'), res = fd.querySelector('.finder__out');
		var norm = function (s) { return (s || '').replace(/["'״׳\-\s]/g, ''); };
		var find = function () {
			var v = norm(q.value), hit = null;
			if (v) { list.forEach(function (c) { var n = norm(c.n); if (!hit && (n === v || n.indexOf(v) === 0)) { hit = c; } }); }
			$$('.map__pin').forEach(function (p) { p.classList.toggle('is-hit', !!hit && p.getAttribute('href').split('?')[0] === hit.u); });
			if (!v) { res.textContent = ''; }
			return hit;
		};
		q.addEventListener('input', find);
		fd.addEventListener('submit', function () {
			var hit = find();
			if (hit) {
				res.textContent = 'יש לנו צוות פעיל ב' + hit.n + ' (' + hit.r + '). ';
				var a = d.createElement('a');
				a.href = hit.u + (C.pv ? (hit.u.indexOf('?') < 0 ? '?' : '&') + 'cnv2=' + C.pv : '');
				a.textContent = 'לעמוד של ' + hit.n;
				res.appendChild(a);
			} else if (q.value.trim()) {
				res.textContent = 'לא מצאנו את ' + q.value.trim() + ' ברשימה, אבל ייתכן שנגיע. שלחו לנו הודעה בוואטסאפ ונבדוק.';
			}
		});
	}

	/* Availability -> WhatsApp message */
	$$('.avail').forEach(function (f) {
		f.addEventListener('submit', function () {
			var city = f.city.value.trim(); if (!city) { f.city.focus(); return; }
			var msg = 'שלום, אשמח לבדוק זמינות צוות. עיר: ' + city + '. שירות: ' + f.svc.value + (f.date.value ? '. תאריך מבוקש: ' + f.date.value.split('-').reverse().join('/') : '') + '.';
			window.open((C.wa || 'https://wa.me/972506098880') + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
		});
	});

	/* Sidebar box: calculator / call-me tabs */
	$$('.sbox--tabs').forEach(function (box) {
		var tabs = $$('[data-tab]', box);
		tabs.forEach(function (t) {
			t.addEventListener('click', function () {
				tabs.forEach(function (o) { o.setAttribute('aria-selected', o === t ? 'true' : 'false'); });
				$$('[data-panel]', box).forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== t.getAttribute('data-tab'); });
			});
		});
	});

	/* Content tables: first row is the header; on phones each row becomes a card with labels */
	$$('.entry table').forEach(function (t) {
		var rows = t.rows; if (!rows.length) { return; }
		// A first-column cell that spans rows becomes its own group row, so every other cell keeps its label.
		var sp = t.querySelectorAll('td[rowspan],th[rowspan]'), grouped = false;
		Array.prototype.forEach.call(sp, function (c) {
			if (c.cellIndex !== 0 || c.rowSpan < 2) { return; }
			var tr = c.parentNode, g = d.createElement('tr'), td = d.createElement('td');
			td.colSpan = Math.max(1, tr.cells.length - 1); td.innerHTML = c.innerHTML; g.className = 't-group'; g.appendChild(td);
			tr.parentNode.insertBefore(g, tr); tr.removeChild(c); grouped = true;
		});
		if (grouped && rows[0].cells.length > 1) { var h0 = rows[0].cells[0]; t.setAttribute('data-group', h0.textContent.trim()); rows[0].removeChild(h0); }
		rows = t.rows;
		var head = rows[0], labels = [];
		head.classList.add('t-head');
		Array.prototype.forEach.call(head.cells, function (c) { labels.push(c.textContent.replace(/\s+/g, ' ').trim()); });
		for (var i = 1; i < rows.length; i++) {
			if (rows[i].className === 't-group') { continue; }
			Array.prototype.forEach.call(rows[i].cells, function (c, j) { if (labels[j]) { c.setAttribute('data-label', labels[j]); if (/מחיר/.test(labels[j]) && c.textContent.length < 40) { c.classList.add('t-price'); t.classList.add('t-has-price'); } } });
		}
		t.classList.add('t-ok');
		if (!t.parentNode.classList.contains('t-wrap')) { var w = d.createElement('div'); w.className = 't-wrap'; t.parentNode.insertBefore(w, t); w.appendChild(t); }
	});

	/* Rails with arrows and dots (home services: 5 in a row; Google reviews: 3 cards) */
	$$('.cn-gr').forEach(function (g) {
		var tr = g.querySelector('.cn-gr__track'), l = g.querySelectorAll('.cn-gr__list');
		if (!tr || !l.length) { return; }
		for (var i = 1; i < l.length; i++) { l[i].parentNode.removeChild(l[i]); }
		tr.style.animation = 'none'; g.classList.add('cn-gr--rail'); l[0].setAttribute('data-rail', '');
	});
	$$('[data-rail]').forEach(function (r) {
		var box = d.createElement('div'); box.className = 'rail';
		r.parentNode.insertBefore(box, r); box.appendChild(r);
		function step() { var c = r.firstElementChild; return c ? c.getBoundingClientRect().width + parseFloat(getComputedStyle(r).columnGap || 16) : r.clientWidth; }
		[['prev', 1, 'הקודם'], ['next', -1, 'הבא']].forEach(function (a) {
			var b = d.createElement('button'); b.type = 'button'; b.className = 'rail__btn rail__btn--' + a[0]; b.setAttribute('aria-label', a[2]);
			b.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="' + (a[1] > 0 ? 'M9.3 6.3 15 12l-5.7 5.7 1.4 1.4L17.8 12l-7.1-7.1z' : 'M14.7 6.3 9 12l5.7 5.7-1.4 1.4L6.2 12l7.1-7.1z') + '"/></svg>';
			b.addEventListener('click', function () { r.scrollBy({ left: a[1] * step(), behavior: 'smooth' }); });
			box.appendChild(b);
		});
		var dots = d.createElement('div'); dots.className = 'rail__dots'; box.appendChild(dots);
		function paint() {
			var n = Math.max(1, Math.round(r.scrollWidth / r.clientWidth)), cur = Math.min(n - 1, Math.round(Math.abs(r.scrollLeft) / Math.max(1, r.scrollWidth - r.clientWidth) * (n - 1)));
			if (dots.children.length !== n) { dots.innerHTML = ''; for (var k = 0; k < n; k++) { dots.appendChild(d.createElement('i')); } }
			Array.prototype.forEach.call(dots.children, function (x, k) { x.className = k === cur ? 'on' : ''; });
			box.classList.toggle('rail--static', r.scrollWidth <= r.clientWidth + 4);
		}
		r.addEventListener('scroll', function () { requestAnimationFrame(paint); }, { passive: true });
		window.addEventListener('resize', paint); paint();
	});

	// Numbers band: count up once when it comes into view.
	var sn = d.querySelectorAll('[data-count]');
	if (sn.length && 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var io = new IntersectionObserver(function (es) {
			es.forEach(function (e) {
				if (!e.isIntersecting) return;
				io.unobserve(e.target);
				var el = e.target, to = parseFloat(el.getAttribute('data-count')), dec = (el.getAttribute('data-count').split('.')[1] || '').length, t0 = 0;
				function st(t) { if (!t0) t0 = t; var k = Math.min(1, (t - t0) / 1200); el.textContent = (to * (1 - Math.pow(1 - k, 3))).toFixed(dec); if (k < 1) requestAnimationFrame(st); }
				requestAnimationFrame(st);
			});
		}, { threshold: .4 });
		sn.forEach(function (el) { io.observe(el); });
	}

	// Side form: sticky in the sidebar on desktop, moved into the middle of the content on mobile.
	var mf = d.querySelector('[data-move-form]'), slot = d.querySelector('.mform-slot');
	if (mf && slot) {
		var home = mf.parentNode, mq = matchMedia('(max-width: 1100px)');
		var place = function () { if (mq.matches) { if (mf.parentNode !== slot) { slot.appendChild(mf); } } else if (mf.parentNode !== home) { home.appendChild(mf); } };
		place(); if (mq.addEventListener) { mq.addEventListener('change', place); } else if (mq.addListener) { mq.addListener(place); }
	}
})();
/* Interactive cleaning checklist */
document.querySelectorAll('[data-chk]').forEach(function(c){
 var boxes=c.querySelectorAll('input[type=checkbox]'),ring=c.querySelector('.chk__ring'),n=c.querySelector('[data-chk-n]'),msg=c.querySelector('[data-chk-msg]');
 c.querySelectorAll('[data-chk-tab]').forEach(function(t){t.addEventListener('click',function(){
  c.querySelectorAll('[data-chk-tab]').forEach(function(x){x.classList.toggle('is-on',x===t)});
  c.querySelectorAll('[data-chk-list]').forEach(function(l){l.hidden=l.getAttribute('data-chk-list')!==t.getAttribute('data-chk-tab')});
 })});
 function upd(){var d=0;boxes.forEach(function(b){if(b.checked)d++});var p=Math.round(d*100/boxes.length);
  ring.style.setProperty('--p',p);n.textContent=p+'%';
  c.querySelectorAll('[data-chk-list]').forEach(function(l){var i=l.getAttribute('data-chk-list'),bx=l.querySelectorAll('input'),k=0;bx.forEach(function(b){if(b.checked)k++});var e=c.querySelector('[data-chk-c="'+i+'"]');e.textContent=k+'/'+bx.length;e.parentNode.classList.toggle('is-done',k===bx.length)});
  msg.textContent=p===100?'כל הכבוד! ואם בא לכם לנוח בפעם הבאה, אנחנו כאן.':p>=50?'כבר באמצע הדרך. את מה שנשאר אנחנו מסיימים בשבילכם.':'נשארו הרבה משימות. רוצים שנעשה את זה בשבילכם?';
 }
 boxes.forEach(function(b){b.addEventListener('change',function(){c.classList.add('is-used');upd()})});
});
/* City map: load the iframe after the page has loaded (keeps the page fast) */
(function(){var m=document.querySelectorAll('[data-map-src]');if(!m.length)return;function go(){m.forEach(function(e){var f=document.createElement('iframe');f.src=e.getAttribute('data-map-src');f.loading='lazy';f.title=e.getAttribute('aria-label')||'מפה';f.referrerPolicy='no-referrer-when-downgrade';e.appendChild(f);e.classList.add('is-on')})}
if(document.readyState==='complete')setTimeout(go,1500);else addEventListener('load',function(){setTimeout(go,1500)})})();
/* Home videos: load the TikTok player only on click (Ariel 17.12). */
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.vid__btn');if(!b)return;var f=document.createElement('iframe');f.className='vid__frame';f.src='https://www.tiktok.com/player/v1/'+b.dataset.tt+'?autoplay=1&rel=0&description=0&music_info=0';f.allow='autoplay; encrypted-media; fullscreen';f.allowFullscreen=true;f.title=b.getAttribute('aria-label')||'TikTok';b.replaceWith(f);});

/* Floor guide: all text is in the page; the script only adds the picture tabs and the size slider. */
(function(){
document.querySelectorAll('.fl').forEach(function(box,n){
var ps=[].slice.call(box.querySelectorAll('.fl__p')),bar=document.createElement('div'),tabs=[],fmt=function(x){return x.toLocaleString('en-US')};
if(ps.length<2)return;
bar.className='fl__tabs';bar.setAttribute('role','tablist');bar.setAttribute('aria-label','בחירת סוג רצפה');
function show(i,focus){ps.forEach(function(p,k){p.hidden=k!==i;tabs[k].setAttribute('aria-selected',k===i);tabs[k].tabIndex=k===i?0:-1});if(focus)tabs[i].focus()}
ps.forEach(function(p,i){
var b=document.createElement('button');b.type='button';b.className='fl__tab '+p.dataset.s;b.setAttribute('role','tab');b.id='fl'+n+'t'+i;p.id='fl'+n+'p'+i;
b.setAttribute('aria-controls',p.id);p.setAttribute('role','tabpanel');p.setAttribute('aria-labelledby',b.id);b.textContent=p.dataset.t;
b.addEventListener('click',function(){show(i)});
b.addEventListener('keydown',function(e){var d=e.key==='ArrowLeft'?1:e.key==='ArrowRight'?-1:0;if(d){e.preventDefault();show((i+d+ps.length)%ps.length,true)}});
tabs.push(b);bar.appendChild(b)});
var s=document.createElement('label');s.className='fl__size';s.innerHTML='<span>גודל הרצפה: <b>80 מ"ר</b></span><input type="range" min="40" max="250" step="5" value="80">';
var r=s.querySelector('input');
r.addEventListener('input',function(){var m=+r.value;s.querySelector('b').textContent=m+' מ"ר';ps.forEach(function(p){p.querySelector('.fl__m2').textContent=m;p.querySelector('.fl__sum').textContent=fmt(m*p.dataset.lo)+' – '+fmt(m*p.dataset.hi)+' ₪'})});
document.addEventListener('click',function(e){var l=e.target.closest&&e.target.closest('a[href^="#"]'),t=l&&document.getElementById(decodeURIComponent(l.getAttribute('href').slice(1))),k=t?ps.indexOf(t.closest('.fl__p')):-1;if(k>-1&&ps[k].hidden)show(k)},true);
box.insertBefore(bar,ps[0]);box.appendChild(s);box.classList.add('fl--on');show(0)
})})();
