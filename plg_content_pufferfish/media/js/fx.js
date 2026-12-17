/*! Pufferfish fun effects 0.13.1 | (C) 2026 Chaotic Fish Design | GPL-2.0-or-later */
(() => {
  'use strict';

  if (window.PufferfishFx) return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
  const COLORS = ['#05b5c3', '#fcd602', '#f77605', '#721a82'];
  /** The Clean Chaos look's own order, as its stylesheet gives it. (Appropriate Chaos keeps its colors.) */
  const CHAOS = ['var(--cf-teal,#05b5c3)', 'var(--cf-orange,#f77605)', 'var(--cf-purple,#721a82)', 'var(--cf-yellow,#fcd602)'];
  /** What a visitor pressing something on the widget looks like (a restored state or a link does not get a show). */
  const PRESS = ['click', 'keyboard', 'menu'];

  /**
   * May this egg run for this block? Not under .pf-boring (a template can put it on any parent), not for fx=off,
   * and not when the site settings turned that egg off.
   */
  const allowed = (root, name) => {
    if (!root || root.closest('.pf-boring')) return false;
    if (root.getAttribute('data-pf-fx') === 'off') return false;
    return !(root.getAttribute('data-pf-fx-off') || '').split(' ').includes(name);
  };

  const roots = () => Array.from(document.querySelectorAll('.pf[data-pf]'));

  // ---- the pieces every egg uses ----

  let layer = null;
  const getLayer = () => {
    if (!layer || !layer.isConnected) {
      layer = document.createElement('div');
      layer.className = 'pf-fxl';
      layer.setAttribute('aria-hidden', 'true');
      document.body.appendChild(layer);
    }
    return layer;
  };

  const centre = (el) => {
    const r = el.getBoundingClientRect();
    return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
  };

  /** The fish (or any marker) puffs up and settles. */
  const puff = (icon, delay) => {
    if (!icon || !icon.animate || reduce.matches) return;
    icon.animate([{ scale: 1 }, { scale: 1.6 }, { scale: 0.9 }, { scale: 1 }], { duration: 440, delay: delay || 0, easing: 'ease-out' });
  };

  /** A small burst of stars from a point. */
  const burst = (x, y) => {
    if (!document.body.animate || reduce.matches) return;
    const host = getLayer();
    const n = 12;
    for (let i = 0; i < n; i += 1) {
      const s = document.createElement('span');
      s.className = 'pf-fxs';
      s.textContent = i % 3 === 0 ? '✦' : '✧';
      s.style.color = COLORS[i % COLORS.length];
      host.appendChild(s);
      const a = (Math.PI * 2 * i) / n + Math.random() * 0.4;
      const d = 26 + Math.random() * 38;
      const dx = Math.cos(a) * d;
      const dy = Math.sin(a) * d - 8;
      const an = s.animate(
        [
          { opacity: 1, transform: `translate(${x}px,${y}px) scale(.4) rotate(0deg)` },
          { opacity: 1, transform: `translate(${x + dx * 0.7}px,${y + dy * 0.7}px) scale(1.2) rotate(90deg)`, offset: 0.55 },
          { opacity: 0, transform: `translate(${x + dx}px,${y + dy + 10}px) scale(.3) rotate(180deg)` },
        ],
        { duration: 620 + Math.random() * 280, easing: 'ease-out', fill: 'forwards' }
      );
      an.onfinish = () => { s.remove(); if (!host.childNodes.length) host.remove(); };
    }
  };

  let toastTimer = 0;
  const toast = (text) => {
    document.querySelectorAll('.pf-fxt').forEach((t) => t.remove());
    const t = document.createElement('div');
    t.className = 'pf-fxt';
    t.setAttribute('aria-hidden', 'true');
    t.textContent = text;
    document.body.appendChild(t);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.remove(), 2200);
  };

  // ---- panels opening: the marker puffs, stars fly, the Chaos look moves on ----

  const headOf = (root, id) => {
    const panel = document.getElementById(id);
    if (!panel) return null;
    if (root.getAttribute('data-pf') === 'accordion') {
      const item = panel.closest('.pf-item');
      return item ? { item, btn: item.querySelector(':scope > .pf-head > .pf-btn'), icon: item.querySelector(':scope > .pf-head .pf-icon') } : null;
    }
    const tab = root.querySelector(`[aria-controls="${CSS.escape(id)}"]`);
    return tab ? { item: null, btn: tab, icon: tab.querySelector('.pf-icon') } : null;
  };

  const opened = (e) => {
    const root = e.target;
    const d = e.detail || {};
    // A tab set says "tab" for both showing and hiding a pane; only a pane being shown counts.
    if (d.open === false) return;
    if (!root || !root.classList || !root.classList.contains('pf')) return;
    const press = PRESS.includes(d.source);
    const h = headOf(root, d.id);
    if (!h) return;

    if ((press || d.source === 'controls') && root.classList.contains('pf-ico-fish') && allowed(root, 'puff')) puff(h.icon);

    if (press && root.getAttribute('data-pf-anim') === 'sparkles' && allowed(root, 'sparks') && !reduce.matches) {
      const c = centre(h.icon || h.btn);
      burst(c.x, c.y);
    }

    // The Chaos look lives up to its name: a panel opened by a visitor takes the next color (unless it was given one).
    if ((press || d.source === 'controls') && h.item && root.classList.contains('pf-look-cleanchaos') && !root.classList.contains('pf-has-accent')
      && allowed(root, 'chaos')) {
      const items = Array.from(root.children).filter((c) => c.classList.contains('pf-item'));
      const at = h.item.__pfHue != null ? h.item.__pfHue : Math.max(0, items.indexOf(h.item)) % CHAOS.length;
      h.item.__pfHue = (at + 1) % CHAOS.length;
      h.item.style.setProperty('--pf-accent', CHAOS[h.item.__pfHue]);
    }
  };
  document.addEventListener('pufferfish:open', opened);
  document.addEventListener('pufferfish:tab', opened);

  // ---- poking a header five times ----

  const pokes = new WeakMap();
  document.addEventListener('click', (e) => {
    if (!e.isTrusted) return;
    const b = e.target.closest ? e.target.closest('.pf-btn,.pf-tab') : null;
    if (!b) return;
    const root = b.closest('.pf[data-pf]');
    if (!root || !allowed(root, 'poke') || reduce.matches) return;
    const now = Date.now();
    const list = (pokes.get(b) || []).filter((t) => now - t < 2500);
    list.push(now);
    if (list.length < 5) { pokes.set(b, list); return; }
    pokes.delete(b);
    const head = b.closest('.pf-head') || b;
    if (head.animate) {
      head.animate(
        [
          { transform: 'rotate(0deg) scale(1)' },
          { transform: 'rotate(-3deg) scale(1.06)' },
          { transform: 'rotate(3deg) scale(1.06)' },
          { transform: 'rotate(-2deg) scale(1.04)' },
          { transform: 'rotate(2deg) scale(1.04)' },
          { transform: 'rotate(0deg) scale(1)' },
        ],
        { duration: 560, easing: 'ease-in-out' }
      );
    }
    puff(b.querySelector('.pf-icon'));
  }, true);

  // ---- a cleaner wrasse swims by on Open all and Close all ----

  const WRASSE = '<svg viewBox="0 0 48 22" width="100%" height="100%" aria-hidden="true" focusable="false">'
    + '<path d="M2 4 L14 11 L2 18 Q5 11 2 4Z" fill="#05b5c3"/>'
    + '<ellipse cx="26" cy="11" rx="19" ry="6.5" fill="#05b5c3"/>'
    + '<path d="M11 9.3 L40 9.7 L40 12.6 L11 12.8Z" fill="#1f1f1c"/>'
    + '<path d="M20 5 Q26 1 33 5Z" fill="#fcd602"/>'
    + '<circle cx="39" cy="8.6" r="1.8" fill="#fff"/><circle cx="39.4" cy="8.6" r=".9" fill="#1f1f1c"/></svg>';

  document.addEventListener('click', (e) => {
    if (!e.isTrusted) return;
    const b = e.target.closest ? e.target.closest('[data-pf-ctl]') : null;
    if (!b) return;
    const root = b.closest('.pf[data-pf]');
    const bar = b.closest('.pf-controls');
    if (!root || !bar || !allowed(root, 'cameo') || reduce.matches || !document.body.animate || bar.querySelector('.pf-fxw')) return;
    const open = b.getAttribute('data-pf-ctl') === 'open';
    const fish = document.createElement('span');
    fish.className = 'pf-fxw';
    fish.setAttribute('aria-hidden', 'true');
    fish.innerHTML = WRASSE;
    bar.appendChild(fish);
    const w = fish.offsetWidth || 38;
    const span = bar.clientWidth + w;
    const flip = open ? 1 : -1;
    const frames = [];
    for (let i = 0; i <= 8; i += 1) {
      const t = i / 8;
      const x = open ? -w + span * t : bar.clientWidth - span * t;
      frames.push({ opacity: i === 0 || i === 8 ? 0 : 1, transform: `translate(${x}px,calc(-50% + ${Math.round(Math.sin(t * Math.PI * 4) * 3)}px)) scaleX(${flip})` });
    }
    const a = fish.animate(frames, { duration: 1500, easing: 'linear' });
    a.onfinish = () => fish.remove();
    a.oncancel = () => fish.remove();
  }, true);

  // ---- the Konami code ----

  const CODE = ['arrowup', 'arrowup', 'arrowdown', 'arrowdown', 'arrowleft', 'arrowright', 'arrowleft', 'arrowright', 'b', 'a'];
  let at = 0;

  document.addEventListener('keydown', (e) => {
    const t = e.target;
    if (t && (/^(input|textarea|select)$/i.test(t.tagName) || t.isContentEditable)) { at = 0; return; }
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    const k = (e.key || '').toLowerCase();
    // Some browsers send typed letters to a find-as-you-type search, so Enter after the eight arrows works in place of B, A.
    const enter = k === 'enter' && at === 8;
    if (enter) { at = CODE.length; e.preventDefault(); }
    else if (k === CODE[at]) at += 1;
    else at = k === CODE[0] ? 1 : 0;
    if (at < CODE.length) return;
    at = 0;
    const ok = roots().filter((r) => allowed(r, 'konami'));
    if (!ok.length) return;
    toast('🐡 Puff puff.');
    if (reduce.matches) return;
    let i = 0;
    ok.forEach((r) => r.querySelectorAll('.pf-icon').forEach((icon) => {
      if (icon.getClientRects().length) { puff(icon, Math.min(i * 60, 1500)); i += 1; }
    }));
  });

  // ---- a quiet hello in the console ----

  if (roots().some((r) => allowed(r, 'console')) && window.console && console.log) {
    const v = window.Pufferfish ? window.Pufferfish.version : '';
    console.log(`%c🐡 Pufferfish ${v}%c Hello, curious one. Poke a header five times.`, 'background:#1f1f1c;border-radius:3px;color:#fcd602;padding:2px 6px', 'color:inherit');
  }

  window.PufferfishFx = { version: '0.13.1' };
})();
