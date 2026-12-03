/*! Pufferfish 0.3.0 | Chaotic Fish Design | GPL-2.0-or-later */
(() => {
  'use strict';

  if (window.Pufferfish) return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');

  const emit = (root, name, detail) => {
    root.dispatchEvent(new CustomEvent(`pufferfish:${name}`, { bubbles: true, detail }));
  };

  const kids = (el, cls) => Array.from(el.children).filter((c) => c.classList.contains(cls));

  const FOCUSABLE = 'a[href],button,input,select,textarea,summary,iframe,[tabindex]:not([tabindex="-1"]),video[controls],audio[controls]';

  const labelOf = (x) => {
    const t = x.btn.querySelector('.pf-title');
    return ((t || x.btn).textContent || '').trim();
  };

  /** Show or hide a panel with a short height slide, unless motion is off. */
  const slide = (rec, p, show, animate) => {
    if (rec.anim) { rec.anim.cancel(); rec.anim = null; }

    if (!animate || reduce.matches || !p.animate) {
      p.hidden = !show;
      return;
    }

    const h0 = p.getBoundingClientRect().height;
    if (show) p.hidden = false;
    const h = show ? p.getBoundingClientRect().height : h0;
    p.style.overflow = 'hidden';
    const a = p.animate(show ? [{ height: '0px' }, { height: `${h}px` }] : [{ height: `${h}px` }, { height: '0px' }], { duration: show ? 220 : 180, easing: 'ease' });
    rec.anim = a;
    // A cancelled animation must not clear a newer one's bookkeeping.
    const done = () => { if (rec.anim === a) { p.style.overflow = ''; rec.anim = null; } };
    a.oncancel = done;
    a.onfinish = () => { if (!show && rec.anim === a) p.hidden = true; done(); };
  };

  /** Up, Down, Home and End move between header buttons. Returns the index to focus, or -1. */
  const arrowTarget = (e, i, last) => {
    if (e.key === 'ArrowDown') return i === last ? 0 : i + 1;
    if (e.key === 'ArrowUp') return i === 0 ? last : i - 1;
    if (e.key === 'Home') return 0;
    if (e.key === 'End') return last;
    return -1;
  };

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
        this.items.forEach((o) => { if (o !== x && this.isOpen(o)) this.close(o, source); });
      }
      this.set(x, true);
      slide(x, x.panel, true, this.animate);
      this.announce('open', x, source);
    }

    close(x, source) {
      if (!this.isOpen(x)) return;
      this.set(x, false);
      slide(x, x.panel, false, this.animate);
      this.announce('close', x, source);
    }

    set(x, on) {
      x.btn.setAttribute('aria-expanded', on ? 'true' : 'false');
      x.item.classList.toggle('pf-open', on);
    }

    announce(name, x, source) {
      emit(this.root, name, {
        id: x.panel.id,
        name: this.root.id,
        index: x.index,
        label: labelOf(x),
        source: source || 'click',
      });
    }

    key(e, x) {
      const to = arrowTarget(e, x.index, this.items.length - 1);
      if (to < 0) return;
      e.preventDefault();
      this.items[to].btn.focus();
    }
  }

  /**
   * Tabs. Wide screens: a tab strip and one pane at a time.
   * Narrow screens (below data-pf-bp), by data-pf-phone:
   *   accordion  the same buttons and panes are moved into accordion items
   *   scroll     the strip becomes one swipeable row
   *   menu       a drop-down replaces the strip
   *   stack      every pane is shown, one under another
   */
  class Tabs {
    constructor(root) {
      this.root = root;
      this.nav = kids(root, 'pf-nav')[0];
      this.wrap = kids(root, 'pf-panes')[0];
      this.animate = root.getAttribute('data-pf-anim') !== 'off';
      this.manual = root.hasAttribute('data-pf-manual');
      const ph = root.getAttribute('data-pf-phone') || 'accordion';
      this.phone = ph === 'accordion' ? 'acc' : ph;
      this.bp = parseInt(root.getAttribute('data-pf-bp'), 10) || 768;
      this.level = parseInt(root.getAttribute('data-pf-h'), 10) || 3;
      this.vertical = /\bpf-pos-(start|end)\b/.test(root.className);
      this.orient = this.nav.getAttribute('aria-orientation') || 'horizontal';
      this.mode = 'tabs';

      const btns = kids(this.nav, 'pf-tab');
      const panes = kids(this.wrap, 'pf-pane');
      this.items = btns.map((btn, i) => ({ btn, panel: panes[i], index: i })).filter((x) => x.panel);
      this.active = Math.max(0, this.items.findIndex((x) => x.btn.classList.contains('pf-active')));

      this.items.forEach((x) => {
        x.btn.addEventListener('click', () => this.click(x));
        x.btn.addEventListener('keydown', (e) => this.key(e, x));
      });

      this.mq = window.matchMedia(`(max-width:${this.bp - 1}px)`);
      const on = () => this.layout();
      if (this.mq.addEventListener) this.mq.addEventListener('change', on);
      else if (this.mq.addListener) this.mq.addListener(on);
      this.layout();
      this.focusables();
    }

    // ---- state ----

    isOpen(x) {
      return this.mode === 'acc' ? x.btn.getAttribute('aria-expanded') === 'true' : x.index === this.active;
    }

    open(x, source) {
      if (this.mode === 'acc') this.expand(x, true, source);
      else this.activate(x.index, source);
    }

    close(x, source) {
      // A tab set always shows one tab; only the phone accordion can fold all of its panels.
      if (this.mode === 'acc') this.expand(x, false, source);
    }

    toggle(x, source) {
      return this.isOpen(x) ? this.close(x, source) : this.open(x, source);
    }

    click(x) {
      if (this.mode === 'acc') this.expand(x, !this.isOpen(x), 'click');
      else this.activate(x.index, 'click');
    }

    announce(x, open, source) {
      emit(this.root, 'tab', {
        id: x.panel.id,
        name: this.root.id,
        index: x.index,
        label: labelOf(x),
        source: source || 'click',
        open,
      });
    }

    /** Make one tab the current one. */
    activate(i, source, focus) {
      const x = this.items[i];
      if (!x) return;
      const changed = this.active !== i;
      this.active = i;
      this.items.forEach((o) => {
        const on = o === x;
        o.btn.setAttribute('aria-selected', on ? 'true' : 'false');
        o.btn.tabIndex = on ? 0 : -1;
        o.btn.classList.toggle('pf-active', on);
        o.panel.classList.toggle('pf-active', on);
        if (this.mode !== 'stack') o.panel.hidden = !on;
      });
      if (this.select) this.select.value = String(i);
      if (this.mode === 'scroll' && source !== 'init' && x.btn.scrollIntoView) x.btn.scrollIntoView({ block: 'nearest', inline: 'nearest' });
      if (focus) x.btn.focus();
      if (changed) this.announce(x, true, source);
      this.focusables();
    }

    /** Phone accordion: open or fold one panel; one at a time. */
    expand(x, on, source) {
      if (this.isOpen(x) === on) return;
      if (on) this.items.forEach((o) => { if (o !== x && this.isOpen(o)) this.expand(o, false, source); });
      x.btn.setAttribute('aria-expanded', on ? 'true' : 'false');
      x.item.classList.toggle('pf-open', on);
      slide(x, x.panel, on, this.animate);
      this.active = on ? x.index : (this.active === x.index ? -1 : this.active);
      this.announce(x, on, source);
    }

    /** A pane with nothing focusable in it gets a tab stop, so keyboard users can reach its text. */
    focusables() {
      const tabs = this.mode === 'tabs' || this.mode === 'scroll' || this.mode === 'menu';
      this.items.forEach((x) => {
        if (tabs && !x.panel.querySelector(FOCUSABLE)) x.panel.setAttribute('tabindex', '0');
        else x.panel.removeAttribute('tabindex');
      });
    }

    // ---- keyboard ----

    key(e, x) {
      if (this.mode === 'acc') {
        const to = arrowTarget(e, x.index, this.items.length - 1);
        if (to < 0) return;
        e.preventDefault();
        this.items[to].btn.focus();
        return;
      }

      const vert = this.vertical && this.mode === 'tabs';
      const rtl = window.getComputedStyle(this.nav).direction === 'rtl';
      const prev = vert ? 'ArrowUp' : (rtl ? 'ArrowRight' : 'ArrowLeft');
      const next = vert ? 'ArrowDown' : (rtl ? 'ArrowLeft' : 'ArrowRight');
      const last = this.items.length - 1;
      let to = -1;
      if (e.key === next) to = x.index === last ? 0 : x.index + 1;
      else if (e.key === prev) to = x.index === 0 ? last : x.index - 1;
      else if (e.key === 'Home') to = 0;
      else if (e.key === 'End') to = last;
      if (to < 0) return;
      e.preventDefault();
      if (this.manual) this.items[to].btn.focus();
      else this.activate(to, 'keyboard', true);
    }

    // ---- narrow screens ----

    layout() {
      const want = this.mq.matches ? this.phone : 'tabs';
      if (want === this.mode) return;

      const had = document.activeElement;
      const keep = had && this.root.contains(had) && had.matches('.pf-tab,.pf-btn') ? had : null;
      const wasSelect = had && this.select && had === this.select;

      this.leave(this.mode);
      this.mode = want;
      this.enter(want);
      this.focusables();

      if (keep && keep.isConnected) keep.focus({ preventScroll: true });
      else if (wasSelect && this.items[this.active]) this.items[this.active].btn.focus({ preventScroll: true });
    }

    enter(mode) {
      if (mode === 'tabs') return;
      this.root.classList.add('pf-phone', `pf-phone-${mode}`);

      if (mode === 'scroll') {
        this.nav.setAttribute('aria-orientation', 'horizontal');
      } else if (mode === 'menu') {
        const label = this.root.getAttribute('data-pf-menu-label') || 'Choose a section';
        const box = document.createElement('div');
        box.className = 'pf-menu';
        const sel = document.createElement('select');
        sel.className = 'pf-select';
        sel.setAttribute('aria-label', label);
        this.items.forEach((x, i) => {
          const o = document.createElement('option');
          o.value = String(i);
          o.textContent = labelOf(x);
          sel.append(o);
        });
        sel.value = String(this.active);
        sel.addEventListener('change', () => this.activate(parseInt(sel.value, 10), 'menu'));
        box.append(sel);
        this.root.insertBefore(box, this.nav);
        this.select = sel;
        this.menuBox = box;
      } else if (mode === 'stack') {
        this.items.forEach((x) => {
          x.panel.hidden = false;
          x.panel.removeAttribute('role');
          x.panel.removeAttribute('aria-labelledby');
        });
      } else if (mode === 'acc') {
        this.toAccordion();
      }
    }

    leave(mode) {
      if (mode === 'tabs') return;
      this.root.classList.remove('pf-phone', `pf-phone-${mode}`);

      if (mode === 'scroll') {
        this.nav.setAttribute('aria-orientation', this.orient);
      } else if (mode === 'menu') {
        if (this.menuBox) this.menuBox.remove();
        this.menuBox = null;
        this.select = null;
      } else if (mode === 'stack') {
        this.items.forEach((x, i) => {
          x.panel.setAttribute('role', 'tabpanel');
          x.panel.setAttribute('aria-labelledby', x.btn.id);
          x.panel.hidden = i !== this.active;
        });
      } else if (mode === 'acc') {
        this.fromAccordion();
      }
    }

    /** Move each tab button and pane into an accordion item. The same nodes keep their ids. */
    toAccordion() {
      const regions = this.items.length <= 6;
      this.items.forEach((x, i) => {
        const on = i === this.active;
        const item = document.createElement('div');
        item.className = `pf-item${on ? ' pf-open' : ''}`;
        const head = document.createElement(`h${this.level}`);
        head.className = 'pf-head';
        x.btn.removeAttribute('role');
        x.btn.removeAttribute('aria-selected');
        x.btn.removeAttribute('tabindex');
        x.btn.classList.remove('pf-tab', 'pf-active');
        x.btn.classList.add('pf-btn');
        x.btn.setAttribute('aria-expanded', on ? 'true' : 'false');
        head.append(x.btn);
        if (regions) x.panel.setAttribute('role', 'region');
        else x.panel.removeAttribute('role');
        x.panel.classList.remove('pf-active');
        x.panel.classList.add('pf-body');
        x.panel.hidden = !on;
        item.append(head, x.panel);
        this.wrap.append(item);
        x.item = item;
        x.head = head;
      });
    }

    /** Put the buttons back in the strip and the panes back in the pane box. */
    fromAccordion() {
      let now = this.items.findIndex((x) => x.btn.getAttribute('aria-expanded') === 'true');
      if (now < 0) now = this.active >= 0 ? this.active : 0;
      this.active = now;

      this.items.forEach((x, i) => {
        const on = i === now;
        x.btn.removeAttribute('aria-expanded');
        x.btn.classList.remove('pf-btn');
        x.btn.classList.add('pf-tab');
        x.btn.classList.toggle('pf-active', on);
        x.btn.setAttribute('role', 'tab');
        x.btn.setAttribute('aria-selected', on ? 'true' : 'false');
        x.btn.tabIndex = on ? 0 : -1;
        this.nav.append(x.btn);
        x.panel.classList.remove('pf-body');
        x.panel.classList.toggle('pf-active', on);
        x.panel.setAttribute('role', 'tabpanel');
        x.panel.hidden = !on;
        this.wrap.append(x.panel);
        if (x.item) x.item.remove();
        x.item = null;
        x.head = null;
        if (x.anim) { x.anim.cancel(); x.anim = null; }
      });
    }
  }

  const registry = new WeakMap();

  const init = (scope) => {
    (scope || document).querySelectorAll('.pf[data-pf]').forEach((root) => {
      if (registry.has(root)) return;
      const kind = root.getAttribute('data-pf');
      if (kind === 'accordion') registry.set(root, new Accordion(root));
      else if (kind === 'tabs') registry.set(root, new Tabs(root));
    });
  };

  /** The widget and panel record for a panel id, or null. */
  const find = (id) => {
    const panel = document.getElementById(id);
    const root = panel && panel.closest('.pf[data-pf]');
    const w = root && registry.get(root);
    const x = w && w.items.find((i) => i.panel === panel);
    return x ? { w, x } : null;
  };

  /** Open a panel (or show a tab) by id, opening everything around it first. Returns true if found. */
  const open = (id, source) => {
    const hit = find(id);
    if (!hit) return false;
    const outer = hit.w.root.parentElement && hit.w.root.parentElement.closest('.pf-body,.pf-pane');
    if (outer && outer.id) open(outer.id, source);
    hit.w.open(hit.x, source || 'api');
    return true;
  };

  /** Close an accordion panel. A tab set always keeps one tab showing, so this does nothing to it on a wide screen. */
  const close = (id, source) => {
    const hit = find(id);
    if (!hit) return false;
    hit.w.close(hit.x, source || 'api');
    return true;
  };

  const toggle = (id, source) => {
    const hit = find(id);
    if (!hit) return false;
    return hit.w.isOpen(hit.x) ? close(id, source) : open(id, source);
  };

  window.Pufferfish = { version: '0.3.0', init, open, close, toggle };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init());
  else init();
})();
