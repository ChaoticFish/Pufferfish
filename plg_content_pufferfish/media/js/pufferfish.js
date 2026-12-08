/*! Pufferfish 0.12.1 | Chaotic Fish Design | GPL-2.0-or-later */
(() => {
  'use strict';

  if (window.Pufferfish) return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');

  const emit = (root, name, detail) => {
    root.dispatchEvent(new CustomEvent(`pufferfish:${name}`, { bubbles: true, detail }));
    // Wayfin recounts reading time on a toggle event (a real <details> sends one). Ours are not <details>, so send one when the change has settled.
    if (window.Wayfin && detail && detail.source !== 'init') {
      setTimeout(() => {
        const p = document.getElementById(detail.id);
        if (p) p.dispatchEvent(new Event('toggle', { bubbles: true }));
      }, 260);
    }
  };

  const root_has = (el, a) => el.hasAttribute(a);

  const kids = (el, cls) => Array.from(el.children).filter((c) => c.classList.contains(cls));

  const FOCUSABLE = 'a[href],button,input,select,textarea,summary,iframe,[tabindex]:not([tabindex="-1"]),video[controls],audio[controls]';

  const labelOf = (x) => {
    const t = x.btn.querySelector('.pf-title');
    return ((t || x.btn).textContent || '').trim();
  };

  /** Sources that change a panel without anything moving: restoring a saved state or arriving on a link. */
  const quiet = (source) => source === 'init' || source === 'remember' || source === 'hash' || source === 'search';

  /** Sources that come from a visitor pressing something on the widget itself. */
  const user = (source) => source === 'click' || source === 'keyboard' || source === 'menu';

  /** Can this browser open a closed panel when its text is found (Ctrl+F or a text-fragment link)? Safari can't, and is left out on purpose. */
  const canFind = () => 'onbeforematch' in document.documentElement;

  /**
   * Hide or show a panel. With find on, a closed panel is hidden=until-found, so the browser can search it and open it.
   * Wayfin is told to skip headings inside a closed panel (they have a box, so it would list them).
   */
  const hide = (p, on, find) => {
    if (!on) {
      p.hidden = false;
      p.removeAttribute('data-wayfin-ignore');
      if (p.dataset.pfRole && !p.hasAttribute('role')) p.setAttribute('role', p.dataset.pfRole);
      delete p.dataset.pfRole;
    } else if (find) {
      p.setAttribute('hidden', 'until-found');
      p.setAttribute('data-wayfin-ignore', '');
      // A closed region is not a landmark (a checker sees it, since it still has a box).
      if (p.getAttribute('role') === 'region') {
        p.dataset.pfRole = 'region';
        p.removeAttribute('role');
      }
    } else {
      p.hidden = true;
    }
  };

  /** Did the browser reveal this panel because the address points into it? Then it counts as a link, not a search. */
  const byLink = (panel) => {
    let id = '';
    try { id = decodeURIComponent(location.hash.slice(1).split('?')[0]); } catch (e) { return false; }
    const el = id ? document.getElementById(id) : null;
    return !!el && panel.contains(el);
  };

  /** The reveal effect for a block: slide, fade or snap. Older markup said off, which is snap. */
  const effectOf = (root, fallback) => {
    const v = root.getAttribute('data-pf-anim');
    if (v === 'slide' || v === 'fade' || v === 'snap') return v;
    // Sparkles is a slide (or, for tabs, a fade) with a little star burst from fx.js, which only loads when fun effects are on.
    if (v === 'sparkles') return root.getAttribute('data-pf') === 'tabs' ? 'fade' : 'slide';
    return v === 'off' ? 'snap' : fallback;
  };

  /**
   * Pause media in a panel that has just closed: video and audio elements, and YouTube (needs enablejsapi=1 in the
   * embed address) and Vimeo players, which listen for a message. Off for a block with data-pf-nopause.
   */
  const pauseMedia = (panel, root) => {
    if (!panel || (root && root.hasAttribute('data-pf-nopause'))) return;
    panel.querySelectorAll('video,audio').forEach((m) => { try { m.pause(); } catch (e) { /* not playable */ } });
    panel.querySelectorAll('iframe').forEach((f) => {
      const src = f.getAttribute('src') || '';
      try {
        if (/^(https?:)?\/\/(www\.)?(youtube\.com|youtube-nocookie\.com)\//i.test(src) && /[?&]enablejsapi=1/.test(src)) {
          f.contentWindow.postMessage(JSON.stringify({ event: 'command', func: 'pauseVideo', args: '' }), '*');
        } else if (/^(https?:)?\/\/player\.vimeo\.com\//i.test(src)) {
          f.contentWindow.postMessage(JSON.stringify({ method: 'pause' }), '*');
        }
      } catch (e) { /* cross-origin frame not ready */ }
    });
  };

  /** A duration in milliseconds from a custom property (--pf-slide or --pf-fade, set per site or per tag), else the built-in one. */
  const speed = (el, name, fallback) => {
    const v = parseFloat(getComputedStyle(el).getPropertyValue(name));
    return v >= 0 && v <= 2000 ? v : fallback;
  };

  /** Show or hide a panel: slide its height, fade it, or just switch it. Motion is skipped when asked for less, and when quiet. */
  const reveal = (rec, p, show, effect, still, find) => {
    if (rec.anim) { rec.anim.cancel(); rec.anim = null; }

    // Fade only fades in. A panel that is closing goes at once, so a fading-in neighbour never shares the screen with it (that looked like a jump).
    if (still || effect === 'snap' || (effect === 'fade' && !show) || reduce.matches || !p.animate) {
      hide(p, !show, find);
      return;
    }

    let a;
    if (effect === 'fade') {
      hide(p, false, find);
      a = p.animate(show ? [{ opacity: 0 }, { opacity: 1 }] : [], { duration: speed(p, '--pf-fade', 200), easing: 'ease' });
      rec.anim = a;
      a.oncancel = () => { if (rec.anim === a) rec.anim = null; };
      a.onfinish = () => { if (rec.anim === a) rec.anim = null; };
      return;
    }

    const h0 = p.getBoundingClientRect().height;
    if (show) hide(p, false, find);
    const h = show ? p.getBoundingClientRect().height : h0;
    p.style.overflow = 'hidden';
    a = p.animate(show ? [{ height: '0px' }, { height: `${h}px` }] : [{ height: `${h}px` }, { height: '0px' }], { duration: Math.round(speed(p, '--pf-slide', 220) * (show ? 1 : 180 / 220)), easing: 'ease' });
    rec.anim = a;
    // A cancelled animation must not clear a newer one's bookkeeping.
    const done = () => { if (rec.anim === a) { p.style.overflow = ''; rec.anim = null; } };
    a.oncancel = done;
    a.onfinish = () => { if (!show && rec.anim === a) hide(p, true, find); done(); };
  };

  // ---- remembered state (the visitor's own browser only) ----

  const KEY = 'pufferfish:';
  const DAY = 864e5;
  const storeKey = (w) => `${KEY}${location.pathname}:${w.root.id}`;

  const readStore = (key) => {
    try {
      const v = JSON.parse(localStorage.getItem(key));
      return v && typeof v === 'object' ? v : null;
    } catch (e) {
      return null;
    }
  };

  const writeStore = (key, v) => {
    try { localStorage.setItem(key, JSON.stringify(v)); } catch (e) { /* storage blocked: it works for this visit only */ }
  };

  /** A saved state that is still fresh, or null. */
  const saved = (w) => {
    if (!w.days) return null;
    const v = readStore(storeKey(w));
    return v && v.t && Date.now() - v.t <= w.days * DAY ? v : null;
  };

  /** Remove saved states older than the days they were saved with. */
  const prune = () => {
    try {
      const now = Date.now();
      for (let i = localStorage.length - 1; i >= 0; i -= 1) {
        const k = localStorage.key(i);
        if (k && k.indexOf(KEY) === 0) {
          const v = readStore(k);
          if (!v || !v.t || now - v.t > (v.d || 30) * DAY) localStorage.removeItem(k);
        }
      }
    } catch (e) { /* nothing to prune */ }
  };

  // ---- the address bar ----

  const setHash = (id) => {
    try { history.replaceState(null, '', `#${id}`); } catch (e) { /* not allowed here */ }
  };

  const clearHash = (id) => {
    try {
      if (location.hash === `#${id}`) history.replaceState(null, '', location.pathname + location.search);
    } catch (e) { /* not allowed here */ }
  };

  /** After a panel changes: save it, and keep the address in step when the block asks for that. */
  const persist = (w, x, on, source) => {
    if (w.days && source !== 'init' && source !== 'remember') writeStore(storeKey(w), w.snapshot());
    if (w.hashOn && user(source)) {
      if (on) setHash(x.panel.id);
      else clearHash(x.panel.id);
    }
  };

  const copyText = async (text) => {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch (e) { /* fall through to the old way */ }
    try {
      const t = document.createElement('textarea');
      t.value = text;
      t.setAttribute('readonly', '');
      t.style.cssText = 'position:fixed;opacity:0;top:0';
      document.body.append(t);
      t.select();
      const ok = document.execCommand('copy');
      t.remove();
      return ok;
    } catch (e) {
      return false;
    }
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
      this.effect = effectOf(root, 'slide');
      this.find = root.hasAttribute('data-pf-find') && canFind();
      this.days = parseInt(root.getAttribute('data-pf-remember'), 10) || 0;
      this.hashOn = root.hasAttribute('data-pf-hash');
      this.items = kids(root, 'pf-item').map((item) => ({
        item,
        head: item.querySelector(':scope > .pf-head'),
        btn: item.querySelector(':scope > .pf-head > .pf-btn'),
        panel: item.querySelector(':scope > .pf-body'),
      })).filter((x) => x.btn && x.panel);

      this.items.forEach((x, i) => {
        x.index = i;
        x.btn.addEventListener('click', () => this.toggle(x, 'click'));
        x.btn.addEventListener('keydown', (e) => this.key(e, x));
      });

      this.controls();
      if (root.hasAttribute('data-pf-copylink')) this.links();
      this.restore();
      this.search();
    }

    /** Closed panels are searchable by the browser; when it finds text in one, open it. A browser that can't do that may start them open instead. */
    search() {
      if (!root_has(this.root, 'data-pf-find')) return;
      if (!canFind()) {
        if (root_has(this.root, 'data-pf-expand')) this.items.forEach((x) => { if (!this.isOpen(x)) this.set(x, true); hide(x.panel, false, false); });
        return;
      }
      this.items.forEach((x) => {
        if (!this.isOpen(x)) hide(x.panel, true, true);
        x.panel.addEventListener('beforematch', () => this.open(x, byLink(x.panel) ? 'hash' : 'search'));
      });
    }

    /** Open all / Close all, for blocks that can have several open. */
    controls() {
      const bar = kids(this.root, 'pf-controls')[0];
      if (!bar || !this.multi) return;
      bar.hidden = false;
      const live = bar.querySelector('.pf-live');
      bar.addEventListener('click', (e) => {
        const b = e.target.closest('[data-pf-ctl]');
        if (!b) return;
        const on = b.getAttribute('data-pf-ctl') === 'open';
        this.items.forEach((x) => (on ? this.open(x, 'controls') : this.close(x, 'controls')));
        if (live) {
          live.textContent = '';
          const said = bar.getAttribute(on ? 'data-pf-said-open' : 'data-pf-said-closed') || '';
          setTimeout(() => { live.textContent = said; }, 30);
        }
      });
    }

    /** A copy-link button in each header. */
    links() {
      const tpl = this.root.getAttribute('data-pf-link-label') || 'Copy link to %s';
      const done = this.root.getAttribute('data-pf-link-copied') || 'Link copied';
      const live = document.createElement('span');
      live.className = 'pf-live';
      live.setAttribute('role', 'status');
      this.root.append(live);
      this.items.forEach((x) => {
        if (!x.head) return;
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'pf-link';
        b.setAttribute('aria-label', tpl.replace('%s', labelOf(x)));
        x.head.append(b);
        x.head.classList.add('pf-has-link');
        b.addEventListener('click', async () => {
          const id = x.panel.id;
          const ok = await copyText(`${location.origin}${location.pathname}${location.search}#${id}`);
          if (!ok) setHash(id); // the address bar is the next best thing to copy from
          b.classList.add('pf-copied');
          live.textContent = '';
          setTimeout(() => { live.textContent = ok ? done : ''; }, 30);
          clearTimeout(b.timer);
          b.timer = setTimeout(() => { b.classList.remove('pf-copied'); live.textContent = ''; }, 1800);
        });
      });
    }

    snapshot() {
      return { o: this.items.filter((x) => this.isOpen(x)).map((x) => x.panel.id), t: Date.now(), d: this.days };
    }

    /** Bring back what the visitor had open last time. */
    restore() {
      const v = saved(this);
      if (!v || !Array.isArray(v.o)) return;
      let want = v.o.filter((id) => this.items.some((x) => x.panel.id === id));
      if (!this.multi) want = want.slice(0, 1);
      this.items.forEach((x) => { if (this.isOpen(x) && !want.includes(x.panel.id)) this.close(x, 'remember'); });
      this.items.forEach((x) => { if (!this.isOpen(x) && want.includes(x.panel.id)) this.open(x, 'remember'); });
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
      reveal(x, x.panel, true, this.effect, quiet(source), this.find);
      this.announce('open', x, source);
    }

    close(x, source) {
      if (!this.isOpen(x)) return;
      this.set(x, false);
      reveal(x, x.panel, false, this.effect, quiet(source), this.find);
      pauseMedia(x.panel, this.root);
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
      persist(this, x, name === 'open', source);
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
      this.effect = effectOf(root, 'snap');
      this.find = root.hasAttribute('data-pf-find') && canFind();
      this.days = parseInt(root.getAttribute('data-pf-remember'), 10) || 0;
      this.hashOn = root.hasAttribute('data-pf-hash');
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
      this.restore();
      this.search();
    }

    /** Closed tab panes are searchable by the browser; when it finds text in one, show that tab. */
    search() {
      if (!this.find) return;
      this.items.forEach((x) => {
        if (this.mode !== 'stack' && !this.isOpen(x)) hide(x.panel, true, true);
        x.panel.addEventListener('beforematch', () => this.open(x, byLink(x.panel) ? 'hash' : 'search'));
      });
    }

    snapshot() {
      const x = this.items[this.active];
      return { a: x ? x.panel.id : '', t: Date.now(), d: this.days };
    }

    /** Bring back the tab the visitor had last time. */
    restore() {
      const v = saved(this);
      if (!v || !v.a) return;
      const x = this.items.find((o) => o.panel.id === v.a);
      if (x && !this.isOpen(x)) this.open(x, 'remember');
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
      persist(this, x, open, source);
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
        o.btn.tabIndex = 0;
        o.btn.classList.toggle('pf-active', on);
        o.panel.classList.toggle('pf-active', on);
        if (this.mode !== 'stack') hide(o.panel, !on, this.find);
        if (!on && changed) pauseMedia(o.panel, this.root);
      });
      if (changed && this.effect === 'fade' && !quiet(source) && !reduce.matches && this.mode !== 'stack' && x.panel.animate) {
        if (x.fade) x.fade.cancel();
        x.fade = x.panel.animate([{ opacity: 0 }, { opacity: 1 }], { duration: speed(x.panel, '--pf-fade', 200), easing: 'ease' });
      }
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
      reveal(x, x.panel, on, this.effect, quiet(source), this.find);
      this.active = on ? x.index : (this.active === x.index ? -1 : this.active);
      this.announce(x, on, source);
    }

    /** The open pane, if it has nothing focusable in it, gets a tab stop so keyboard users can reach its text. Closed panes get none. */
    focusables() {
      const tabs = this.mode === 'tabs' || this.mode === 'scroll' || this.mode === 'menu';
      this.items.forEach((x) => {
        if (tabs && x === this.items[this.active] && !x.panel.querySelector(FOCUSABLE)) x.panel.setAttribute('tabindex', '0');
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
          hide(x.panel, false, false);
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
          hide(x.panel, i !== this.active, this.find);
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
        hide(x.panel, !on, this.find);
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
        x.btn.tabIndex = 0;
        this.nav.append(x.btn);
        x.panel.classList.remove('pf-body');
        x.panel.classList.toggle('pf-active', on);
        x.panel.setAttribute('role', 'tabpanel');
        hide(x.panel, !on, this.find);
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
    const el = document.getElementById(id);
    // The id can be a panel's own, or a header (Wayfin gives headers ids), or anything inside a panel.
    let panel = el && el.matches('.pf-body,.pf-pane') ? el : null;
    if (el && !panel) {
      const tab = el.closest('[role="tab"]');
      if (tab && tab.getAttribute('aria-controls')) panel = document.getElementById(tab.getAttribute('aria-controls'));
      const head = !panel && el.closest('.pf-head');
      if (!panel) panel = (head && head.parentElement && head.parentElement.querySelector(':scope > .pf-body')) || el.closest('.pf-body,.pf-pane');
    }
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

  const scrollTo = (hit, block) => {
    requestAnimationFrame(() => {
      const el = hit.x.btn.offsetParent !== null ? hit.x.btn : hit.w.root;
      if (el.scrollIntoView) el.scrollIntoView({ block });
    });
  };

  /** Lower case, accents removed, so "cafe" finds "Café". */
  const fold = (t) => String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

  /**
   * Smart Search puts the words searched for in a highlight= value: base64 of a JSON list. Joomla can also leave it after
   * an #anchor (page#id?highlight=...), so both places are read.
   */
  const terms = () => {
    const raw = new URLSearchParams(location.search).get('highlight')
      || new URLSearchParams(location.hash.indexOf('?') > -1 ? location.hash.slice(location.hash.indexOf('?')) : '').get('highlight');
    if (!raw) return [];
    try {
      const bin = atob(raw.replace(/-/g, '+').replace(/_/g, '/').replace(/ /g, '+'));
      const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0));
      const list = JSON.parse(new TextDecoder().decode(bytes));
      return (Array.isArray(list) ? list : [])
        .filter((t) => typeof t === 'string')
        .map((t) => fold(t).trim())
        .filter((t) => t.length > 1)
        .slice(0, 10);
    } catch (e) {
      return [];
    }
  };

  const HIGHLIGHT_CAP = 8;

  /** Open the panels (or the tab) whose text holds a searched-for word, a block at a time, outer blocks first. */
  const highlight = () => {
    const list = terms();
    if (!list.length) return null;
    let opened = 0;
    let firstHit = null;
    document.querySelectorAll('.pf[data-pf-highlight]').forEach((root) => {
      const w = registry.get(root);
      if (!w) return;
      const all = root.getAttribute('data-pf-highlight') === 'all' && w instanceof Accordion;
      const hits = w.items.filter((x) => {
        const text = fold(`${labelOf(x)} ${x.panel.textContent}`);
        return list.some((t) => text.indexOf(t) > -1);
      });
      (all ? hits : hits.slice(0, 1)).forEach((x) => {
        if (opened >= HIGHLIGHT_CAP) return;
        if (!w.isOpen(x)) { open(x.panel.id, 'search'); opened += 1; }
        if (!firstHit) firstHit = { w, x };
      });
    });
    return firstHit;
  };

  /** A #panel-id in the address opens that panel (and the ones around it) and scrolls to it. Other anchors are left alone. */
  const arrive = () => {
    let id = '';
    try { id = decodeURIComponent(location.hash.slice(1).split('?')[0]); } catch (e) { return false; }
    const hit = id ? find(id) : null;
    if (!hit) return false;
    open(id, 'hash');
    scrollTo(hit, 'start');
    return true;
  };

  /**
   * A click on a link to a panel on this page. We take it from here, so a template's own smooth-scroll script (which
   * counts its own header height and ignores a block's offset) can't scroll over the result. Wayfin's menu has its own
   * handler, and a click another script already cancelled is left alone.
   */
  const linkClick = (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target && e.target.closest ? e.target.closest('a[href*="#"]') : null;
    if (!a || a.target || a.hasAttribute('download') || a.closest('.wf-link,.wf-sep')) return;
    let u;
    try { u = new URL(a.getAttribute('href'), location.href); } catch (x) { return; }
    if (u.origin + u.pathname + u.search !== location.origin + location.pathname + location.search || u.hash.length < 2) return;
    let id = '';
    try { id = decodeURIComponent(u.hash.slice(1).split('?')[0]); } catch (x) { return; }
    const hit = find(id);
    if (!hit) return;
    e.preventDefault();
    e.stopPropagation();
    if (location.hash !== u.hash) history.pushState(null, '', u.hash);
    open(id, 'hash');
    scrollTo(hit, 'start');
  };

  /** On arrival a link to a panel wins; otherwise the words from a search result decide. */
  const land = () => {
    if (arrive()) return;
    const hit = highlight();
    if (hit) scrollTo(hit, 'center');
  };

  /**
   * A click in the Wayfin menu (or its separators, or resuming where the visitor left off) lands on a panel: open it, then settle the
   * scroll once it has grown. Stepping with the keys ([ and ]) doesn't open anything, so it can't pop open every panel on the way.
   */
  const jumped = (e) => {
    const d = e.detail || {};
    if (!d.id || (d.via !== 'menu' && d.via !== 'separator' && d.via !== 'resume')) return;
    const hit = find(d.id);
    if (!hit) return;
    const was = hit.w.isOpen(hit.x);
    open(d.id, 'wayfin');
    const el = document.getElementById(d.id);
    if (!el || was) return;
    setTimeout(() => el.scrollIntoView({ block: 'start', behavior: reduce.matches ? 'auto' : 'smooth' }), reduce.matches ? 0 : 260);
  };

  /*=== Tips: tooltips (hover and focus) and toggletips (a button; click, Enter or Space) ===*/
  const GAP = 8;
  const MARGIN = 8;
  const OPPOSITE = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };

  let tipOpen = null;
  let lastInput = 'mouse';

  const tipOf = (el) => {
    const w = el && el.closest ? el.closest('.pf-tipw[data-pf-tip]') : null;
    if (!w) return null;
    if (!w.pfTip) {
      w.pfTip = {
        w,
        kind: w.getAttribute('data-pf-tip'),
        trigger: w.querySelector(':scope > .pf-tipt'),
        bubble: w.querySelector(':scope > .pf-tip'),
        live: w.querySelector(':scope > .pf-live'),
        timer: 0,
        shown: false,
      };
    }
    return w.pfTip.trigger && w.pfTip.bubble ? w.pfTip : null;
  };

  const tipEvent = (t, name) => t.w.dispatchEvent(new CustomEvent(`pufferfish:${name}`, { bubbles: true, detail: { id: t.bubble.id, kind: t.kind, word: t.trigger.textContent } }));

  /** Put the bubble beside the word: the side asked for, flipped when it won't fit, then nudged back inside the window. */
  const placeTip = (t) => {
    const b = t.bubble;
    b.style.visibility = 'hidden';
    b.style.left = '0px';
    b.style.top = '0px';
    const bw = b.offsetWidth;
    const bh = b.offsetHeight;
    const vw = document.documentElement.clientWidth;
    const vh = document.documentElement.clientHeight;
    const rtl = getComputedStyle(t.trigger).direction === 'rtl';
    let pos = ((t.w.className.match(/\bpf-tp-(top|bottom|start|end)\b/) || [])[1]) || 'top';
    if (pos === 'start') pos = rtl ? 'right' : 'left';
    else if (pos === 'end') pos = rtl ? 'left' : 'right';

    // A word that wraps onto two lines has two boxes: the bubble goes by the first for top and sides, the last for bottom.
    const rects = t.trigger.getClientRects();
    if (!rects.length) {
      hideTip(t, false);
      return;
    }
    const first = rects[0];
    const last = rects[rects.length - 1];
    const room = (side, r) => ({ top: r.top, bottom: vh - r.bottom, left: r.left, right: vw - r.right })[side];
    const need = (side) => (side === 'top' || side === 'bottom' ? bh : bw) + GAP;
    const pick = (side) => (side === 'bottom' ? last : first);
    if (room(pos, pick(pos)) < need(pos) && room(OPPOSITE[pos], pick(OPPOSITE[pos])) >= need(pos)) pos = OPPOSITE[pos];

    const r = pick(pos);
    let x;
    let y;
    if (pos === 'top' || pos === 'bottom') {
      x = r.left + r.width / 2 - bw / 2;
      y = pos === 'top' ? r.top - bh - GAP : r.bottom + GAP;
    } else {
      y = r.top + r.height / 2 - bh / 2;
      x = pos === 'left' ? r.left - bw - GAP : r.right + GAP;
    }
    x = Math.max(MARGIN, Math.min(x, vw - bw - MARGIN));
    y = Math.max(MARGIN, Math.min(y, vh - bh - MARGIN));
    b.style.left = `${Math.round(x)}px`;
    b.style.top = `${Math.round(y)}px`;
    b.style.visibility = '';
    b.setAttribute('data-pf-side', pos);
  };

  const showTip = (t) => {
    clearTimeout(t.timer);
    if (t.shown) return;
    if (tipOpen && tipOpen !== t) hideTip(tipOpen, false);
    t.shown = true;
    tipOpen = t;
    t.bubble.hidden = false;
    t.bubble.classList.add('pf-on');
    t.w.classList.add('pf-tipopen');
    if (t.kind === 'toggle') {
      t.trigger.setAttribute('aria-expanded', 'true');
      // The live region is filled a moment after the bubble shows, so a screen reader announces it as new.
      setTimeout(() => {
        if (t.shown && t.live) t.live.textContent = t.bubble.textContent;
      }, 60);
    }
    placeTip(t);
    tipEvent(t, 'tipopen');
  };

  const hideTip = (t, refocus) => {
    clearTimeout(t.timer);
    if (!t.shown) return;
    t.shown = false;
    if (tipOpen === t) tipOpen = null;
    t.bubble.classList.remove('pf-on');
    t.bubble.hidden = true;
    t.bubble.style.left = '';
    t.bubble.style.top = '';
    t.w.classList.remove('pf-tipopen');
    if (t.kind === 'toggle') {
      t.trigger.setAttribute('aria-expanded', 'false');
      if (t.live) t.live.textContent = '';
    }
    if (refocus) t.trigger.focus();
    tipEvent(t, 'tipclose');
  };

  const laterHide = (t, ms) => {
    clearTimeout(t.timer);
    t.timer = setTimeout(() => hideTip(t, false), ms);
  };

  let tipFrame = 0;
  const replaceTip = () => {
    if (!tipOpen || tipFrame) return;
    tipFrame = requestAnimationFrame(() => {
      tipFrame = 0;
      if (tipOpen) placeTip(tipOpen);
    });
  };

  const tipsOn = () => {
    document.addEventListener('pointerdown', (e) => {
      lastInput = e.pointerType || 'mouse';
      if (tipOpen && !tipOpen.w.contains(e.target)) hideTip(tipOpen, false);
    }, true);

    document.addEventListener('keydown', (e) => {
      lastInput = 'keyboard';
      if (e.key !== 'Escape' || !tipOpen) return;
      const t = tipOpen;
      // Esc closes it without moving focus, except a toggletip where focus is inside: that goes back to its button.
      hideTip(t, t.kind === 'toggle' && t.w.contains(document.activeElement) && document.activeElement !== t.trigger);
    });

    // Hover opens a tooltip (not a toggletip); leaving starts a short timer, so the pointer can cross onto the bubble.
    document.addEventListener('pointerover', (e) => {
      if (e.pointerType !== 'mouse') return;
      const t = tipOf(e.target);
      if (!t || t.kind !== 'tip') return;
      clearTimeout(t.timer);
      if (!t.shown) t.timer = setTimeout(() => showTip(t), 90);
    });

    document.addEventListener('pointerout', (e) => {
      if (e.pointerType !== 'mouse') return;
      const t = tipOf(e.target);
      if (!t || t.kind !== 'tip') return;
      if (e.relatedTarget && t.w.contains(e.relatedTarget)) return;
      // Keyboard focus keeps it open: it stays until focus leaves, the visitor presses Esc, or the pointer has left and focus is elsewhere.
      if (t.kbFocus && t.w.contains(document.activeElement)) return;
      laterHide(t, 160);
    });

    document.addEventListener('focusin', (e) => {
      const t = tipOf(e.target);
      if (!t) {
        if (tipOpen && tipOpen.kind === 'tip') hideTip(tipOpen, false);
        return;
      }
      // A tap focuses the word too; the click that follows decides, so focus alone doesn't open it for touch.
      if (t.kind === 'tip' && e.target === t.trigger && lastInput !== 'touch' && lastInput !== 'pen') {
        t.kbFocus = lastInput === 'keyboard';
        showTip(t);
      }
    });

    document.addEventListener('focusout', (e) => {
      const t = tipOf(e.target);
      if (!t || (e.relatedTarget && t.w.contains(e.relatedTarget))) return;
      // Leaving the word closes a tooltip; a toggletip closes when focus leaves its word and bubble.
      if (t.kind === 'toggle' && !e.relatedTarget && lastInput !== 'keyboard') return;
      t.kbFocus = false;
      hideTip(t, false);
    });

    document.addEventListener('click', (e) => {
      const t = tipOf(e.target);
      if (!t || e.target.closest('.pf-tip a')) return;
      if (e.target.closest('.pf-tip')) return;
      if (t.kind === 'toggle') {
        if (t.shown) hideTip(t, false);
        else showTip(t);
      } else if (lastInput === 'touch' || lastInput === 'pen') {
        if (t.shown) hideTip(t, false);
        else showTip(t);
      }
    });

    window.addEventListener('scroll', replaceTip, { capture: true, passive: true });
    window.addEventListener('resize', replaceTip, { passive: true });

    // A panel that closes or a tab that changes can take the word away; drop the bubble when its word is gone.
    const check = () => setTimeout(() => {
      if (tipOpen && !tipOpen.trigger.getClientRects().length) hideTip(tipOpen, false);
    }, 320);
    document.addEventListener('pufferfish:close', check);
    document.addEventListener('pufferfish:tab', check);
  };

  window.Pufferfish = { version: '0.12.1', init, open, close, toggle, tips: { show: (el) => { const t = tipOf(el); if (t) showTip(t); }, hide: (el) => { const t = tipOf(el); if (t) hideTip(t, false); } } };

  const boot = () => {
    init();
    prune();
    land();
    window.addEventListener('hashchange', arrive);
    document.addEventListener('click', linkClick, true);
    document.addEventListener('wayfin:jump', jumped);
    tipsOn();
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
