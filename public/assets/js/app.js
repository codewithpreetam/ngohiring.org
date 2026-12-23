/* NGO Hiring — front-end behaviour. Vanilla JS, no dependencies, progressive enhancement only. */
(function () {
  'use strict';
  var d = document, w = window;
  // Organisation logos are linked from their own websites; if one fails to load, show the initials underneath.
  function dropLogo(t) {
    if (t && t.tagName === 'IMG' && t.parentNode && t.parentNode.classList && t.parentNode.classList.contains('has-img')) {
      t.parentNode.classList.remove('has-img');
      t.parentNode.removeChild(t);
    }
  }
  // Icons under 48 px look blurred in the badge: show the initials instead.
  function tinyLogo(t) {
    return t && t.tagName === 'IMG' && t.naturalWidth > 0 && t.naturalWidth < 48 && t.naturalHeight < 48;
  }
  d.addEventListener('load', function (e) { if (tinyLogo(e.target)) dropLogo(e.target); }, true);
  d.addEventListener('error', function (e) {
    var t = e.target;
    if (t && t.classList && t.classList.contains('region-flag')) { t.style.visibility = 'hidden'; return; }
    dropLogo(t);
  }, true);

  /* Country & currency. On a first visit (no choice saved and no country from the host), the browser's time zone
     and language decide: India shows rupees, everywhere else US dollars. Crawlers are left on the default Worldwide view. */
  (function () {
    var html = d.documentElement;
    if (html.getAttribute('data-cc-src') !== 'default' || /(^|;\s*)ngoh_cc=/.test(d.cookie) || navigator.webdriver) return;
    var tz = '';
    try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (err) { return; }
    if (!tz) return;
    var cc = 'IN';
    if (!/^Asia\/(Kolkata|Calcutta)$/.test(tz)) {
      var byTz = { 'Europe/London': 'GB', 'Europe/Dublin': 'IE', 'Africa/Nairobi': 'KE', 'Africa/Lagos': 'NG', 'Africa/Johannesburg': 'ZA', 'Africa/Kampala': 'UG',
        'Africa/Kigali': 'RW', 'Africa/Addis_Ababa': 'ET', 'Africa/Accra': 'GH', 'Africa/Dar_es_Salaam': 'TZ', 'Africa/Lusaka': 'ZM', 'Africa/Blantyre': 'MW', 'Africa/Maputo': 'MZ',
        'Asia/Kathmandu': 'NP', 'Asia/Katmandu': 'NP', 'Asia/Dhaka': 'BD', 'Asia/Colombo': 'LK', 'Asia/Karachi': 'PK', 'Asia/Thimphu': 'BT', 'Asia/Kabul': 'AF', 'Asia/Dubai': 'AE',
        'Asia/Singapore': 'SG', 'Asia/Manila': 'PH', 'Asia/Jakarta': 'ID', 'Asia/Bangkok': 'TH', 'Asia/Ho_Chi_Minh': 'VN', 'Asia/Saigon': 'VN', 'Asia/Yangon': 'MM', 'Asia/Rangoon': 'MM',
        'Asia/Phnom_Penh': 'KH', 'Asia/Kuala_Lumpur': 'MY', 'Asia/Dili': 'TL', 'Asia/Tokyo': 'JP', 'Asia/Shanghai': 'CN', 'Asia/Hong_Kong': 'HK', 'Asia/Seoul': 'KR', 'Asia/Vientiane': 'LA',
        'Asia/Ulaanbaatar': 'MN', 'Asia/Tashkent': 'UZ', 'Asia/Almaty': 'KZ', 'Asia/Bishkek': 'KG', 'Asia/Dushanbe': 'TJ', 'Indian/Maldives': 'MV', 'Asia/Riyadh': 'SA', 'Asia/Amman': 'JO', 'Asia/Beirut': 'LB', 'Europe/Berlin': 'DE', 'Europe/Paris': 'FR', 'Europe/Amsterdam': 'NL',
        'Europe/Zurich': 'CH', 'Europe/Brussels': 'BE', 'Europe/Rome': 'IT', 'Europe/Madrid': 'ES', 'Europe/Stockholm': 'SE', 'Europe/Oslo': 'NO', 'Europe/Copenhagen': 'DK',
        'America/Toronto': 'CA', 'America/Vancouver': 'CA', 'Australia/Sydney': 'AU', 'Australia/Melbourne': 'AU', 'Pacific/Auckland': 'NZ' };
      cc = byTz[tz] || '';
      if (!cc) {
        var langs = navigator.languages || [navigator.language || ''];
        for (var i = 0; i < langs.length && !cc; i++) { var m = /-([A-Za-z]{2})$/.exec(langs[i] || ''); if (m && m[1].toUpperCase() !== 'IN') cc = m[1].toUpperCase(); }
      }
      if (!cc && /^America\//.test(tz)) cc = 'US';
      cc = cc || 'XX';
    }
    d.cookie = 'ngoh_cc=' + cc + '; max-age=31536000; path=/; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
    if (cc !== (html.getAttribute('data-cc') || 'XX') && /(^|;\s*)ngoh_cc=/.test(d.cookie)) location.reload();
  })();
  // Logos that failed before this script ran.
  Array.prototype.forEach.call(d.querySelectorAll('.org-logo.has-img img'), function (img) {
    if (img.complete && ((img.naturalWidth === 0 && img.getAttribute('src')) || tinyLogo(img))) { dropLogo(img); }
  });
  var $ = function (s, c) { return (c || d).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
  var store = {
    get: function (k, def) { try { var v = localStorage.getItem(k); return v === null ? def : JSON.parse(v); } catch (e) { return def; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  function toast(msg, type) {
    var wrap = $('.toasts');
    if (!wrap) { wrap = d.createElement('div'); wrap.className = 'toasts'; wrap.setAttribute('role', 'status'); d.body.appendChild(wrap); }
    var t = d.createElement('div');
    t.className = 'toast' + (type === 'error' ? ' toast--error' : '');
    t.innerHTML = '<span></span><button type="button" aria-label="Dismiss">✕</button>';
    t.firstChild.textContent = msg;
    wrap.appendChild(t);
    setTimeout(function () { t.remove(); }, 6000);
  }

  /* Header shadow on scroll + back-to-top */
  var header = $('.site-header'), backTop = $('[data-back-top]'), ticking = false;
  function onScroll() {
    var y = w.scrollY || 0;
    if (header) header.classList.toggle('is-scrolled', y > 8);
    if (backTop) backTop.classList.toggle('is-visible', y > 700);
    ticking = false;
  }
  w.addEventListener('scroll', function () { if (!ticking) { ticking = true; w.requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();
  if (backTop) backTop.addEventListener('click', function () { w.scrollTo({ top: 0, behavior: 'smooth' }); });

  /* Mobile menu */
  var menuBtn = $('[data-menu-toggle]'), mobileNav = $('#mobile-nav');
  function setMenu(open) {
    if (!mobileNav) return;
    if (open) {
      var hdr = $('.site-header');
      mobileNav.style.top = Math.max(0, Math.round(hdr ? hdr.getBoundingClientRect().bottom : 64)) + 'px';
      mobileNav.removeAttribute('hidden');
    } else {
      mobileNav.setAttribute('hidden', '');
    }
    d.documentElement.classList.toggle('menu-open', open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    menuBtn.innerHTML = open ? '<svg class="i" aria-hidden="true"><use href="#i-x"/></svg>' : '<svg class="i" aria-hidden="true"><use href="#i-menu"/></svg>';
  }
  if (menuBtn && mobileNav) {
    menuBtn.addEventListener('click', function () { setMenu(mobileNav.hasAttribute('hidden')); });
    $$('a', mobileNav).forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mobileNav.hasAttribute('hidden')) { setMenu(false); menuBtn.focus(); } });
    w.addEventListener('resize', function () { if (w.innerWidth > 1080 && !mobileNav.hasAttribute('hidden')) setMenu(false); });
  }
  /* Close desktop dropdowns when clicking elsewhere */
  d.addEventListener('click', function (e) {
    $$('.nav-drop[open],.region-drop[open],.acct-drop[open]').forEach(function (dd) { if (!dd.contains(e.target)) dd.removeAttribute('open'); });
  });
  d.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      $$('.nav-drop[open],.region-drop[open],.acct-drop[open]').forEach(function (dd) { dd.removeAttribute('open'); });
      closeFilters();
    }
  });

  /* Toast dismiss (server flashes) */
  d.addEventListener('click', function (e) {
    var b = e.target.closest('.toast button, [data-dismiss]');
    if (b) { var t = b.closest('.toast'); if (t) t.remove(); }
  });
  setTimeout(function () { $$('.toasts .toast').forEach(function (t) { t.remove(); }); }, 9000);

  /* Autocomplete suggestions */
  $$('[data-suggest]').forEach(function (input) {
    var box = input.parentNode.querySelector('.suggest'), kind = input.getAttribute('data-suggest'), timer, ctrl, active = -1, items = [];
    if (!box) return;
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-expanded', 'false');
    function close() { box.classList.remove('is-open'); input.setAttribute('aria-expanded', 'false'); active = -1; }
    function render() {
      if (!items.length) { close(); return; }
      box.innerHTML = items.map(function (it, i) {
        return '<button type="button" role="option" data-i="' + i + '"' + (i === active ? ' class="is-active"' : '') + '><span>' + esc(it.label) + '</span><small>' + esc(it.type) + (it.n ? ' · ' + it.n : '') + '</small></button>';
      }).join('');
      box.classList.add('is-open');
      input.setAttribute('aria-expanded', 'true');
    }
    function pick(i) {
      var it = items[i]; if (!it) return;
      if (it.url) { w.location.href = it.url; return; }
      input.value = it.label; close();
    }
    input.addEventListener('input', function () {
      clearTimeout(timer);
      if (input.getAttribute('data-suggest') === 'off') { items = []; close(); return; } // home search on an opportunity tab
      var q = input.value.trim();
      if (q.length < 2) { items = []; close(); return; }
      timer = setTimeout(function () {
        if (ctrl) ctrl.abort();
        ctrl = 'AbortController' in w ? new AbortController() : null;
        fetch((d.body.getAttribute('data-base') || '') + '/api/suggest?kind=' + kind + '&q=' + encodeURIComponent(q), { signal: ctrl ? ctrl.signal : undefined, headers: { Accept: 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (j) { items = (j && j.items) || []; active = -1; render(); })
          .catch(function () {});
      }, 180);
    });
    input.addEventListener('keydown', function (e) {
      if (!box.classList.contains('is-open')) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(items.length - 1, active + 1); render(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(0, active - 1); render(); }
      else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(active); }
    });
    box.addEventListener('mousedown', function (e) { var b = e.target.closest('button'); if (b) { e.preventDefault(); pick(+b.getAttribute('data-i')); } });
    input.addEventListener('blur', function () { setTimeout(close, 150); });
  });

  /* Saved jobs: localStorage for visitors; synced to the account when signed in */
  var SAVED = 'ngoh_saved';
  var ME = null;
  try { var meEl = d.getElementById('me-data'); if (meEl) ME = JSON.parse(meEl.textContent); } catch (e) { ME = null; }
  function saved() { var s = store.get(SAVED, []); return Array.isArray(s) ? s : []; }
  function isSaved(id) { return ME ? ME.saved.indexOf(id) !== -1 : saved().some(function (j) { return j.id === id; }); }
  function api(path, data) {
    var fd = new FormData();
    Object.keys(data).forEach(function (k) { [].concat(data[k]).forEach(function (v) { fd.append(Array.isArray(data[k]) ? k + '[]' : k, v); }); });
    return fetch(ME.base + path, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': ME.csrf, Accept: 'application/json' } }).then(function (r) { return r.json(); });
  }
  if (ME) {
    var local = saved();
    if (local.length) {
      api('api/saved/sync', { ids: local.map(function (j) { return j.id; }) }).then(function (j) { if (j.ok) { ME.saved = j.ids; store.set(SAVED, []); paintSaved(); } }).catch(function () {});
    }
  }
  function paintSaved() {
    var list = saved();
    if (ME) { $$('[data-saved-count]').forEach(function (b) { b.textContent = ME.saved.length ? String(ME.saved.length) : ''; b.hidden = !ME.saved.length; }); }
    if (!ME) $$('[data-saved-count]').forEach(function (b) { b.textContent = list.length ? String(list.length) : ''; b.hidden = !list.length; });
    $$('[data-save]').forEach(function (btn) {
      var data; try { data = JSON.parse(btn.getAttribute('data-job')); } catch (e) { return; }
      var on = isSaved(data.id);
      btn.classList.toggle('is-saved', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
      var lbl = btn.querySelector('[data-save-label]'); if (lbl) lbl.textContent = on ? 'Saved' : 'Save';
    });
    var target = $('[data-saved-list]');
    if (target) {
      target.innerHTML = list.map(function (j) {
        return '<article class="job-card"><div class="job-card__top"><span class="org-logo" aria-hidden="true">' + esc((j.o || '?').charAt(0)) + '</span><div style="min-width:0"><h3 class="job-card__title"><a href="' + esc(j.u) + '">' + esc(j.t) + '</a></h3><div class="job-card__org">' + esc(j.o) + '</div></div>' +
          '<button class="save-btn is-saved" type="button" data-unsave="' + (+j.id) + '" aria-label="Remove from saved"><svg class="i" aria-hidden="true"><use href="#i-x"></use></svg></button></div>' +
          (j.l ? '<div class="job-card__meta"><span><svg class="i" aria-hidden="true"><use href="#i-pin"></use></svg>' + esc(j.l) + '</span></div>' : '') + '</article>';
      }).join('');
      var empty = $('[data-saved-empty]'); if (empty) empty.hidden = list.length > 0;
    }
  }
  d.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-save]');
    if (btn) {
      e.preventDefault();
      var data; try { data = JSON.parse(btn.getAttribute('data-job')); } catch (err) { return; }
      if (ME) {
        var want = ME.saved.indexOf(data.id) === -1;
        ME.saved = want ? [data.id].concat(ME.saved) : ME.saved.filter(function (x) { return x !== data.id; });
        paintSaved();
        api('api/saved/toggle', { id: data.id, state: want ? 1 : 0 }).then(function (j) {
          if (!j.ok) throw new Error();
          toast(want ? 'Saved to your account — see Dashboard › Saved jobs.' : 'Removed from saved jobs.');
        }).catch(function () { toast('Could not update saved jobs. Please refresh and try again.'); });
        return;
      }
      var list = saved().filter(function (j) { return j.id !== data.id; });
      var adding = list.length === saved().length;
      if (adding) list.unshift(data);
      store.set(SAVED, list.slice(0, 100));
      paintSaved();
      toast(adding ? 'Job saved on this device. Sign in to keep it across devices.' : 'Removed from saved jobs.');
      return;
    }
    var un = e.target.closest('[data-unsave]');
    if (un) { var id = +un.getAttribute('data-unsave'); store.set(SAVED, saved().filter(function (j) { return j.id !== id; })); paintSaved(); }
  });
  paintSaved();

  /* Filters drawer (mobile) + auto-submit */
  var filters = $('[data-filters]'), scrim = $('.scrim');
  function openFilters() { if (filters) { filters.classList.add('is-open'); if (scrim) scrim.classList.add('is-open'); d.body.style.overflow = 'hidden'; } }
  function closeFilters() { if (filters) { filters.classList.remove('is-open'); if (scrim) scrim.classList.remove('is-open'); d.body.style.overflow = ''; } }
  $$('[data-filters-open]').forEach(function (b) { b.addEventListener('click', openFilters); });
  $$('[data-filters-close]').forEach(function (b) { b.addEventListener('click', closeFilters); });
  var ff = $('[data-filter-form]');
  if (ff) {
    ff.addEventListener('change', function () {
      if (w.matchMedia('(max-width: 980px)').matches) return; // on mobile, submit with "Show results"
      cleanSubmit(ff);
    });
    ff.addEventListener('submit', function (e) { e.preventDefault(); cleanSubmit(ff); });
  }
  function cleanSubmit(form) {
    var params = new URLSearchParams();
    new FormData(form).forEach(function (v, k) { if (String(v).trim() !== '') params.append(k, v); });
    var qs = params.toString();
    w.location.href = form.getAttribute('action') + (qs ? '?' + qs : '');
  }
  $$('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { cleanSubmit(s.form); }); });

  /* AJAX forms with JSON responses */
  $$('form[data-ajax-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!w.fetch || !w.FormData) return;
      e.preventDefault();
      var msg = form.querySelector('.form-msg'), btn = form.querySelector('[type=submit]');
      if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
      if (msg) { msg.className = 'form-msg'; msg.textContent = ''; }
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().catch(function () { return { ok: r.ok, message: r.ok ? 'Done.' : 'Something went wrong. Please try again.' }; }); })
        .then(function (j) {
          if (j.redirect) { w.location.href = j.redirect; return; }
          if (msg) { msg.className = 'form-msg ' + (j.ok ? 'is-ok' : 'is-err'); msg.textContent = j.message || (j.ok ? 'Thank you!' : 'Please check the form and try again.'); }
          else toast(j.message || 'Done', j.ok ? 'ok' : 'error');
          if (j.ok && form.hasAttribute('data-reset')) form.reset();
          if (j.ok && form.closest('#newsletter')) form.querySelector('input[type=email]').value = '';
        })
        .catch(function () { if (msg) { msg.className = 'form-msg is-err'; msg.textContent = 'Network error — please try again.'; } })
        .then(function () { if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); } });
    });
  });

  /* Confirm prompts */
  d.addEventListener('submit', function (e) {
    var f = e.target.closest('form[data-confirm]');
    if (f && !w.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
  }, true);

  /* Share button: the device's share sheet where there is one, else the menu of networks */
  function closeShares(except) { $$('[data-share-drop][open]').forEach(function (dd) { if (dd !== except) dd.open = false; }); }
  d.addEventListener('click', function (e) {
    var s = e.target.closest('[data-share-url]');
    if (s && navigator.share && w.matchMedia('(pointer: coarse)').matches) {
      e.preventDefault();
      navigator.share({ url: s.getAttribute('data-share-url'), title: s.getAttribute('data-share-title') || d.title }).catch(function () {});
      return;
    }
    closeShares(e.target.closest('[data-share-drop]'));
    if (e.target.closest('.share-drop__panel a, .share-drop__panel button')) { var p = e.target.closest('[data-share-drop]'); setTimeout(function () { p.open = false; }, 50); }
  });
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeShares(null); });

  /* Copy link */
  d.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]'); if (!b) return;
    var text = b.getAttribute('data-copy');
    if (navigator.share && w.matchMedia('(pointer: coarse)').matches) { navigator.share({ url: text, title: d.title }).catch(function () {}); return; }
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () { toast('Link copied to clipboard.'); }, function () { w.prompt('Copy this link:', text); });
  });

  /* Cookie consent (AdSense non-personalised ads unless "all") */
  var cookie = $('[data-cookie]');
  var consentNow = null; try { consentNow = localStorage.getItem('ngoh_consent'); } catch (e) {}
  if (cookie && !consentNow) cookie.classList.add('is-open');
  $$('[data-consent]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-consent');
      try { localStorage.setItem('ngoh_consent', v); } catch (e) {}
      if (cookie) cookie.classList.remove('is-open');
      if (typeof w.gtag === 'function') {
        var g = v === 'all' ? 'granted' : 'denied';
        w.gtag('consent', 'update', { ad_storage: g, analytics_storage: g, ad_user_data: g, ad_personalization: g });
      }
    });
  });
  $$('[data-cookie-settings]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); if (cookie) cookie.classList.add('is-open'); }); });

  /* Scroll reveal */
  var rev = $$('[data-reveal], [data-reveal-stagger]');
  if ('IntersectionObserver' in w && rev.length) {
    $$('[data-reveal-stagger]').forEach(function (g) { Array.prototype.forEach.call(g.children, function (c, i) { c.style.transitionDelay = Math.min(i * 60, 480) + 'ms'; }); });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    rev.forEach(function (el) { io.observe(el); });
  } else rev.forEach(function (el) { el.classList.add('is-in'); });

  /* Animated counters */
  var counters = $$('[data-count]');
  if ('IntersectionObserver' in w && counters.length && !w.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        co.unobserve(en.target);
        var el = en.target, end = +el.getAttribute('data-count') || 0, t0 = null;
        if (end < 5) return;
        (function step(ts) {
          if (!t0) t0 = ts;
          var p = Math.min(1, (ts - t0) / 1200), v = Math.round(end * (1 - Math.pow(1 - p, 3)));
          el.textContent = v.toLocaleString('en-IN');
          if (p < 1) w.requestAnimationFrame(step);
        })(performance.now());
      });
    });
    counters.forEach(function (c) { co.observe(c); });
  }

  /* Mobile sticky apply bar */
  if ($('[data-mobile-apply]')) d.body.classList.add('has-mobile-apply');

  /* Alerts form: price label + monthly frequency only on monthly plan */
  var af = $('[data-alert-form]');
  if (af) {
    var ctaEl = $('[data-plan-cta]', af), payNote = $('[data-pay-note]', af);
    var prices = {};
    $$('input[name=plan]', af).forEach(function (r) { var b = r.parentNode.querySelector('b'); prices[r.value] = b ? b.textContent : ''; });
    var sync = function () {
      var plan = (af.querySelector('input[name=plan]:checked') || {}).value;
      if (ctaEl) ctaEl.textContent = plan === 'free' ? 'Start my free alert' : 'Continue to payment · ' + (prices[plan] || '');
      if (payNote) payNote.hidden = plan === 'free';
      var daily = af.querySelector('[data-freq=daily] input');
      if (daily) {
        daily.disabled = plan === 'free';
        daily.parentNode.style.opacity = plan === 'free' ? '.45' : '';
        if (daily.disabled && daily.checked) af.querySelector('[data-freq=weekly] input').checked = true;
      }
      var monthly = af.querySelector('[data-freq=monthly] input');
      if (monthly) {
        monthly.disabled = plan !== 'monthly';
        monthly.parentNode.style.opacity = plan !== 'monthly' ? '.45' : '';
        if (monthly.disabled && monthly.checked) af.querySelector('[data-freq=weekly] input').checked = true;
      }
    };
    af.addEventListener('change', sync); sync();
  }

  /* Pre-select a service in the enquiry form from card links */
  $$('[data-preselect]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var sel = $('#enquire select[name=service]'); if (!sel) return;
      e.preventDefault(); sel.value = a.getAttribute('data-preselect');
      $('#enquire').scrollIntoView({ behavior: 'smooth' });
      var first = $('#enquire input[name=name]'); if (first) setTimeout(function () { first.focus(); }, 400);
    });
  });

  /* Show / hide password */
  d.addEventListener('click', function (e) {
    var t = e.target.closest('[data-pw-toggle]');
    if (!t) return;
    var inp = t.parentNode.querySelector('input');
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    t.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });

  /* Sponsored strips: dismiss for 3 days */
  $$('[data-promo-dismiss]').forEach(function (b) {
    var key = 'ngoh_promo_x_' + b.getAttribute('data-promo-dismiss');
    var strip = b.closest('.promo-strip');
    var until = +store.get(key, 0);
    if (until > Date.now()) { if (strip) strip.remove(); return; }
    b.addEventListener('click', function () { store.set(key, Date.now() + 3 * 864e5); if (strip) strip.remove(); });
  });

  /* Razorpay checkout */
  var payBtn = $('[data-razorpay]');
  if (payBtn) {
    payBtn.addEventListener('click', function () {
      var msg = $('[data-pay-msg]');
      if (typeof w.Razorpay !== 'function') { if (msg) { msg.className = 'form-msg is-err'; msg.textContent = 'Payment window could not load. Please disable ad-blockers for this page and retry.'; } return; }
      var ds = payBtn.dataset;
      var rzp = new w.Razorpay({
        key: ds.key, order_id: ds.order, amount: ds.amount, currency: ds.currency || 'INR', name: ds.name, description: ds.desc, image: ds.logo,
        prefill: { name: ds.prefillName, email: ds.email, contact: ds.contact },
        theme: { color: '#560515' },
        handler: function (resp) {
          if (msg) { msg.className = 'form-msg'; msg.textContent = 'Verifying payment…'; }
          var fd = new FormData();
          fd.append('razorpay_order_id', resp.razorpay_order_id);
          fd.append('razorpay_payment_id', resp.razorpay_payment_id);
          fd.append('razorpay_signature', resp.razorpay_signature);
          fetch(ds.verify, { method: 'POST', body: fd, headers: { Accept: 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (j) { if (j.ok && j.redirect) w.location.href = j.redirect; else if (msg) { msg.className = 'form-msg is-err'; msg.textContent = j.message || 'Verification failed.'; } })
            .catch(function () { if (msg) { msg.className = 'form-msg is-err'; msg.textContent = 'Network error while verifying. If money was deducted, your alert will be activated automatically shortly.'; } });
        }
      });
      rzp.on('payment.failed', function (r) { if (msg) { msg.className = 'form-msg is-err'; msg.textContent = (r && r.error && r.error.description) || 'Payment failed. Please try again.'; } });
      rzp.open();
    });
  }
})();

/* Tag inputs: <input data-tags> becomes chips; the original input keeps a comma-separated value for the form. */
(function () {
  function initTags(root) {
    (root || document).querySelectorAll('input[data-tags]:not([data-tags-ready])').forEach(function (src) {
      src.setAttribute('data-tags-ready', '1');
      var max = 10, tags = [];
      var box = document.createElement('div'); box.className = 'tag-input';
      var entry = document.createElement('input'); entry.type = 'text'; entry.className = 'tag-input__entry';
      entry.placeholder = src.placeholder || 'Type and press Enter'; entry.setAttribute('aria-label', (src.labels && src.labels[0] ? src.labels[0].textContent : 'Add item'));
      if (src.getAttribute('list')) entry.setAttribute('list', src.getAttribute('list'));
      if (src.id) { entry.id = src.id; src.id = src.id + '-value'; }
      src.type = 'hidden'; src.removeAttribute('list');
      src.parentNode.insertBefore(box, src); box.appendChild(entry);
      function sync() { src.value = tags.join(', '); entry.placeholder = tags.length ? '' : (src.placeholder || ''); }
      function render() {
        box.querySelectorAll('.tag-chip').forEach(function (c) { c.remove(); });
        tags.forEach(function (t, i) {
          var c = document.createElement('span'); c.className = 'tag-chip'; c.textContent = t;
          var x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', 'Remove ' + t); x.textContent = '×';
          x.addEventListener('click', function () { tags.splice(i, 1); render(); entry.focus(); });
          c.appendChild(x); box.insertBefore(c, entry);
        });
        sync();
      }
      function add(v) {
        String(v).split(/[,;\n]+/).forEach(function (p) {
          p = p.replace(/\s+/g, ' ').trim().slice(0, 60);
          if (p.length >= 2 && tags.length < max && !tags.some(function (t) { return t.toLowerCase() === p.toLowerCase(); })) tags.push(p);
        });
        render();
      }
      add(src.value || '');
      entry.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ',' || e.key === ';') { if (entry.value.trim()) { e.preventDefault(); add(entry.value); entry.value = ''; } else if (e.key !== 'Enter') e.preventDefault(); }
        else if (e.key === 'Backspace' && !entry.value && tags.length) { tags.pop(); render(); }
      });
      entry.addEventListener('change', function () { if (entry.value.trim() && entry.getAttribute('list')) { add(entry.value); entry.value = ''; } });
      entry.addEventListener('blur', function () { if (entry.value.trim()) { add(entry.value); entry.value = ''; } });
      entry.addEventListener('input', function () { if (/[,;\n]/.test(entry.value)) { var parts = entry.value.split(/[,;\n]/); var rest = parts.pop(); add(parts.join(',')); entry.value = rest.trimStart(); } });
      box.addEventListener('click', function (e) { if (e.target === box) entry.focus(); });
      if (src.form) src.form.addEventListener('submit', function () { if (entry.value.trim()) { add(entry.value); entry.value = ''; } }, true);
    });
  }
  if (document.readyState !== 'loading') initTags(); else document.addEventListener('DOMContentLoaded', function () { initTags(); });
  document.addEventListener('toggle', function (e) { if (e.target && e.target.tagName === 'DETAILS') initTags(e.target); }, true);
})();

/* Profile form: repeatable sections (employment, education, languages…) */
(function () {
  var form = document.querySelector('[data-profile-form]');
  if (!form) return;
  function renumber(list) {
    var sec = list.getAttribute('data-section');
    Array.prototype.forEach.call(list.querySelectorAll('[data-row]'), function (row, i) {
      Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (el) {
        el.name = el.name.replace(new RegExp('^' + sec + '\\[\\d+\\]'), sec + '[' + i + ']');
      });
      Array.prototype.forEach.call(row.querySelectorAll('[id]'), function (el) {
        var old = el.id, nid = old.replace(/-\d+-/, '-' + i + '-');
        if (old === nid) return;
        var lab = row.querySelector('label[for="' + old + '"]');
        el.id = nid; if (lab) lab.htmlFor = nid;
      });
    });
    var btn = form.querySelector('[data-add-row="' + sec + '"]');
    if (btn) btn.hidden = list.querySelectorAll('[data-row]').length >= +(list.getAttribute('data-max') || 10);
  }
  function syncCurrent(row) {
    var cur = row.querySelector('[data-current]'), end = row.querySelector('[data-end]');
    if (cur && end) { end.disabled = cur.checked; end.closest('.field').style.opacity = cur.checked ? '.45' : ''; }
  }
  form.addEventListener('click', function (e) {
    var addBtn = e.target.closest('[data-add-row]');
    if (addBtn) {
      var sec = addBtn.getAttribute('data-add-row');
      var list = form.querySelector('.pf-list[data-section="' + sec + '"]'), tpl = form.querySelector('template[data-template="' + sec + '"]');
      if (!list || !tpl) return;
      list.appendChild(tpl.content.cloneNode(true));
      renumber(list);
      var rows = list.querySelectorAll('[data-row]'), first = rows[rows.length - 1].querySelector('input,select,textarea');
      if (first) first.focus();
      return;
    }
    var rm = e.target.closest('[data-remove-row]');
    if (rm) {
      var row = rm.closest('[data-row]'), l = row.parentNode;
      row.parentNode.removeChild(row);
      renumber(l);
      var next = l.parentNode.querySelector('[data-add-row="' + l.getAttribute('data-section') + '"]');
      if (next) next.focus();
    }
  });
  form.addEventListener('change', function (e) { if (e.target.matches('[data-current]')) syncCurrent(e.target.closest('[data-row]')); });
  Array.prototype.forEach.call(form.querySelectorAll('.pf-list'), function (l) {
    renumber(l);
    Array.prototype.forEach.call(l.querySelectorAll('[data-row]'), syncCurrent);
  });
})();

/* "Save as PDF / print" on the CV page */
(function () {
  var b = document.querySelector('[data-print]');
  if (b) b.addEventListener('click', function () { window.print(); });
})();

/* Home search tabs: Jobs, Internships, Fellowships, Scholarships, Grants, Tenders, Events */
(function () {
  var list = document.querySelector('[data-search-tabs]');
  var f = document.getElementById('home-search');
  if (!list || !f) return;
  var tabs = Array.prototype.slice.call(list.querySelectorAll('[role=tab]'));
  function pick(t, focus) {
    var key = t.getAttribute('data-tab');
    tabs.forEach(function (x) { var on = x === t; x.setAttribute('aria-selected', on ? 'true' : 'false'); x.tabIndex = on ? 0 : -1; });
    f.action = t.getAttribute('data-action');
    f.setAttribute('data-tab-now', key);
    f.setAttribute('aria-labelledby', t.id);
    var q = f.querySelector('input[name=q]');
    q.placeholder = t.getAttribute('data-ph');
    var ql = f.querySelector('[data-q-label]'); if (ql) ql.textContent = t.getAttribute('data-ph');
    q.setAttribute('data-suggest', key === 'jobs' || key === 'intern' ? 'keyword' : 'off');
    f.querySelector('[data-btn-label]').textContent = t.getAttribute('data-btn');
    Array.prototype.forEach.call(f.querySelectorAll('[data-for]'), function (el) {
      var show = (' ' + el.getAttribute('data-for') + ' ').indexOf(' ' + key + ' ') >= 0;
      if (el.type !== 'hidden') el.hidden = !show;
      var fields = el.matches('input,select') ? [el] : Array.prototype.slice.call(el.querySelectorAll('input,select'));
      fields.forEach(function (x) { x.disabled = !show; });
    });
    if (focus) t.focus();
  }
  list.addEventListener('click', function (e) {
    var t = e.target.closest('[role=tab]'); if (!t || e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault(); pick(t, false);
    f.querySelector('input[name=q]').focus({ preventScroll: true });
  });
  list.addEventListener('keydown', function (e) {
    var i = tabs.indexOf(document.activeElement); if (i < 0) return;
    var n = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? tabs.length - 1 : null;
    if (n === null) return;
    e.preventDefault(); pick(tabs[(n + tabs.length) % tabs.length], true);
  });
})();

/* Home search: leave out filters that were not chosen, so the jobs URL stays clean */
(function () {
  var f = document.querySelector('.hero--home form[data-search]');
  if (!f) return;
  f.addEventListener('submit', function () {
    Array.prototype.forEach.call(f.querySelectorAll('select,input[name=q],input[name=location]'), function (el) { if (!el.value && !el.disabled) { el.disabled = true; el.setAttribute('data-was-empty', ''); } });
    setTimeout(function () { Array.prototype.forEach.call(f.querySelectorAll('[data-was-empty]'), function (el) { el.disabled = false; el.removeAttribute('data-was-empty'); }); }, 0);
  });
})();

/* Sponsored banner carousel: slides every 7 s, pauses on hover, focus, the pause button or reduced-motion */
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('[data-carousel]'), function (car) {
    var small = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
    Array.prototype.forEach.call(car.querySelectorAll('.banner-car__slide'), function (s, k) {
      if (s.classList.contains(small ? 'only-desktop' : 'only-mobile')) { var d = car.querySelector('[data-car-dot="' + k + '"]'); s.parentNode.removeChild(s); if (d) d.parentNode.removeChild(d); }
    });
    Array.prototype.forEach.call(car.querySelectorAll('[data-car-dot]'), function (d, k) { d.setAttribute('data-car-dot', k); });
    var first = car.querySelector('.banner-car__slide'); if (first) first.hidden = false;
    var slides = car.querySelectorAll('.banner-car__slide'), dots = car.querySelectorAll('[data-car-dot]'), pauseBtn = car.querySelector('[data-car-pause]');
    if (slides.length < 2) { var nav = car.querySelector('.banner-car__nav'); if (nav) nav.hidden = true; }
    if (slides.length < 2) return;
    var i = 0, timer = null, userPaused = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches, hover = false;
    function show(n) {
      i = (n + slides.length) % slides.length;
      Array.prototype.forEach.call(slides, function (s, k) { s.hidden = k !== i; });
      Array.prototype.forEach.call(dots, function (d, k) { if (k === i) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    }
    function tick() { clearInterval(timer); timer = null; if (!userPaused && !hover && !document.hidden) timer = setInterval(function () { show(i + 1); }, 7000); }
    function setPaused(p) {
      userPaused = p;
      if (pauseBtn) { pauseBtn.setAttribute('aria-label', p ? 'Play banners' : 'Pause banners'); pauseBtn.innerHTML = '<svg class="i" aria-hidden="true" focusable="false"><use href="#i-' + (p ? 'play' : 'pause') + '"></use></svg>'; }
      tick();
    }
    car.addEventListener('click', function (e) {
      var t = e.target.closest('button'); if (!t) return;
      if (t.hasAttribute('data-car-next')) show(i + 1);
      else if (t.hasAttribute('data-car-prev')) show(i - 1);
      else if (t.hasAttribute('data-car-dot')) show(+t.getAttribute('data-car-dot'));
      else if (t.hasAttribute('data-car-pause')) { setPaused(!userPaused); return; }
      tick();
    });
    car.addEventListener('mouseenter', function () { hover = true; tick(); });
    car.addEventListener('mouseleave', function () { hover = false; tick(); });
    car.addEventListener('focusin', function () { hover = true; tick(); });
    car.addEventListener('focusout', function () { hover = false; tick(); });
    document.addEventListener('visibilitychange', tick);
    setPaused(userPaused);
  });
})();
