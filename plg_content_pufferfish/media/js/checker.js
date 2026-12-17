/*! Pufferfish tag checker 0.13.1 | (C) 2026 Chaotic Fish Design | GPL-2.0-or-later */
(function () {
  'use strict';

  function el(tag, text, cls) {
    var n = document.createElement(tag);
    if (text != null) n.textContent = text;
    if (cls) n.className = cls;
    return n;
  }

  function fill(str, vars) {
    return str.replace(/%(\w+)/g, function (m, k) { return vars[k] != null ? vars[k] : m; });
  }

  function init(box) {
    var go = box.querySelector('.pf-check-go');
    var out = box.querySelector('.pf-check-out');
    var s = function (k) { return box.getAttribute('data-s-' + k) || ''; };
    if (!go || !out) return;

    go.addEventListener('click', function () {
      var list = el('ul', null, 'list-unstyled');
      var found = 0;
      var seen = 0;
      var total = 0;

      go.disabled = true;
      out.textContent = '';
      out.appendChild(el('p', s('working')));

      function fail(err) {
        go.disabled = false;
        out.textContent = '';
        out.appendChild(el('p', s('error'), 'text-danger'));
        if (err && err.pfWhy) out.appendChild(el('p', s('why') + ' ' + err.pfWhy, 'small text-muted'));
      }

      function step(phase, after) {
        var q = box.getAttribute('data-url') + '&phase=' + encodeURIComponent(phase) + '&after=' + encodeURIComponent(after);

        fetch(q, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
          .then(function (r) {
            return r.json().catch(function () { return null; }).then(function (j) {
              if (!r.ok || !j || j.success === false || !j.data) {
                var e = new Error('bad');
                e.pfWhy = (j && j.message) ? String(j.message).slice(0, 300) : 'HTTP ' + r.status;
                throw e;
              }
              return j;
            });
          })
          .then(function (j) {
            var d = Array.isArray(j.data) ? j.data[0] : j.data;
            if (!d) throw new Error('bad');
            if (d.total) total = d.total;
            seen += d.scanned;

            d.items.forEach(function (it) {
              found++;
              var li = el('li', null, 'mb-3');
              var head = el('p', null, 'mb-1');
              head.appendChild(el('strong', (it.phase === 'module' ? s('module') : s('article')) + ' ' + it.id + ': ' + it.title));
              head.appendChild(document.createTextNode(' '));
              var a = el('a', s('edit'));
              a.href = it.edit;
              head.appendChild(a);
              li.appendChild(head);
              var ul = el('ul', null, 'mb-0');
              it.notes.forEach(function (n) { if (n.text) ul.appendChild(el('li', n.text)); });
              li.appendChild(ul);
              list.appendChild(li);
            });

            if (!d.done) { step(d.phase, d.after); return; }

            go.disabled = false;
            out.textContent = '';
            if (!found) { out.appendChild(el('p', s('clean'), 'text-success')); return; }
            out.appendChild(el('p', fill(s('found'), { n: found, t: seen })));
            out.appendChild(list);
          })
          .catch(fail);
      }

      step('', 0);
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('.pf-check'), init);
})();
