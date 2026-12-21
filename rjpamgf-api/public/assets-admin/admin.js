// Administration RJPAMGF/ME - JavaScript écrit à la main, sans dépendance.
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function each(list, fn) { Array.prototype.forEach.call(list, fn); }
  function escapeRe(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
  function plural(n, word) { return n + ' ' + word + (n > 1 ? 's' : ''); }

  /* ---------- Thème clair / sombre ---------- */
  var root = document.documentElement;
  var themeKey = 'rjp-admin-theme';
  function syncThemeButtons() {
    var dark = root.getAttribute('data-theme') === 'dark';
    each(document.querySelectorAll('[data-theme-toggle]'), function (btn) {
      var label = dark ? 'Activer le mode clair' : 'Activer le mode sombre';
      btn.setAttribute('aria-label', label);
      btn.title = dark ? 'Mode clair' : 'Mode sombre';
    });
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-theme-toggle]')) return;
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem(themeKey, next); } catch (err) {}
    syncThemeButtons();
  });
  // Sans choix enregistré, suivre le réglage du système quand il change
  if (window.matchMedia) {
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    var onSystemChange = function (ev) {
      var saved = null;
      try { saved = localStorage.getItem(themeKey); } catch (err) {}
      if (saved !== 'light' && saved !== 'dark') {
        root.setAttribute('data-theme', ev.matches ? 'dark' : 'light');
        syncThemeButtons();
      }
    };
    if (mq.addEventListener) mq.addEventListener('change', onSystemChange);
  }
  syncThemeButtons();

  /* ---------- En-tête : ombre au défilement ---------- */
  var header = document.querySelector('[data-header]');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 4); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ---------- Menu latéral sur téléphone ---------- */
  var burger = document.querySelector('[data-toggle-sidebar]');
  var sidebar = document.getElementById('sidebar');
  var backdrop = document.querySelector('[data-backdrop]');
  function setSidebar(open) {
    if (!sidebar || !burger) return;
    sidebar.classList.toggle('is-open', open);
    if (backdrop) backdrop.classList.toggle('is-open', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      var first = sidebar.querySelector('a');
      if (first) first.focus();
    }
  }
  if (burger) burger.addEventListener('click', function () { setSidebar(!sidebar.classList.contains('is-open')); });
  if (backdrop) backdrop.addEventListener('click', function () { setSidebar(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
      setSidebar(false);
      burger.focus();
    }
  });

  /* ---------- Message de confirmation : disparaît après 5 secondes ---------- */
  each(document.querySelectorAll('[data-flash]'), function (flash) {
    function close() {
      if (reduceMotion) { flash.remove(); return; }
      flash.classList.add('is-leaving');
      setTimeout(function () { flash.remove(); }, 400);
    }
    var timer = setTimeout(close, 5000);
    var btn = flash.querySelector('[data-flash-close]');
    if (btn) btn.addEventListener('click', function () { clearTimeout(timer); close(); });
  });

  /* ---------- Confirmation avant suppression ---------- */
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  /* ---------- Listes déroulantes qui filtrent directement ---------- */
  document.addEventListener('change', function (e) {
    if (e.target.matches('[data-autosubmit]')) e.target.form.submit();
  });

  /* ---------- Modifications non enregistrées ---------- */
  var dirtyForms = [];
  function markDirty(form) {
    if (!form || !form.hasAttribute('data-dirty-watch') || form._dirty) return;
    form._dirty = true;
    dirtyForms.push(form);
    var bar = form.querySelector('[data-savebar]');
    if (bar) bar.classList.add('is-dirty');
  }
  document.addEventListener('input', function (e) { if (e.target.form) markDirty(e.target.form); });
  document.addEventListener('change', function (e) { if (e.target.form) markDirty(e.target.form); });
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    if (e.target.hasAttribute('data-dirty-watch')) {
      e.target._dirty = false;
      dirtyForms = dirtyForms.filter(function (f) { return f !== e.target; });
    }
  });
  window.addEventListener('beforeunload', function (e) {
    var pending = dirtyForms.some(function (f) { return f._dirty; });
    if (pending) {
      e.preventDefault();
      e.returnValue = '';
      return '';
    }
  });

  /* ---------- Bilingue : « Traduction à faire » ---------- */
  function syncTrans(trans) {
    var fr = trans.querySelector('[data-trans-fr] input, [data-trans-fr] textarea');
    var enCol = trans.querySelector('[data-trans-en]');
    var en = enCol && enCol.querySelector('input, textarea');
    if (!fr || !en) return;
    enCol.classList.toggle('is-missing', en.value.trim() === '' && fr.value.trim() !== '');
  }

  /* ---------- Compteur de caractères ---------- */
  function syncCounter(el) {
    var counter = el.parentElement.querySelector('[data-counter]');
    if (counter) counter.textContent = plural(el.value.length, 'caractère');
  }

  document.addEventListener('input', function (e) {
    var t = e.target;
    var trans = t.closest('[data-trans]');
    if (trans) syncTrans(trans);
    if (t.hasAttribute('data-count')) syncCounter(t);
    var form = t.form;
    if (form) each(form.querySelectorAll('[data-hero-preview]'), renderHero);
  });

  /* ---------- Groupes facultatifs (boutons, pastille) ---------- */
  document.addEventListener('change', function (e) {
    var box = e.target;
    if (!box.matches('[data-optional-toggle]')) return;
    var group = box.closest('[data-optional-group]');
    var body = document.getElementById(box.getAttribute('aria-controls'));
    if (body) body.hidden = !box.checked;
    if (group) group.classList.toggle('is-off', !box.checked);
  });

  /* ---------- Profil point focal : afficher le choix de la région ---------- */
  var role = document.querySelector('[data-role-select]');
  var region = document.querySelector('[data-region-field]');
  if (role && region) {
    var syncRole = function () { region.hidden = role.value !== 'point_focal'; };
    role.addEventListener('change', syncRole);
    syncRole();
  }

  /* ---------- Image : glisser-déposer, aperçu, accord, retrait ---------- */
  function handleFile(input) {
    var zone = input.closest('[data-dropzone]');
    var field = input.closest('[data-image-field]');
    var preview = zone.querySelector('[data-drop-preview]');
    var label = zone.querySelector('[data-drop-file]');
    var file = input.files && input.files[0];

    if (preview.getAttribute('data-url')) {
      URL.revokeObjectURL(preview.getAttribute('data-url'));
      preview.removeAttribute('data-url');
    }
    zone.classList.toggle('has-file', !!file);
    if (file) {
      var size = file.size > 1048576 ? (file.size / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(file.size / 1024)) + ' Ko';
      var maxMb = parseInt(zone.getAttribute('data-max-mb'), 10) || 5;
      label.textContent = file.name + ' (' + size + ')' + (file.size > maxMb * 1048576 ? ' : trop lourd, ' + maxMb + ' Mo maximum' : '');
      label.hidden = false;
      if (/^image\//.test(file.type)) {
        var url = URL.createObjectURL(file);
        preview.src = url;
        preview.setAttribute('data-url', url);
        preview.hidden = false;
      } else {
        preview.hidden = true;
      }
    } else {
      label.hidden = true;
      preview.hidden = true;
      preview.removeAttribute('src');
    }

    var consent = field.querySelector('[data-consent]');
    if (consent) {
      consent.classList.toggle('is-needed', !!file);
      consent.querySelector('input').required = !!file;
    }
    var remove = field.querySelector('[data-remove]');
    if (remove && file && remove.checked) {
      remove.checked = false;
      syncRemove(remove);
    }
  }
  function syncRemove(box) {
    var field = box.closest('[data-image-field]');
    var current = field.querySelector('[data-current]');
    if (!current) return;
    current.classList.toggle('is-removed', box.checked);
    var caption = current.querySelector('[data-current-caption]');
    if (caption) {
      caption.textContent = box.checked
        ? (caption.getAttribute('data-removed') || "Sera retirée à l'enregistrement")
        : (caption.getAttribute('data-kept') || 'Image actuelle');
    }
    var text = box.parentElement.querySelector('span');
    if (text) {
      if (!text.hasAttribute('data-remove-text')) text.setAttribute('data-remove-text', text.textContent);
      text.textContent = box.checked ? (text.getAttribute('data-keep') || "Garder l'image") : text.getAttribute('data-remove-text');
    }
  }
  document.addEventListener('change', function (e) {
    var t = e.target;
    if (t.matches('[data-dropzone] input[type="file"]')) handleFile(t);
    if (t.matches('[data-remove]')) syncRemove(t);
  });
  ['dragenter', 'dragover'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      var zone = e.target.closest && e.target.closest('[data-dropzone]');
      if (zone) zone.classList.add('is-over');
    });
  });
  ['dragleave', 'drop'].forEach(function (type) {
    document.addEventListener(type, function (e) {
      var zone = e.target.closest && e.target.closest('[data-dropzone]');
      if (zone) zone.classList.remove('is-over');
    });
  });

  /* ---------- Aperçu du titre de la grande bannière ---------- */
  function renderHero(box) {
    var form = box.closest('form');
    var base = box.getAttribute('data-base');
    function val(field, lang) {
      var el = form.querySelector('[name="' + base + '[' + field + '][' + lang + ']"]');
      return el ? el.value : '';
    }
    ['fr', 'en'].forEach(function (lang) {
      var out = box.querySelector('[data-preview-lang="' + lang + '"]');
      if (!out) return;
      var title = val('title', lang);
      var hl = val('highlight', lang).trim();
      var fallback = false;
      if (lang === 'en' && title.trim() === '') {
        title = val('title', 'fr');
        hl = val('highlight', 'fr').trim();
        fallback = true;
      }
      out.textContent = '';
      if (title.trim() === '') {
        out.classList.add('is-empty');
        out.textContent = 'Titre vide';
        return;
      }
      out.classList.remove('is-empty');
      var idx = hl ? title.indexOf(hl) : -1;
      if (idx >= 0) {
        var mark = document.createElement('span');
        mark.className = 'marker';
        mark.textContent = hl;
        out.appendChild(document.createTextNode(title.slice(0, idx)));
        out.appendChild(mark);
        out.appendChild(document.createTextNode(title.slice(idx + hl.length)));
      } else {
        out.textContent = title;
      }
      var notes = [];
      if (hl && idx < 0) notes.push('le mot mis en valeur ne figure pas dans le titre');
      if (fallback) notes.push('titre anglais vide : le site affiche le français');
      if (notes.length) {
        var small = document.createElement('small');
        small.className = 'help';
        small.textContent = notes.join(' ; ');
        out.appendChild(small);
      }
    });
  }
  each(document.querySelectorAll('[data-hero-preview]'), renderHero);

  /* ---------- Listes d'éléments (valeurs, chiffres...) ---------- */
  function htmlPrefix(dot) {
    var parts = dot.split('.');
    return parts.shift() + parts.map(function (p) { return '[' + p + ']'; }).join('');
  }
  function ownRows(rep) {
    var rowsEl = null;
    each(rep.querySelectorAll('[data-rows]'), function (el) {
      if (!rowsEl && el.closest('[data-repeater]') === rep) rowsEl = el;
    });
    return rowsEl;
  }
  function ownControl(rep, selector) {
    var found = null;
    each(rep.querySelectorAll(selector), function (el) {
      if (!found && el.closest('[data-repeater]') === rep) found = el;
    });
    return found;
  }

  function renumber(rep) {
    var rowsEl = ownRows(rep);
    if (!rowsEl) return;
    var base = rowsEl.getAttribute('data-base');
    var namePrefix = htmlPrefix(base);
    var idPrefix = 'f-' + base.replace(/\./g, '-');
    var slot = '(\\d+|__INDEX__|__tmp\\d+)';
    var nameRe = new RegExp('^' + escapeRe(namePrefix) + '\\[' + slot + '\\]');
    var idRe = new RegExp('^' + escapeRe(idPrefix) + '-' + slot + '(?=-|$)');
    var dotRe = new RegExp('^' + escapeRe(base) + '\\.' + slot + '(?=\\.|$)');
    var rows = Array.prototype.filter.call(rowsEl.children, function (r) { return r.hasAttribute('data-row'); });
    var min = parseInt(rep.getAttribute('data-min'), 10) || 0;
    var max = parseInt(rep.getAttribute('data-max'), 10) || 50;

    function rename(row, key) {
      each(row.querySelectorAll('[name]'), function (el) { el.name = el.name.replace(nameRe, namePrefix + '[' + key + ']'); });
      each(row.querySelectorAll('[id]'), function (el) { el.id = el.id.replace(idRe, idPrefix + '-' + key); });
      each(row.querySelectorAll('[for]'), function (el) { el.htmlFor = el.htmlFor.replace(idRe, idPrefix + '-' + key); });
      ['aria-describedby', 'aria-labelledby', 'aria-controls'].forEach(function (attr) {
        each(row.querySelectorAll('[' + attr + ']'), function (el) {
          el.setAttribute(attr, el.getAttribute(attr).split(/\s+/).map(function (tok) {
            return tok.replace(idRe, idPrefix + '-' + key);
          }).join(' '));
        });
      });
      each(row.querySelectorAll('[data-base]'), function (el) {
        el.setAttribute('data-base', el.getAttribute('data-base').replace(dotRe, base + '.' + key));
      });
    }

    // Deux passes : un nom temporaire unique évite que deux boutons radio
    // de lignes différentes se retrouvent un instant dans le même groupe.
    rows.forEach(function (row, i) { rename(row, '__tmp' + i); });
    rows.forEach(function (row, i) {
      rename(row, String(i));
      var n = row.querySelector('[data-row-number]');
      if (n) n.textContent = (i < 9 ? '0' : '') + (i + 1);
      var up = row.querySelector('[data-row-up]');
      var down = row.querySelector('[data-row-down]');
      var remove = row.querySelector('[data-row-remove]');
      if (up) up.disabled = i === 0;
      if (down) down.disabled = i === rows.length - 1;
      if (remove) remove.disabled = rows.length <= min;
    });

    var add = ownControl(rep, '[data-row-add]');
    if (add) {
      add.disabled = rows.length >= max;
      add.title = rows.length >= max ? max + ' éléments au maximum' : '';
    }
    var count = ownControl(rep, '[data-row-count]');
    if (count) count.textContent = rows.length + ' / ' + max + (min ? ' (minimum ' + min + ')' : '');
    var empty = ownControl(rep, '[data-rows-empty]');
    if (empty) empty.hidden = rows.length > 0;
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-row-add], [data-row-up], [data-row-down], [data-row-remove]');
    if (!btn || btn.disabled) return;
    var rep = btn.closest('[data-repeater]');
    if (!rep) return;
    var rowsEl = ownRows(rep);
    var focusTarget = null;

    if (btn.hasAttribute('data-row-add')) {
      if (btn.closest('[data-repeater]') !== rep) return;
      var tpl = ownControl(rep, 'template[data-template]');
      var row = tpl.content.firstElementChild.cloneNode(true);
      rowsEl.appendChild(row);
      focusTarget = row.querySelector('input:not([type="hidden"]), textarea, select');
    } else {
      var current = btn.closest('[data-row]');
      if (!current || current.parentElement !== rowsEl) return;
      if (btn.hasAttribute('data-row-remove')) {
        focusTarget = (current.nextElementSibling || current.previousElementSibling || null);
        focusTarget = focusTarget ? focusTarget.querySelector('[data-row-remove]') : ownControl(rep, '[data-row-add]');
        current.remove();
      } else if (btn.hasAttribute('data-row-up') && current.previousElementSibling) {
        rowsEl.insertBefore(current, current.previousElementSibling);
        focusTarget = btn;
      } else if (btn.hasAttribute('data-row-down') && current.nextElementSibling) {
        rowsEl.insertBefore(current.nextElementSibling, current);
        focusTarget = btn;
      }
    }
    renumber(rep);
    markDirty(rep.closest('form'));
    if (focusTarget) {
      if (focusTarget.disabled) focusTarget = ownControl(rep, '[data-row-add]');
      if (focusTarget) focusTarget.focus();
    }
  });

  each(document.querySelectorAll('[data-repeater]'), renumber);

  /* ---------- Statistiques : filtres de période ---------- */
  each(document.querySelectorAll('[data-stats-filters]'), function (form) {
    var period = form.querySelector('[data-period]');
    function sync() {
      each(form.querySelectorAll('[data-show-for]'), function (el) {
        var show = el.getAttribute('data-show-for').split(' ').indexOf(period.value) !== -1;
        el.hidden = !show;
        el.disabled = !show;
      });
    }
    period.addEventListener('change', sync);
    sync();
  });

  /* ---------- Statistiques : histogrammes (colonne survolée, infobulle, clavier) ---------- */
  var nf = new Intl.NumberFormat("fr-FR");
  each(document.querySelectorAll("[data-col-chart]"), function (chart) {
    var groups = JSON.parse(chart.getAttribute("data-groups") || "[]");
    var series = JSON.parse(chart.getAttribute("data-series") || "[]");
    var geo = JSON.parse(chart.getAttribute("data-geo") || "{}");
    if (!groups.length) return;
    var svg = chart.querySelector("svg");
    var frame = chart.querySelector(".viz-canvas");
    var tip = chart.querySelector(".viz-tip");
    var band = svg.querySelector(".viz-band");
    var current = null;

    // Contenu construit avec textContent (pas de HTML injecté) ; la valeur d'abord, le nom ensuite
    function row(index, value) {
      var p = document.createElement("p");
      p.className = "viz-tip__row";
      var key = document.createElement("i");
      key.className = "viz-swatch viz-fill--" + (index + 1);
      var strong = document.createElement("strong");
      strong.textContent = nf.format(value);
      var span = document.createElement("span");
      span.textContent = String(series[index] || "").toLowerCase();
      p.append(key, strong, span);
      return p;
    }

    function show(i) {
      current = Math.max(0, Math.min(groups.length - 1, i));
      var g = groups[current];
      var x = geo.padL + current * geo.band;
      band.setAttribute("x", x);
      band.hidden = false;
      tip.textContent = "";
      var title = document.createElement("p");
      title.className = "viz-tip__title";
      title.textContent = g.title;
      tip.append(title);
      g.values.forEach(function (v, si) { tip.append(row(si, v)); });
      var scale = frame.clientWidth / geo.w;
      tip.style.left = Math.min(Math.max((x + geo.band / 2) * scale, 80), frame.clientWidth - 80) + "px";
      tip.style.top = (geo.padT * scale) + "px";
      tip.hidden = false;
    }
    function hide() {
      band.hidden = true;
      tip.hidden = true;
    }

    svg.addEventListener("pointermove", function (e) {
      var rect = svg.getBoundingClientRect();
      var x = (e.clientX - rect.left) * (geo.w / rect.width);
      var i = Math.floor((x - geo.padL) / geo.band);
      if (i < 0 || i >= groups.length) return hide();
      show(i);
    });
    svg.addEventListener("pointerleave", hide);
    svg.addEventListener("focus", function () { show(current === null ? 0 : current); });
    svg.addEventListener("blur", hide);
    svg.addEventListener("keydown", function (e) {
      if (e.key === "ArrowRight" || e.key === "ArrowLeft") {
        e.preventDefault();
        show((current === null ? 0 : current) + (e.key === "ArrowRight" ? 1 : -1));
      } else if (e.key === "Home" || e.key === "End") {
        e.preventDefault();
        show(e.key === "Home" ? 0 : groups.length - 1);
      } else if (e.key === "Escape") {
        hide();
      }
    });
  });
})();
