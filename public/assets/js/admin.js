/* NGO Hiring admin — vanilla JS, CSP-safe (no inline handlers) */
(function () {
  'use strict';
  var d = document;
  var ADMIN = d.body.getAttribute('data-admin') || '/adminhiring';
  var CSRF = (d.querySelector('meta[name="csrf-token"]') || {}).content || '';
  function $(s, c) { return (c || d).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  /* Sidebar (mobile) */
  var side = $('#side');
  $$('[data-side-toggle]').forEach(function (b) { b.addEventListener('click', function (e) { e.stopPropagation(); side.classList.toggle('is-open'); }); });
  d.addEventListener('click', function (e) { if (side && side.classList.contains('is-open') && !side.contains(e.target)) side.classList.remove('is-open'); });

  /* Flash dismiss + auto-hide successes */
  $$('.flash [data-close]').forEach(function (b) { b.addEventListener('click', function () { b.parentNode.remove(); }); });
  $$('.flash--success').forEach(function (f) { setTimeout(function () { f.style.transition = 'opacity .4s'; f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 400); }, 6000); });

  /* Close user menu on outside click */
  d.addEventListener('click', function (e) { $$('details.usr[open]').forEach(function (m) { if (!m.contains(e.target)) m.removeAttribute('open'); }); });

  /* Confirmations: on forms and on submit buttons */
  d.addEventListener('submit', function (e) {
    var f = e.target, btn = e.submitter;
    var msg = (btn && btn.getAttribute('data-confirm')) || f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    if (f.hasAttribute('data-bulk')) {
      if (![].filter.call(f.elements, function (x) { return x.name === 'ids[]' && x.checked; }).length) { e.preventDefault(); alert('Select at least one item first.'); return; }
      var sel = $('select[name="action"]', f);
      if (sel && sel.value === 'delete' && !window.confirm('Permanently delete the selected items? This cannot be undone.')) { e.preventDefault(); return; }
    }
    syncEditors(f);
    f.__submitting = true;
    var busy = f.getAttribute('data-busy');
    var b = btn || $('button[type="submit"]', f);
    if (busy || (btn && btn.hasAttribute('data-busy-btn'))) {
      if (b) { b.disabled = true; b.dataset.label = b.innerHTML; b.innerHTML = '⏳ ' + esc(busy || 'Working…'); }
      // keep button value when disabled
      if (btn && btn.name) { var h = d.createElement('input'); h.type = 'hidden'; h.name = btn.name; h.value = btn.value; f.appendChild(h); }
    }
  }, true);

  /* Select all */
  $$('[data-check-all]').forEach(function (c) {
    c.addEventListener('change', function () { var t = c.closest('table'); $$('tbody input[type="checkbox"]', t).forEach(function (x) { x.checked = c.checked; }); });
  });

  /* Unsaved changes warning */
  $$('form[data-dirty]').forEach(function (f) {
    var dirty = false;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('change', function () { dirty = true; });
    window.addEventListener('beforeunload', function (e) { if (dirty && !f.__submitting) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* Character counters for maxlength fields in SEO boxes */
  $$('input[maxlength][name^="seo_"], textarea[maxlength][name^="seo_"]').forEach(function (el) {
    var limit = /title|h1/.test(el.name) ? 60 : 155;
    var c = d.createElement('div'); c.className = 'counter'; el.parentNode.appendChild(c);
    function upd() { var n = el.value.length; c.textContent = n + ' / ~' + limit + ' recommended'; c.classList.toggle('over', n > limit); }
    el.addEventListener('input', upd); upd();
  });

  /* Search-result preview on job form */
  var snip = $('[data-snippet]');
  if (snip) {
    var t = $('[data-snippet-title]'), ds = $('[data-snippet-desc]');
    var ft = $('#f-title'), fs = $('#f-seo-title'), fo = $('#f-org_name'), fd = $('#f-seo-description'), fsum = $('#f-summary');
    var upd = function () {
      t.textContent = (fs && fs.value) || ((ft ? ft.value : 'Job title') + ' at ' + (fo ? fo.value : ''));
      ds.textContent = ((fd && fd.value) || (fsum && fsum.value) || ds.textContent).slice(0, 160);
    };
    [ft, fs, fo, fd, fsum].forEach(function (el) { if (el) el.addEventListener('input', upd); });
  }

  /* SEO editor: live Google preview + focus keyword check */
  var serp = $('[data-serp]');
  if (serp) {
    var st = $('[data-serp-title]'), sd = $('[data-serp-desc]'), fc = $('[data-focus-check]');
    var it = $('#f-seo-title'), idsc = $('#f-seo-description'), ih = $('#f-seo-h1'), ik = $('#f-focus-keyword');
    var brand = serp.getAttribute('data-brand') || '';
    var sync = function () {
      var t = (it.value.trim() || serp.getAttribute('data-auto-title') || '');
      if (it.value.trim() && t.indexOf(brand) === -1 && (t + ' | ' + brand).length <= 65) { t += ' | ' + brand; }
      st.textContent = t.length > 65 ? t.slice(0, 62) + '…' : t;
      var dsc = (idsc.value.trim() || serp.getAttribute('data-auto-desc') || '');
      sd.textContent = dsc.length > 160 ? dsc.slice(0, 157) + '…' : dsc;
      var k = ik.value.trim().toLowerCase();
      if (!k) { fc.textContent = ''; return; }
      var has = function (s) { return (s || '').toLowerCase().indexOf(k) !== -1; };
      var h1 = ih.value.trim() || ih.getAttribute('placeholder');
      fc.innerHTML = ['Title', 'Description', 'H1'].map(function (n, i) {
        var ok = has([t, dsc, h1][i]); return '<span class="tag ' + (ok ? 'tag--green' : 'tag--red') + '">' + (ok ? '✓ ' : '✗ ') + n + '</span>';
      }).join(' ') + ' <span class="hint">contains the focus keyword</span>';
    };
    [it, idsc, ih, ik].forEach(function (el) { if (el) el.addEventListener('input', sync); });
    sync();
  }

  /* Source form: config example */
  var method = $('[data-method]');
  if (method) {
    var out = $('[data-example-out]');
    method.addEventListener('change', function () { out.textContent = method.options[method.selectedIndex].getAttribute('data-example') || '{}'; });
    var use = $('[data-use-example]');
    if (use) use.addEventListener('click', function () { var cfg = $('#f-config'); if (!cfg.value.trim() || cfg.value.trim() === '{}' || confirm('Replace the current configuration with the example?')) cfg.value = out.textContent; });
  }

  /* Password generator */
  $$('[data-gen-password]').forEach(function (b) {
    b.addEventListener('click', function () {
      var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#%';
      var arr = new Uint32Array(16); crypto.getRandomValues(arr);
      var p = ''; for (var i = 0; i < arr.length; i++) p += chars[arr[i] % chars.length];
      if (!/\d/.test(p)) p += '7';
      $(b.getAttribute('data-gen-password')).value = p;
    });
  });

  /* Copy to clipboard */
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      navigator.clipboard.writeText(b.getAttribute('data-copy')).then(function () { var o = b.textContent; b.textContent = 'Copied ✓'; setTimeout(function () { b.textContent = o; }, 1500); });
    });
  });

  /* ---------- Rich text editor ---------- */
  function syncEditors(scope) {
    $$('.editor', scope).forEach(function (ed) {
      var area = $('.editor__area', ed), src = $('.editor__src', ed);
      if (!ed.classList.contains('is-source')) src.value = area.innerHTML.trim() === '<br>' ? '' : area.innerHTML;
    });
  }
  $$('.editor').forEach(function (ed) {
    var area = $('.editor__area', ed), src = $('.editor__src', ed);
    area.addEventListener('paste', function (e) {
      // Paste as clean HTML: keep structure, drop styles/classes/scripts
      var html = (e.clipboardData || window.clipboardData).getData('text/html');
      var text = (e.clipboardData || window.clipboardData).getData('text/plain');
      e.preventDefault();
      if (html) {
        var tmp = d.createElement('div'); tmp.innerHTML = html;
        $$('script,style,meta,link,iframe,object,embed,form,input,button,svg', tmp).forEach(function (n) { n.remove(); });
        $$('*', tmp).forEach(function (n) {
          Array.prototype.slice.call(n.attributes).forEach(function (a) { if (['href', 'src', 'alt', 'colspan', 'rowspan'].indexOf(a.name) < 0) n.removeAttribute(a.name); });
          if (/^(SPAN|FONT|O:P)$/i.test(n.tagName)) n.replaceWith.apply(n, Array.prototype.slice.call(n.childNodes));
        });
        d.execCommand('insertHTML', false, tmp.innerHTML);
      } else {
        d.execCommand('insertHTML', false, esc(text).replace(/\n{2,}/g, '</p><p>').replace(/\n/g, '<br>'));
      }
    });
    $$('[data-cmd]', ed).forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () {
        var cmd = b.getAttribute('data-cmd'), val = b.getAttribute('data-val');
        if (cmd === 'source') {
          if (ed.classList.toggle('is-source')) { src.value = area.innerHTML; area.hidden = true; src.hidden = false; src.focus(); }
          else { area.innerHTML = src.value; area.hidden = false; src.hidden = true; }
          b.classList.toggle('is-on', ed.classList.contains('is-source'));
          return;
        }
        if (ed.classList.contains('is-source')) return;
        area.focus();
        if (cmd === 'createLink') {
          var url = prompt('Link URL (https://…)'); if (!url) return;
          if (!/^(https?:|mailto:|tel:|\/)/i.test(url)) url = 'https://' + url;
          d.execCommand('createLink', false, url);
        } else if (cmd === 'image') {
          openPicker(function (u, alt) { area.focus(); d.execCommand('insertHTML', false, '<img src="' + esc(u) + '" alt="' + esc(alt || '') + '">'); });
        } else if (cmd === 'formatBlock') {
          d.execCommand('formatBlock', false, val);
        } else {
          d.execCommand(cmd, false, val || null);
        }
      });
    });
  });

  /* ---------- Media picker ---------- */
  var modal = $('#media-modal'), pickCb = null;
  function loadMedia() {
    var grid = $('[data-media-grid]', modal);
    fetch(ADMIN + '/media?json=1', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        grid.innerHTML = j.items.length ? '' : '<p class="muted">No images yet — upload one above.</p>';
        j.items.forEach(function (m) {
          var b = d.createElement('button'); b.type = 'button'; b.title = m.alt || '';
          b.innerHTML = '<img src="' + esc(m.url) + '" alt="' + esc(m.alt || '') + '" loading="lazy">';
          b.addEventListener('click', function () { close(); if (pickCb) pickCb(m.url, m.alt); });
          grid.appendChild(b);
        });
      }).catch(function () { grid.innerHTML = '<p class="bad">Could not load the media library.</p>'; });
  }
  function openPicker(cb) { if (!modal) return; pickCb = cb; modal.hidden = false; loadMedia(); }
  function close() { modal.hidden = true; }
  if (modal) {
    $$('[data-modal-close]', modal).forEach(function (b) { b.addEventListener('click', close); });
    modal.addEventListener('click', function (e) { if (e.target === modal) close(); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
    var up = $('[data-media-upload]', modal);
    up.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(up); fd.append('_csrf', CSRF);
      var b = $('button', up); b.disabled = true;
      fetch(ADMIN + '/media/upload', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-Token': CSRF } })
        .then(function (r) { return r.json(); })
        .then(function (j) { b.disabled = false; if (j.ok) { up.reset(); close(); if (pickCb) pickCb(j.url, j.alt); } else alert(j.message || 'Upload failed'); })
        .catch(function () { b.disabled = false; alert('Upload failed'); });
    });
  }
  window.NGOAdmin = { pick: openPicker, csrf: CSRF };
  $$('[data-pick-image]').forEach(function (b) {
    b.addEventListener('click', function () { var input = $(b.getAttribute('data-pick-image')); openPicker(function (u) { input.value = u; input.dispatchEvent(new Event('input', { bubbles: true })); }); });
  });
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

/* Block builder for newsletters and pages: sections with fields, reorder, live preview. */
(function () {
  'use strict';
  var d = document, root = d.querySelector('[data-blocks]');
  if (!root) return;
  var ctx = root.getAttribute('data-blocks'), RO = root.hasAttribute('data-readonly');
  var src = root.querySelector('[data-blocks-src]'), list = root.querySelector('[data-blocks-list]');
  var form = root.closest('form'), A = window.NGOAdmin || {};
  var cats = JSON.parse(root.getAttribute('data-cats') || '[]'), jtypes = JSON.parse(root.getAttribute('data-jtypes') || '{}');
  var blocks; try { blocks = JSON.parse(src.value || '[]'); } catch (e) { blocks = []; }
  if (!Array.isArray(blocks)) blocks = [];
  var open = -1, dragFrom = -1;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function txt(h) { var t = d.createElement('div'); t.innerHTML = h || ''; return (t.textContent || '').replace(/\s+/g, ' ').trim(); }
  var col = function () { return { img: '', title: '', html: '<p>Write something…</p>', btn: '', url: '' }; };
  var DEF = {
    heading: function () { return { text: 'Weekly update', kicker: '', size: 'lg', align: 'left' }; },
    text: function () { return { html: '<p>Write your message here…</p>', align: 'left' }; },
    image: function () { return { src: '', alt: '', link: '', caption: '', width: 100, align: 'center' }; },
    button: function () { return { label: 'Browse all jobs', url: '/jobs', style: 'primary', align: 'center' }; },
    columns: function () { return { cols: [col(), col()] }; },
    jobs: function () { return { title: 'Latest opportunities', count: 7, days: 7, jtype: '', category: '', remote: 0, featured: 0, more: 'See all opportunities' }; },
    media: function () { return { kicker: 'Latest podcast', title: 'Episode title', text: '', img: '', url: '', btn: 'Listen now' }; },
    quote: function () { return { text: 'A short quote or testimonial.', author: '' }; },
    divider: function () { return {}; },
    spacer: function () { return { height: 24 }; },
    html: function () { return { code: '' }; }
  };
  var META = {
    heading: ['Heading', 'H', 'Title or section heading'], text: ['Text', '¶', 'Paragraphs, links and lists'], image: ['Image', '▣', 'Picture from the media library'],
    button: ['Button', '⬭', 'Call to action with a link'], columns: ['Columns', '▥', '2–4 columns with image, text and link'],
    jobs: ['Latest opportunities', 'AUTO', 'Newest jobs, filled automatically'], media: ['Podcast / video', '▶', 'Featured episode, video or article'],
    quote: ['Quote', '❝', 'Testimonial or highlight'], divider: ['Divider', '—', 'Thin line'], spacer: ['Spacer', '↕', 'Empty space'], html: ['Custom code', '</>', 'Your own HTML / embed code']
  };
  var AL = [['left', 'Left'], ['center', 'Centre'], ['right', 'Right']];
  var F = {
    heading: [['kicker', 'Small label above (optional)', 'text'], ['text', 'Heading', 'text'], ['size', 'Size', 'select', [['xl', 'Extra large'], ['lg', 'Large'], ['md', 'Medium']]], ['align', 'Alignment', 'select', AL]],
    text: [['html', 'Text', 'rich'], ['align', 'Alignment', 'select', AL]],
    image: [['src', 'Image', 'image'], ['alt', 'Alt text (describe the image)', 'text'], ['link', 'Link when clicked (optional)', 'text'], ['caption', 'Caption (optional)', 'text'],
      ['width', 'Width', 'select', [[100, 'Full width'], [75, '75%'], [50, 'Half'], [33, 'One third']]], ['align', 'Alignment', 'select', AL]],
    button: [['label', 'Button text', 'text'], ['url', 'Link (https://… or /jobs)', 'text'], ['style', 'Style', 'select', [['primary', 'Maroon'], ['accent', 'Orange'], ['outline', 'Outline'], ['whatsapp', 'WhatsApp green']]],
      ['align', 'Alignment', 'select', AL.concat([['full', 'Full width']])]],
    jobs: [['title', 'Section label', 'text'], ['count', 'How many', 'select', [[3, 'Top 3'], [5, 'Top 5'], [7, 'Top 7'], [10, 'Top 10'], [15, 'Top 15'], [20, 'Top 20']]],
      ['days', 'Posted in the last', 'select', [[3, '3 days'], [7, '7 days'], [14, '14 days'], [30, '30 days'], [60, '60 days']]],
      ['jtype', 'Type', 'select', [['', 'All types']].concat(Object.keys(jtypes).map(function (k) { return [k, jtypes[k]]; }))],
      ['category', 'Cause area', 'select', [['', 'All cause areas']].concat(cats)], ['remote', 'Remote only', 'check'], ['featured', 'Featured only', 'check'], ['more', 'Link text below the list', 'text']],
    media: [['kicker', 'Label', 'text'], ['title', 'Title', 'text'], ['text', 'Short description', 'area'], ['img', 'Thumbnail', 'image'], ['url', 'Link (YouTube, Spotify, article…)', 'text'], ['btn', 'Button text', 'text']],
    quote: [['text', 'Quote', 'area'], ['author', 'Name / role', 'text']],
    divider: [],
    spacer: [['height', 'Height', 'select', [[8, 'XS'], [16, 'Small'], [24, 'Medium'], [40, 'Large'], [64, 'XL']]]],
    html: [['code', 'HTML / embed code', 'code']]
  };
  function summary(b) {
    switch (b.type) {
      case 'heading': return b.text;
      case 'text': return txt(b.html).slice(0, 90);
      case 'image': return b.alt || (b.src ? b.src.split('/').pop() : 'No image chosen');
      case 'button': return b.label + (b.url ? ' → ' + b.url : '');
      case 'columns': return b.cols.length + ' columns';
      case 'jobs': return 'Top ' + b.count + ' · last ' + b.days + ' days · ' + (jtypes[b.jtype] || 'All types') + (b.category ? ' · ' + b.category : '') + (+b.remote ? ' · remote' : '');
      case 'media': return b.title;
      case 'quote': return b.text.slice(0, 80);
      case 'spacer': return b.height + 'px';
      case 'html': return b.code ? txt(b.code).slice(0, 60) || 'Custom code' : 'Empty';
    }
    return '';
  }
  function rich(value, onChange) {
    var w = d.createElement('div'); w.className = 'bb-rich';
    w.innerHTML = '<div class="bb-rich__bar"><button type="button" data-c="bold"><b>B</b></button><button type="button" data-c="italic"><i>I</i></button>' +
      '<button type="button" data-c="h3">H</button><button type="button" data-c="insertUnorderedList">• List</button><button type="button" data-c="insertOrderedList">1. List</button>' +
      '<button type="button" data-c="link">Link</button><button type="button" data-c="unlink">Unlink</button><button type="button" data-c="removeFormat">Clear</button></div>' +
      '<div class="bb-rich__area" contenteditable="' + (RO ? 'false' : 'true') + '"></div>';
    var area = w.querySelector('.bb-rich__area'); area.innerHTML = value || '';
    area.addEventListener('input', function () { onChange(area.innerHTML); });
    area.addEventListener('paste', function (e) {
      e.preventDefault();
      var t = (e.clipboardData || window.clipboardData).getData('text/plain');
      d.execCommand('insertHTML', false, esc(t).replace(/\n{2,}/g, '</p><p>').replace(/\n/g, '<br>'));
    });
    w.querySelectorAll('[data-c]').forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function () {
        if (RO) return;
        var c = b.getAttribute('data-c'); area.focus();
        if (c === 'link') { var u = prompt('Link URL (https://…)'); if (!u) return; if (!/^(https?:|mailto:|tel:|\/)/i.test(u)) u = 'https://' + u; d.execCommand('createLink', false, u); }
        else if (c === 'h3') d.execCommand('formatBlock', false, 'h3');
        else d.execCommand(c, false, null);
        onChange(area.innerHTML);
      });
    });
    return w;
  }
  function field(obj, f, onChange) {
    var key = f[0], label = f[1], kind = f[2], opts = f[3] || [], v = obj[key];
    var wrap = d.createElement('div'); wrap.className = 'bb-f bb-f--' + kind;
    var id = 'bb' + Math.random().toString(36).slice(2, 9);
    function set(val) { obj[key] = val; onChange(); }
    if (kind === 'check') {
      wrap.innerHTML = '<label class="chk"><input type="checkbox" id="' + id + '"' + (+v ? ' checked' : '') + '> ' + esc(label) + '</label>';
      wrap.querySelector('input').addEventListener('change', function (e) { set(e.target.checked ? 1 : 0); });
      return wrap;
    }
    wrap.innerHTML = '<label for="' + id + '">' + esc(label) + '</label>';
    var el;
    if (kind === 'rich') { wrap.appendChild(rich(v, function (h) { obj[key] = h; onChange(); })); return wrap; }
    if (kind === 'select') {
      el = d.createElement('select'); el.className = 'in';
      opts.forEach(function (o) { var op = d.createElement('option'); op.value = o[0]; op.textContent = o[1]; if (String(o[0]) === String(v)) op.selected = true; el.appendChild(op); });
      el.addEventListener('change', function () { set(isNaN(+el.value) || el.value === '' ? el.value : +el.value); });
    } else if (kind === 'area' || kind === 'code') {
      el = d.createElement('textarea'); el.className = 'in' + (kind === 'code' ? ' mono' : ''); el.rows = kind === 'code' ? 8 : 3; el.value = v || '';
      if (kind === 'code') el.placeholder = '<iframe src="https://www.youtube.com/embed/…"></iframe>';
      el.addEventListener('input', function () { set(el.value); });
    } else {
      el = d.createElement('input'); el.className = 'in'; el.type = 'text'; el.value = v == null ? '' : v;
      el.addEventListener('input', function () { set(el.value); });
    }
    el.id = id; if (RO) el.disabled = true;
    if (kind === 'image') {
      var row = d.createElement('div'); row.className = 'bb-img';
      var th = d.createElement('img'); th.alt = ''; th.hidden = !v; if (v) th.src = v;
      var btn = d.createElement('button'); btn.type = 'button'; btn.className = 'btn btn--sm'; btn.textContent = 'Choose / upload';
      btn.disabled = RO || !A.pick;
      btn.addEventListener('click', function () { A.pick(function (u, alt) { el.value = u; th.src = u; th.hidden = false; obj[key] = u; if (alt && 'alt' in obj && !obj.alt) obj.alt = alt; onChange(); }); });
      el.placeholder = 'https://… or choose from the library';
      el.addEventListener('input', function () { th.src = el.value; th.hidden = !el.value; });
      row.appendChild(th); row.appendChild(el); row.appendChild(btn); wrap.appendChild(row);
      return wrap;
    }
    wrap.appendChild(el);
    return wrap;
  }
  function body(b, i, sumEl) {
    var bd = d.createElement('div'); bd.className = 'bb-item__body';
    var changed = function () { sumEl.textContent = summary(b); sync(); };
    if (b.type === 'columns') {
      var cnt = field(b, ['_n', 'Columns', 'select', [[2, '2 columns'], [3, '3 columns'], [4, '4 columns']]], function () {});
      cnt.querySelector('select').value = b.cols.length;
      cnt.querySelector('select').addEventListener('change', function (e) {
        var n = +e.target.value; while (b.cols.length < n) b.cols.push(col()); b.cols.length = n; delete b._n; sync(); render();
      });
      bd.appendChild(cnt);
      var grid = d.createElement('div'); grid.className = 'bb-cols';
      b.cols.forEach(function (c, k) {
        var box = d.createElement('div'); box.className = 'bb-col'; box.innerHTML = '<strong>Column ' + (k + 1) + '</strong>';
        [['img', 'Image (optional)', 'image'], ['title', 'Title', 'text'], ['html', 'Text', 'rich'], ['btn', 'Link text (optional)', 'text'], ['url', 'Link URL', 'text']].forEach(function (f) { box.appendChild(field(c, f, changed)); });
        grid.appendChild(box);
      });
      bd.appendChild(grid);
    } else {
      (F[b.type] || []).forEach(function (f) { bd.appendChild(field(b, f, changed)); });
      if (b.type === 'jobs') { var n = d.createElement('p'); n.className = 'hint'; n.textContent = 'Filled automatically with the newest published listings each time it is sent or viewed.'; bd.appendChild(n); }
      if (b.type === 'divider') { var m = d.createElement('p'); m.className = 'hint'; m.textContent = 'A thin line between sections. Nothing to set.'; bd.appendChild(m); }
    }
    return bd;
  }
  function render() {
    list.innerHTML = '';
    if (!blocks.length) list.innerHTML = '<p class="muted bb-empty">No sections yet. Use “+ Add a section”.</p>';
    blocks.forEach(function (b, i) {
      var it = d.createElement('div'); it.className = 'bb-item' + (i === open ? ' is-open' : ''); it.setAttribute('data-i', i);
      var m = META[b.type] || [b.type, '?', ''];
      it.innerHTML = '<div class="bb-item__head">' + (RO ? '' : '<span class="bb-grip" draggable="true" title="Drag to reorder">⋮⋮</span>') +
        '<span class="bb-ico' + (b.type === 'jobs' ? ' bb-ico--auto' : '') + '">' + esc(m[1]) + '</span><button type="button" class="bb-item__t" data-act="toggle"><b>' + esc(m[0]) + '</b><small></small></button>' +
        (RO ? '' : '<span class="bb-acts"><button type="button" data-act="up" title="Move up" aria-label="Move up">↑</button><button type="button" data-act="down" title="Move down" aria-label="Move down">↓</button>' +
        '<button type="button" data-act="dup" title="Duplicate" aria-label="Duplicate">⧉</button><button type="button" data-act="del" title="Delete" aria-label="Delete" class="bad">✕</button></span>') + '</div>';
      var sum = it.querySelector('small'); sum.textContent = summary(b);
      if (i === open) it.appendChild(body(b, i, sum));
      list.appendChild(it);
    });
  }
  function sync() { src.value = JSON.stringify(blocks); if (form) form.dispatchEvent(new Event('input', { bubbles: true })); schedule(); }
  list.addEventListener('click', function (e) {
    var b = e.target.closest('[data-act]'); if (!b) return;
    var i = +b.closest('.bb-item').getAttribute('data-i'), act = b.getAttribute('data-act');
    if (act === 'toggle') { open = open === i ? -1 : i; render(); return; }
    if (act === 'up' && i > 0) { blocks.splice(i - 1, 0, blocks.splice(i, 1)[0]); open = open === i ? i - 1 : open; }
    else if (act === 'down' && i < blocks.length - 1) { blocks.splice(i + 1, 0, blocks.splice(i, 1)[0]); open = open === i ? i + 1 : open; }
    else if (act === 'dup') { blocks.splice(i + 1, 0, JSON.parse(JSON.stringify(blocks[i]))); open = i + 1; }
    else if (act === 'del') { if (!confirm('Delete this ' + (META[blocks[i].type] || ['section'])[0].toLowerCase() + ' section?')) return; blocks.splice(i, 1); open = -1; }
    else return;
    sync(); render();
  });
  list.addEventListener('dragstart', function (e) { var it = e.target.closest('.bb-item'); if (!it) return; dragFrom = +it.getAttribute('data-i'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(dragFrom)); it.classList.add('is-drag'); });
  list.addEventListener('dragover', function (e) { if (dragFrom < 0) return; e.preventDefault(); var it = e.target.closest('.bb-item'); list.querySelectorAll('.is-over').forEach(function (x) { x.classList.remove('is-over'); }); if (it) it.classList.add('is-over'); });
  list.addEventListener('drop', function (e) {
    e.preventDefault(); var it = e.target.closest('.bb-item'); if (!it || dragFrom < 0) return;
    var to = +it.getAttribute('data-i'); if (to !== dragFrom) { blocks.splice(to, 0, blocks.splice(dragFrom, 1)[0]); open = -1; sync(); }
    dragFrom = -1; render();
  });
  list.addEventListener('dragend', function () { dragFrom = -1; render(); });
  var addBtn = root.querySelector('[data-blocks-add]'), menu = root.querySelector('[data-blocks-menu]');
  if (addBtn && menu) {
    Object.keys(META).forEach(function (t) {
      var b = d.createElement('button'); b.type = 'button'; b.className = 'bb-menu__i';
      b.innerHTML = '<span class="bb-ico' + (t === 'jobs' ? ' bb-ico--auto' : '') + '">' + esc(META[t][1]) + '</span><span><b>' + esc(META[t][0]) + '</b><small>' + esc(META[t][2]) + '</small></span>';
      b.addEventListener('click', function () {
        var nb = DEF[t](); nb.type = t;
        var at = open >= 0 ? open + 1 : blocks.length; blocks.splice(at, 0, nb); open = at; menu.hidden = true; sync(); render();
        var el = list.querySelector('[data-i="' + at + '"]'); if (el) el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      });
      menu.appendChild(b);
    });
    addBtn.addEventListener('click', function () { menu.hidden = !menu.hidden; });
    d.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target) && e.target !== addBtn) menu.hidden = true; });
  }
  /* Sending mode radios */
  var modes = d.querySelectorAll('[data-mode]');
  function showMode() { modes.forEach(function (r) { var p = d.querySelector('[data-mode-panel="' + r.value + '"]'); if (p) p.hidden = !r.checked; }); }
  modes.forEach(function (r) { r.addEventListener('change', showMode); }); showMode();
  /* Live preview */
  var frame = d.querySelector('[data-preview-frame]'), url = root.getAttribute('data-preview-url'), timer = null, seq = 0;
  function preview() {
    if (!frame || !url || !form) return;
    var fd = new FormData(form), my = ++seq;
    fd.set('blocks', JSON.stringify(blocks));
    frame.parentNode.classList.add('is-loading');
    fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': A.csrf || '' } })
      .then(function (r) { return r.text(); })
      .then(function (h) {
        if (my !== seq) return;
        var y = 0; try { y = frame.contentWindow.scrollY; } catch (e) {}
        frame.onload = function () { try { frame.contentWindow.scrollTo(0, y); } catch (e) {} };
        frame.srcdoc = h; frame.parentNode.classList.remove('is-loading');
      })
      .catch(function () { frame.parentNode.classList.remove('is-loading'); });
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(preview, 700); }
  d.querySelectorAll('[data-pv]').forEach(function (b) {
    b.addEventListener('click', function () {
      d.querySelectorAll('[data-pv]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
      frame.parentNode.classList.toggle('is-mobile', b.getAttribute('data-pv') === 'mobile');
    });
  });
  var rf = d.querySelector('[data-pv-refresh]'); if (rf) rf.addEventListener('click', preview);
  if (form) form.addEventListener('input', function (e) { if (e.target.closest && !e.target.closest('[data-blocks]') && /^(subject|preheader|title)$/.test(e.target.name || '')) schedule(); });
  if (form) form.addEventListener('submit', function () { src.value = JSON.stringify(blocks); }, true);
  render(); preview();
})();
