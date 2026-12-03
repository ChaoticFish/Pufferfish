/*! Pufferfish 0.1.0 | Chaotic Fish Design | GPL-2.0-or-later */
(() => {
  'use strict';

  if (window.Pufferfish) return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');

  const emit = (root, name, detail) => {
    root.dispatchEvent(new CustomEvent(`pufferfish:${name}`, { bubbles: true, detail }));
  };

  const kids = (el, cls) => Array.from(el.children).filter((c) => c.classList.contains(cls));

  class Accordion {
    constructor(root) {
      this.root = root;
      this.multi = root.hasAttribute('data-pf-multi');
      this.animate = root.getAttribute('data-pf-anim') !== 'off';
      this.items = kids(root, 'pf-item').map((item) => ({
        item,
        btn: item.querySelector(':scope > .pf-head > .pf-btn'),
        panel: item.querySelector(':scope > .pf-body'),
      })).filter((x) => x.btn && x.panel);

      this.items.forEach((x, i) => {
        x.index = i;
        x.btn.addEventListener('click', () => this.toggle(x, 'click'));
        x.btn.addEventListener('keydown', (e) => this.key(e, x));
      });
    }

    isOpen(x) {
      return x.btn.getAttribute('aria-expanded') === 'true';
    }

    toggle(x, source) {
      return this.isOpen(x) ? this.close(x, source) : this.open(x, source);
    }

    open(x, source) {
      if (this.isOpen(x)) return;
      if (!this.multi) {
        this.items.forEach((o) => { if (o !== x && this.isOpen(o)) this.close(o, source, true); });
      }
      this.set(x, true);
      this.slide(x, true);
      this.announce('open', x, source);
    }

    close(x, source, quiet) {
      if (!this.isOpen(x)) return;
      this.set(x, false);
      this.slide(x, false);
      if (!quiet) this.announce('close', x, source);
      else this.announce('close', x, source);
    }

    set(x, on) {
      x.btn.setAttribute('aria-expanded', on ? 'true' : 'false');
      x.item.classList.toggle('pf-open', on);
    }

    /** Show or hide the panel, with a short height slide unless motion is off. */
    slide(x, show) {
      const p = x.panel;
      if (x.anim) { x.anim.cancel(); x.anim = null; }

      if (!this.animate || reduce.matches || !p.animate) {
        p.hidden = !show;
        return;
      }

      if (show) {
        p.hidden = false;
        const h = p.getBoundingClientRect().height;
        p.style.overflow = 'hidden';
        x.anim = p.animate([{ height: '0px' }, { height: `${h}px` }], { duration: 220, easing: 'ease' });
        x.anim.onfinish = x.anim.oncancel = () => { p.style.overflow = ''; x.anim = null; };
      } else {
        const h = p.getBoundingClientRect().height;
        p.style.overflow = 'hidden';
        x.anim = p.animate([{ height: `${h}px` }, { height: '0px' }], { duration: 180, easing: 'ease' });
        x.anim.onfinish = () => { p.hidden = true; p.style.overflow = ''; x.anim = null; };
        x.anim.oncancel = () => { p.style.overflow = ''; x.anim = null; };
      }
    }

    announce(name, x, source) {
      emit(this.root, name, {
        id: x.panel.id,
        name: this.root.id,
        index: x.index,
        label: (x.btn.textContent || '').trim(),
        source: source || 'click',
      });
    }

    key(e, x) {
      const last = this.items.length - 1;
      let to = -1;
      if (e.key === 'ArrowDown') to = x.index === last ? 0 : x.index + 1;
      else if (e.key === 'ArrowUp') to = x.index === 0 ? last : x.index - 1;
      else if (e.key === 'Home') to = 0;
      else if (e.key === 'End') to = last;
      if (to < 0) return;
      e.preventDefault();
      this.items[to].btn.focus();
    }
  }

  const registry = new WeakMap();

  const init = (scope) => {
    (scope || document).querySelectorAll('.pf[data-pf="accordion"]').forEach((root) => {
      if (!registry.has(root)) registry.set(root, new Accordion(root));
    });
  };

  /** The accordion and panel record for a panel id, or null. */
  const find = (id) => {
    const panel = document.getElementById(id);
    const root = panel && panel.closest('.pf[data-pf="accordion"]');
    const acc = root && registry.get(root);
    const x = acc && acc.items.find((i) => i.panel === panel);
    return x ? { acc, x } : null;
  };

  /** Open a panel by id, opening every panel around it first. Returns true if found. */
  const open = (id, source) => {
    const hit = find(id);
    if (!hit) return false;
    const outer = hit.acc.root.parentElement && hit.acc.root.parentElement.closest('.pf-body');
    if (outer && outer.id) open(outer.id, source);
    hit.acc.open(hit.x, source || 'api');
    return true;
  };

  const close = (id, source) => {
    const hit = find(id);
    if (!hit) return false;
    hit.acc.close(hit.x, source || 'api');
    return true;
  };

  const toggle = (id, source) => {
    const hit = find(id);
    if (!hit) return false;
    return hit.acc.isOpen(hit.x) ? close(id, source) : open(id, source);
  };

  window.Pufferfish = { version: '0.1.0', init, open, close, toggle };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
  else init();
})();
