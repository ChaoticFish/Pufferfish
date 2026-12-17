/*! Pufferfish editor button 0.13.1 | Chaotic Fish Design | GPL-2.0-or-later */
// Builds the tags for a Pufferfish accordion or tabs block: pick a type, list the panels,
// set the options, then Insert or Copy.
// Style: the shared CFD editor popup (claude/cfd-editor-popup-style.md), prefix pfp-.
// Colours read --bs-* (Bootstrap sites) then the unprefixed names Joomla's Atum admin
// template uses (--body-bg etc.), so the popup follows Atum's dark mode.
import { JoomlaEditorButton } from 'editor-api';

const P = 'pfp';
const KEY = 'PLG_EDITORS-XTD_PUFFERFISH_JS_';
const OPTS = (window.Joomla && Joomla.getOptions('plg_editors_xtd_pufferfish')) || {};

const EN = {
  TITLE: 'Insert accordion, tabs, or tooltip',
  CLOSE: 'Close',
  INTRO: 'Choose accordion, tabs, or tooltip, then set the options. Accordions and tabs get placeholder text for you to replace.',
  TYPE: 'What to insert',
  TYPE_ACCORDION: 'Accordion',
  TYPE_TABS: 'Tabs',
  TYPE_TIP: 'Tooltip',
  SEC_TIP: 'Tooltip',
  TIP_WORD: 'Word or phrase',
  TIP_WORD_HINT: 'What visitors hover over, focus, or tap.',
  TIP_TEXT: 'Tip text',
  TIP_TEXT_HINT: 'Plain text. You can use <em>, <strong>, and <a href=...>. A link makes it a click-to-open tip.',
  TIP_FROM: 'Or take the text from an article',
  TIP_FROM_HINT: 'An id, alias, or category-alias/article-alias, then optionally : and a field, such as glossary/rto:excerpt. Leave the tip text empty.',
  TIP_POS: 'Opens on',
  TIP_POS_TOP: 'Above the word',
  TIP_POS_BOTTOM: 'Below the word',
  TIP_POS_START: 'Before the word (left)',
  TIP_POS_END: 'After the word (right)',
  TIP_CLICK: 'Open on click only, not on hover',
  TIP_CLICK_HINT: 'The word becomes a button that opens on click, Enter, or Space. A tip with a link does this on its own.',
  ERR_TIPWORD: 'Give it a word or phrase, without { or }.',
  ERR_TIPTEXT: "The text can't contain { or }.",
  ERR_TIPFROM: 'Use an id, alias, or category-alias/article-alias, then optionally : and fields.',
  ERR_TIPBOTH: 'Use the tip text or an article, not both. Nothing is inserted until one is empty.',
  FIND: 'Choose an article…',
  FIND_PLACEHOLDER: 'Title, alias, or id',
  FIND_AS: 'Fill in as',
  FIND_AS_ID: 'Id',
  FIND_AS_ALIAS: 'Alias',
  FIND_LOADING: 'Searching…',
  FIND_NONE: 'No articles found.',
  FIND_FAILED: "Couldn't search. You can still type the reference.",
  FIND_SET: 'Filled in: %s',
  PICK_TITLE: 'Select an article',
  PICK_SEARCH: 'Search by title, alias, or id',
  PICK_COL_TITLE: 'Title',
  PICK_COL_CATEGORY: 'Category',
  PICK_COL_STATUS: 'Status',
  PICK_COL_MODIFIED: 'Last modified',
  PICK_COL_ID: 'ID',
  PICK_PUBLISHED: 'Published',
  PICK_UNPUBLISHED: 'Unpublished',
  PICK_ARCHIVED: 'Archived',
  PICK_RANGE: '%1 to %2 of %3',
  PICK_PREV: 'Previous',
  PICK_NEXT: 'Next',
  PICK_SELECT: 'Select',
  TIP_FIRST: 'Type the word and its tip text (or an article) first.',
  SEC_PANELS: 'Sections',
  SEC_BLOCK: 'Block',
  SEC_STYLE: 'Style',
  SEC_BEHAVIOR: 'Behavior',
  SECTION_DEFAULT: 'Section %d',
  PANEL_TITLE: 'Panel title',
  TAB_TITLE: 'Tab title',
  TITLE_HINT: 'Plain text.',
  PANEL_ID: 'Id (optional)',
  PANEL_ID_HINT: 'Letters, digits, - and _. Lets a link like #id open this section.',
  PANEL_ACCENT: 'Accent color (optional)',
  PANEL_OPEN: 'Starts open',
  ADD_PANEL: 'Add panel',
  ADD_TAB: 'Add tab',
  UPDATE_PANEL: 'Update panel',
  UPDATE_TAB: 'Update tab',
  CANCEL_EDIT: 'Cancel edit',
  EDIT: 'Edit',
  REMOVE: 'Remove',
  MOVE_UP: 'Move up',
  MOVE_DOWN: 'Move down',
  OPEN_MARK: 'open',
  LIST_EMPTY: 'No sections yet. Add at least one.',
  NAME: 'Name',
  NAME_HINT: 'Optional. Letters, digits, - and _. Starts each section id, and lets {/accordion name} close this exact block.',
  LOOK: 'Look',
  SITE_DEFAULT: 'Site default',
  SITE_DEFAULT_OF: 'Site default (%s)',
  DENSITY: 'Density',
  ROUND: 'Corners',
  ICON: 'Icon',
  ACCENT: 'Accent color',
  ACCENT_HINT: 'A hex color (#05b5c3), teal, orange, purple, yellow, or a Bootstrap name like primary.',
  CLASS: 'Extra classes',
  CLASS_HINT: 'Separate with spaces. Handy for telling nested blocks apart.',
  D_COMPACT: 'Compact',
  D_COZY: 'Cozy',
  D_ROOMY: 'Roomy',
  R_NONE: 'Square',
  R_SM: 'Small',
  R_MD: 'Medium',
  R_PILL: 'Pill',
  I_CHEVRON: 'Chevron',
  I_PLUS: 'Plus',
  I_CARET: 'Caret',
  I_FISH: 'Fish',
  ICONCUSTOM: 'Custom icon',
  ICONCUSTOM_HINT: 'Optional, replaces the icon above. FontAwesome classes (fa-solid fa-star) or an image from the media folder (img:images/icons/star.svg).',
  ICONPOS: 'Icon position',
  ICONPOS_START: 'Start',
  ICONPOS_END: 'End',
  ROTATE: 'Turn the icon when opened',
  OFFSET: 'Scroll offset (pixels)',
  OFFSET_HINT: 'Space left above a panel when a link scrolls to it. 0 to 500.',
  I_NONE: 'None',
  MODE: 'Open sections',
  MODE_SINGLE: 'One at a time',
  MODE_MULTI: 'Several at once',
  OPEN: 'Starting state',
  OPEN_AS_SET: 'As set on each section',
  OPEN_NONE: 'All closed',
  OPEN_ALL: 'All open',
  HEADING: 'Heading level',
  POS: 'Tab strip',
  POS_TOP: 'Top',
  POS_START: 'Start (side)',
  POS_END: 'End (side)',
  ALIGN: 'Tab alignment',
  ALIGN_START: 'Start',
  ALIGN_CENTER: 'Center',
  ALIGN_END: 'End',
  ALIGN_FILL: 'Fill the row',
  MANUAL: 'Manual activation',
  MANUAL_HINT: 'Arrow keys only move focus; Enter or Space picks the tab.',
  PHONE: 'On a phone',
  PHONE_ACCORDION: 'Accordion',
  PHONE_SCROLL: 'Swipe row',
  PHONE_MENU: 'Drop-down menu',
  PHONE_STACK: 'Stacked',
  BP: 'Phone breakpoint (px)',
  BP_HINT: '320 to 1920.',
  LABEL: 'Label',
  LABEL_HINT: 'A name read by screen readers.',
  ANIM: 'Reveal effect',
  ANIM_SLIDE: 'Slide',
  ANIM_FADE: 'Fade',
  ANIM_SNAP: 'Snap (instant)',
  ANIM_SPARKLES: 'Sparkles',
  SEC_ARTICLES: 'Articles as a source',
  FROM: 'Pull the whole block from articles',
  FROM_HINT: 'Ids, aliases or category-alias/article-alias, separated by commas, or cat:category-alias for a category. When this is filled in, the block is one tag and the sections list is not used.',
  FIELDS: 'Fields to show',
  FIELDS_HINT: 'title, intro, fulltext, body, excerpt, image, link or field:name, joined with +. Empty means body.',
  ORDER: 'Category order',
  ORDER_ORDERING: 'Article order',
  ORDER_DATE: 'Newest first',
  ORDER_TITLE: 'Title',
  LIMIT: 'Most articles from a category',
  PANEL_FROM: 'From an article',
  PANEL_FROM_HINT: 'An id, alias or category-alias/article-alias, then optionally : and fields (12:intro+fulltext). Leave the title empty to use the article title.',
  ERR_FROM: 'Use ids, aliases, category-alias/article-alias or cat:category-alias, separated by commas.',
  ERR_FIELDS: 'Use title, intro, fulltext, body, excerpt, image, link or field:name, joined with +.',
  ERR_LIMIT: 'Use a number from 1 to 50.',
  ERR_PANEL_FROM: 'Use an id, alias or category-alias/article-alias, then optionally : and fields.',
  WAYFIN: 'In the Wayfin menu',
  W_ON: 'List the titles',
  W_GROUP: 'List under a group label',
  W_OFF: 'Keep out of the menu',
  W_TABS: 'One item per tab (tab sets)',
  REMEMBER: 'Remember what the visitor opened',
  HASH: 'Update the address when opened',
  SEARCH: 'Search opens closed sections',
  NUMBERED: 'Number the sections',
  CONTROLS: 'Open all / Close all buttons',
  CONTROLS_HINT: 'Only for sections that can be open together (Several at once).',
  COPYLINK: 'Copy-link button on each section',
  FLAG_ON: 'On',
  FLAG_OFF: 'Off',
  BADGE: 'Badge',
  BADGE_HINT: 'A short label beside the title, like New. Up to 24 characters.',
  ERR_BADGE: "Can't contain { } | or quotes, and stays under 25 characters.",
  PRINT_OFF: "Don't open every section when printing",
  ERR_NAME: 'Use letters, digits, - and _ only. Left out until fixed.',
  ERR_ACCENT: 'Not a color Pufferfish knows. Left out until fixed.',
  ERR_CLASS: 'Class names use letters, digits, - and _, and start with a letter. Left out until fixed.',
  ERR_LABEL: "Can't contain { } | or quotes. Left out until fixed.",
  ERR_BP: 'Use a number from 320 to 1920. Left out until fixed.',
  ERR_ICONCUSTOM: 'Use FontAwesome classes starting with fa, or img:images/... ending in svg, png, webp, jpg, gif or avif. Left out until fixed.',
  ERR_OFFSET: 'Use a whole number from 0 to 500. Left out until fixed.',
  ERR_TITLE_EMPTY: 'Give it a title.',
  ERR_TITLE_CHARS: "A title can't contain { or }.",
  ERR_ID: 'Use letters, digits, - and _ only.',
  ERR_ID_DUP: 'Another section already uses that id.',
  PLACEHOLDER: 'Section text here.',
  YOUR_TAG: 'Your tags',
  ADD_FIRST: 'Add at least one section first.',
  COPY: 'Copy',
  COPIED: 'Copied',
  COPY_FAILED: "Couldn't copy. Select the tags and copy them by hand.",
  RESET: 'Reset',
  CANCEL: 'Cancel',
  INSERT: 'Insert',
  PLUGIN_OFF: "The Content - Pufferfish plugin isn't enabled, so tags will show as plain text until it is.",
  INSERT_COPIED: "Couldn't insert automatically; the tags are on your clipboard, paste them into the editor.",
  INSERT_FAILED: "Couldn't insert the tags:",
};

const t = (k) => {
  const v = window.Joomla && Joomla.Text ? Joomla.Text._(KEY + k) : '';
  return v && v !== KEY + k ? v : EN[k];
};

const LOOKS = ['boxed', 'simple', 'line', 'cards', 'pills', 'cleanchaos', 'appropriatechaos', 'dark', 'bare'];
/** A tip can also wear the bubble look. */
const TIP_LOOKS = [...LOOKS, 'bubble'];
const ACCENT_NAMES = ['teal', 'orange', 'purple', 'yellow', 'primary', 'secondary', 'success', 'danger', 'warning', 'info', 'dark', 'light'];

// ---- the tag builder (pure: no DOM) ----

const ID_RE = /^[a-z0-9_-]+$/;
const NAME_RE = /^[A-Za-z0-9_-]+$/;

export const iconOk = (v) => /^fa[a-z0-9-]*( [a-z0-9-]+)*$/i.test(v) || /^img:images\/[A-Za-z0-9_ ./-]+\.(svg|png|webp|jpe?g|gif|avif)$/i.test(v) && !v.includes('..');

export const accentOk = (v) => {
  const s = String(v).trim().toLowerCase();
  return /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/.test(s) || ACCENT_NAMES.includes(s);
};

const FIELD_NAMES = ['title', 'intro', 'fulltext', 'body', 'excerpt', 'image', 'link'];
const REF_RE = /^(?:\d+|[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)?)$/;

/** A whole-block from= list, normalised, or null when anything in it is not a reference. */
export const cleanFrom = (v) => {
  const parts = String(v || '').split(',').map((x) => x.trim()).filter(Boolean);
  if (!parts.length) return '';
  return parts.every((x) => REF_RE.test(x) || /^cat:[A-Za-z0-9_-]+$/i.test(x)) ? parts.join(',') : null;
};

/** A fields list (a+b), normalised, or null when a name is not known. */
export const cleanFields = (v) => {
  const parts = String(v || '').split(/[+,\s]+/).map((x) => x.trim().toLowerCase()).filter(Boolean);
  if (!parts.length) return '';
  return parts.every((x) => FIELD_NAMES.includes(x) || /^field:[a-z0-9_-]+$/.test(x)) ? [...new Set(parts)].join('+') : null;
};

/** A panel's from=: REF or REF:fields, normalised, or null when it is not valid. */
export const cleanPanelFrom = (v) => {
  const s = String(v || '').trim();
  if (!s) return '';
  const i = s.indexOf(':');
  const ref = i < 0 ? s : s.slice(0, i);
  if (!REF_RE.test(ref)) return null;
  if (i < 0) return ref;
  const f = cleanFields(s.slice(i + 1));
  return f === null ? null : (f ? `${ref}:${f}` : ref);
};

const quote = (v) => (/[\s,|]/.test(v) ? `"${v}"` : v);
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

export const defaultOpts = () => ({
  mode: '', open: '', h: '', density: '', round: '', icon: '', iconcustom: '', iconpos: '', rotate: '', offset: '', accent: '', class: '',
  pos: '', align: '', manual: false, phone: '', bp: '', label: '', anim: '', printOff: false,
  remember: '', hash: '', numbered: '', search: '', controls: '', copylink: '', wayfin: '',
  from: '', fields: '', order: '', limit: '',
});

export const defaultState = (type = 'accordion') => ({
  type,
  name: '',
  look: '',
  panels: [1, 2, 3].map((n) => ({ title: t('SECTION_DEFAULT').replace('%d', String(n)), id: '', accent: '', badge: '', from: '', open: false })),
  opts: defaultOpts(),
  tip: { word: '', text: '', from: '', look: '', pos: '', click: false, accent: '', class: '' },
});

/** The tags for a state: { text, html, errors }. errors maps a field key to true. */
const TIP_POS = ['top', 'bottom', 'start', 'end'];

/** The {tip} tag for a tooltip state: { text, html, errors }. Empty text until there is a word and some text (or an article). */
export function buildTip(state) {
  const o = state.tip || {};
  const errors = {};
  const word = String(o.word || '').replace(/\s+/g, ' ').trim();
  const text = String(o.text || '').replace(/\s+/g, ' ').trim();
  const from = cleanPanelFrom(o.from);
  if (word && /[{}]/.test(word)) errors.tipword = true;
  if (/[{}]/.test(text)) errors.tiptext = true;
  if (from === null) errors.tipfrom = true;
  if (text && from) errors.tipboth = true;

  const opts = [];
  if (TIP_POS.includes(o.pos)) opts.push(`pos=${o.pos}`);
  if (o.click) opts.push('click');
  if (TIP_LOOKS.includes(o.look)) opts.push(`look=${o.look}`);
  const accent = String(o.accent || '').trim();
  if (accent) { if (accentOk(accent)) opts.push(`accent=${accent.toLowerCase()}`); else errors.accent = true; }
  const cls = String(o.class || '').trim().replace(/\s+/g, ' ');
  if (cls) { if (cls.split(' ').every((c) => /^[A-Za-z_][A-Za-z0-9_-]*$/.test(c))) opts.push(`class=${quote(cls)}`); else errors.class = true; }

  const none = { text: '', html: '', errors };
  if (!word || errors.tipword || errors.tiptext || errors.tipfrom || errors.tipboth || (!text && !from)) return none;

  const w = word.replace(/\|/g, '\\|');
  const tag = from
    ? `{tip ${w}|from=${from}${opts.length ? `,${opts.join(',')}` : ''}}`
    : `{tip ${w}|${text.replace(/\|/g, '\\|')}${opts.length ? `|${opts.join(',')}` : ''}}`;

  return { text: tag, html: esc(tag), errors };
}

export function buildTag(state) {
  if (state.type === 'tip') return buildTip(state);
  const tabs = state.type === 'tabs';
  const kind = tabs ? 'tabs' : 'accordion';
  const item = tabs ? 'tab' : 'panel';
  const o = state.opts;
  const errors = {};
  const opts = [];

  let name = String(state.name || '').trim();
  if (name && !NAME_RE.test(name)) { errors.name = true; name = ''; }

  if (!tabs && (o.mode === 'multi' || o.mode === 'single')) opts.push(o.mode);
  if (!tabs && (o.open === 'none' || o.open === 'all')) opts.push(`open=${o.open}`);
  if (o.h) opts.push(`h=${o.h}`);
  if (o.density) opts.push(`density=${o.density}`);
  if (o.round) opts.push(`round=${o.round}`);
  const iconCustom = String(o.iconcustom || '').trim().replace(/\s+/g, ' ');
  if (iconCustom) { if (iconOk(iconCustom) && iconCustom.length <= 80) opts.push(`icon=${quote(iconCustom)}`); else errors.iconcustom = true; }
  else if (o.icon) opts.push(`icon=${o.icon}`);
  if (o.iconpos === 'start' || o.iconpos === 'end') opts.push(`iconpos=${o.iconpos}`);
  const offset = String(o.offset || '').trim();
  if (offset) { if (/^\d{1,3}$/.test(offset) && Number(offset) <= 500) opts.push(`offset=${offset}`); else errors.offset = true; }

  const accent = String(o.accent || '').trim();
  if (accent) { if (accentOk(accent)) opts.push(`accent=${accent.toLowerCase()}`); else errors.accent = true; }

  const cls = String(o.class || '').trim().replace(/\s+/g, ' ');
  if (cls) { if (cls.split(' ').every((c) => /^[A-Za-z_][A-Za-z0-9_-]*$/.test(c))) opts.push(`class=${quote(cls)}`); else errors.class = true; }

  const label = String(o.label || '').trim();
  if (label) { if (/[{}|"']/.test(label)) errors.label = true; else opts.push(`label=${quote(label)}`); }

  const anims = tabs ? ['fade', 'snap', 'sparkles'] : ['slide', 'fade', 'snap', 'sparkles'];
  if (anims.includes(o.anim)) opts.push(`anim=${o.anim}`);
  if ((tabs ? ['on', 'group', 'off', 'tabs'] : ['on', 'group', 'off']).includes(o.wayfin)) opts.push(`wayfin=${o.wayfin}`);
  const flag = (key, on) => {
    if (!on) return;
    if (o[key] === 'on') opts.push(key);
    else if (o[key] === 'off') opts.push(`no${key}`);
  };
  flag('remember', true);
  flag('hash', true);
  flag('numbered', true);
  flag('search', true);
  flag('controls', !tabs);
  flag('copylink', !tabs);
  flag('rotate', true);
  if (o.printOff) opts.push('print=off');

  // Articles as the whole source: one tag, no sections list.
  const fromList = cleanFrom(o.from);
  if (fromList === null) errors.from = true;
  const wholeFrom = !!fromList;
  if (wholeFrom) {
    opts.push(`from=${quote(fromList)}`);
    const f = cleanFields(o.fields);
    if (f === null) errors.fields = true; else if (f) opts.push(`fields=${f}`);
    if (['ordering', 'date', 'title'].includes(o.order)) opts.push(`order=${o.order}`);
    const lim = String(o.limit || '').trim();
    if (lim) { if (/^\d+$/.test(lim) && +lim >= 1 && +lim <= 50) opts.push(`limit=${+lim}`); else errors.limit = true; }
  } else if (String(o.fields || '').trim() && cleanFields(o.fields) === null) {
    errors.fields = true;
  }

  if (tabs) {
    if (o.pos) opts.push(`pos=${o.pos}`);
    if (o.align) opts.push(`align=${o.align}`);
    if (o.manual) opts.push('manual');
    if (o.phone) opts.push(`phone=${o.phone}`);
    const bp = String(o.bp || '').trim();
    if (bp) { const n = Number(bp); if (/^\d+$/.test(bp) && n >= 320 && n <= 1920) opts.push(`bp=${n}`); else errors.bp = true; }
  }

  const look = LOOKS.includes(state.look) ? state.look : '';
  const head = kind + (name ? ` ${name}` : '') + (opts.length ? `:${opts.join(',')}` : '') + (look ? `|${look}` : '');
  const lines = [`{${head}}`];
  const placeholder = t('PLACEHOLDER');
  const body = [];

  if (wholeFrom) {
    return { text: `{${head}}`, html: esc(`{${head}}`), errors };
  }

  state.panels.forEach((p) => {
    const bits = [];
    const pf = cleanPanelFrom(p.from);
    if (pf === null) errors.panelFrom = true;
    if (pf) bits.push(`from=${pf}`);
    if (p.id) bits.push(`id=${p.id}`);
    if (p.open) bits.push('open');
    if (p.accent) bits.push(`accent=${p.accent.toLowerCase()}`);
    const badge = String(p.badge || '').trim();
    if (badge) {
      if (/[{}|"']/.test(badge) || badge.length > 24) errors.badge = true;
      else bits.push(`badge=${quote(badge)}`);
    }
    const title = String(p.title).replace(/\|/g, '\\|');
    lines.push(`{${item}${title ? ` ${title}` : ''}${bits.length ? `|${bits.join(',')}` : ''}}`);
    if (!pf) lines.push(placeholder);
    body.push(title);
  });

  lines.push(`{/${kind}${name ? ` ${name}` : ''}}`);

  const text = state.panels.length ? lines.join('\n') : '';
  // Plain lines, one per tag (no <p> wrappers). Only &, < and > are escaped, since the editor takes this as HTML.
  const html = state.panels.length ? lines.map(esc).join('\n') : '';

  return { text, html, errors };
}

// ---- styles (the shared CFD popup CSS, prefix pfp) ----

const CSS_TEXT = `.pfp{background:var(--bs-body-bg,var(--body-bg,#fff));border:1px solid var(--bs-border-color,var(--border-color,#ccc));border-radius:6px;box-shadow:0 10px 40px rgba(0,0,0,.25);color:var(--bs-body-color,var(--body-color,#212529));font-family:inherit;max-height:min(90vh,860px);max-width:640px;padding:0;width:92%}
.pfp[open]{display:flex;flex-direction:column}
.pfp::backdrop{background:rgba(0,0,0,.45)}
.pfp *{box-sizing:border-box}
.pfp-head{align-items:center;display:flex;gap:12px;justify-content:space-between;padding:1.25rem 1.25rem .75rem}
.pfp-head h3{color:inherit;font-size:1.1rem;font-weight:600;margin:0}
.pfp-x{align-items:center;background:none;border:0;border-radius:6px;color:inherit;cursor:pointer;display:flex;flex:none;font-size:1.4rem;height:32px;justify-content:center;line-height:1;opacity:.6;padding:0;width:32px}
.pfp-x:hover,.pfp-x:focus-visible{background:var(--bs-tertiary-bg,var(--tertiary-bg,rgba(0,0,0,.06)));opacity:1}
.pfp-body{display:flex;flex:1;flex-direction:column;gap:.75rem;min-height:0;overflow-y:auto;padding:0 1.25rem 1rem}
.pfp-note{background:var(--bs-warning-bg-subtle,var(--warning-bg-subtle,#fff3cd));border-radius:6px;color:var(--bs-warning-text-emphasis,var(--warning-text-emphasis,#664d03));font-size:.88em;margin:0;padding:.6rem .8rem}
.pfp-find{align-items:center;display:flex;flex-wrap:wrap;gap:6px;margin-top:.35rem}
.pfp-find select{flex:0 0 6rem;width:auto}
.pfp-pick{max-width:860px}
.pfp-tablewrap{max-height:50vh;overflow:auto}
.pfp-table{border-collapse:collapse;width:100%}
.pfp-table th,.pfp-table td{border-bottom:1px solid var(--bs-border-color,var(--border-color,#ccc));padding:.35rem .5rem;text-align:start;vertical-align:top}
.pfp-table th[aria-sort=ascending]>button::after{content:" ▲"}
.pfp-table th[aria-sort=descending]>button::after{content:" ▼"}
.pfp-sortbtn{background:none;border:0;color:inherit;cursor:pointer;font:inherit;font-weight:600;padding:0}
.pfp-pager{align-items:center;display:flex;gap:12px;justify-content:space-between;margin-top:.5rem}
.pfp-found-btn{background:none;border:0;color:var(--bs-link-color,var(--link-color,#0d6efd));cursor:pointer;display:block;font:inherit;padding:0;text-align:start;text-decoration:underline}
.pfp-hint{color:var(--bs-secondary-color,var(--secondary-color,#6c757d));font-size:.85em;margin:0}
.pfp-sec{background:none;border:1px solid var(--bs-border-color,var(--border-color,#dee2e6));border-radius:6px;margin:0;padding:0}
.pfp-sec>summary{align-items:center;color:inherit;cursor:pointer;display:flex;font-size:.95em;font-weight:600;gap:.5rem;list-style:none;padding:.65rem .9rem;user-select:none}
.pfp-sec>summary~*{margin-top:0}
.pfp-sec>summary::-webkit-details-marker{display:none}
.pfp-sec>summary::before{content:"▸";display:inline-block;font-size:.8em;opacity:.6;transition:transform .15s}
.pfp-sec[open]>summary::before{transform:rotate(90deg)}
.pfp-sec[open]>summary{border-bottom:1px solid var(--bs-border-color,var(--border-color,#dee2e6))}
.pfp-count{background:#05b5c3;border-radius:999px;color:#fff;font-size:.72rem;font-weight:700;line-height:1.5;padding:0 .5rem}
.pfp-grid{display:grid;gap:.9rem 1rem;grid-template-columns:repeat(2,minmax(0,1fr));padding:.9rem}
.pfp-field{display:flex;flex-direction:column;gap:.3rem;min-width:0}
.pfp-field[hidden],.pfp-sec[hidden]{display:none}
.pfp-wide{grid-column:1/-1}
.pfp-field>label{font-size:.92em;font-weight:600;margin:0}
.pfp-check{align-items:center;flex-direction:row;flex-wrap:wrap;gap:.2rem .5rem}
.pfp-check>label{font-weight:400}
.pfp-check input{flex:none;height:1.05em;margin:0;width:1.05em}
.pfp-check .pfp-hint{flex-basis:100%;padding-left:1.55em}
.pfp-changed>label::after{color:#05b5c3;content:" •";font-weight:700}
.pfp-types{display:flex;gap:1.25rem}
.pfp-types label{align-items:center;display:flex;font-weight:600;gap:.4rem;margin:0}
.pfp-types input{height:1.05em;margin:0;width:1.05em}
.pfp-pl{display:flex;flex-direction:column;gap:.6rem;padding:.9rem}
.pfp-pl-list{counter-reset:pl;display:flex;flex-direction:column;gap:.25rem;margin:0;padding:0}
.pfp-pl-list li{align-items:center;counter-increment:pl;display:flex;gap:.25rem;list-style:none}
.pfp-pl-list li::before{color:var(--bs-secondary-color,var(--secondary-color,#6c757d));content:counter(pl);font-size:.85em;font-variant-numeric:tabular-nums;min-width:1.4em}
.pfp-pl-list li.is-editing .pfp-pl-name{font-weight:700}
.pfp-pl-list .btn{line-height:1;padding:.15rem .4rem}
.pfp-pl-name{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pfp-pl-flag{background:var(--bs-tertiary-bg,var(--tertiary-bg,#f1f3f5));border-radius:999px;color:var(--bs-secondary-color,var(--secondary-color,#6c757d));font-size:.72rem;margin-left:.4rem;padding:0 .45rem}
.pfp-pl-form{border-top:1px solid var(--bs-border-color,var(--border-color,#dee2e6));display:grid;gap:.9rem 1rem;grid-template-columns:repeat(2,minmax(0,1fr));padding-top:.9rem}
.pfp-pl-actions{display:flex;gap:.5rem;grid-column:1/-1}
.pfp-tagbar{align-items:center;display:flex;gap:.5rem;justify-content:space-between}
.pfp-tagbox{border-top:1px solid var(--bs-border-color,var(--border-color,#dee2e6));display:flex;flex-direction:column;gap:.35rem;padding:.75rem 1.25rem}
.pfp-tag{background:#1b1b2b;border-radius:6px;color:#f5f7ff;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:.82rem;margin:0;max-height:7em;overflow:auto;overflow-wrap:anywhere;padding:.6rem .75rem;white-space:pre-wrap}
.pfp .btn-outline-secondary:not(:hover):not(:active){color:var(--bs-body-color,var(--body-color,#212529))}
.pfp-err{color:var(--bs-danger-text-emphasis,var(--danger-text-emphasis,#a33));font-size:.85em;margin:0}
.pfp-err[hidden]{display:none}
.pfp-foot{align-items:center;display:flex;flex-wrap:wrap;gap:8px;padding:0 1.25rem 1.25rem}
.pfp-foot .btn{white-space:nowrap}
.pfp-foot .pfp-reset{margin-right:auto;padding-left:0;padding-right:0}
@media (max-width: 560px) {
  .pfp-grid,
  .pfp-pl-form {
    grid-template-columns: 1fr;
  }
  .pfp-foot .pfp-reset {
    flex-basis: 100%;
    text-align: left;
  }
  .pfp-foot .btn:not(.pfp-reset) {
    flex: 1;
  }
}
@media (prefers-reduced-motion: reduce) {
  .pfp-sec > summary::before {
    transition: none;
  }
}`;

function injectStyle() {
  if (document.getElementById(`${P}-style`)) return;
  const s = document.createElement('style');
  s.id = `${P}-style`;
  s.textContent = CSS_TEXT;
  document.head.append(s);
}

function el(tag, attrs = {}, ...children) {
  const node = document.createElement(tag);
  Object.entries(attrs).forEach(([k, v]) => {
    if (v === false || v === null || v === undefined) return;
    if (k === 'class') node.className = v;
    else if (k === 'text') node.textContent = v;
    else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
    else node.setAttribute(k, v === true ? '' : v);
  });
  children.flat().forEach((c) => c !== null && c !== undefined && c !== false && node.append(c));
  return node;
}

let uid = 0;
const nextId = (p) => `${P}-${p}-${(uid += 1)}`;

/** The reference an article is picked by: its id, or its alias (with the category alias when the alias isn't unique). */
function articleRef(a, mode) {
  if (mode === 'alias' && a.alias) return a.alias_unique || !a.category_alias ? a.alias : `${a.category_alias}/${a.alias}`;
  return String(a.id);
}

/** The article chooser: a dialog with a search box, a table you can sort by clicking a heading, and pages. Resolves with the article picked, or null. */
function articlePicker() {
  return new Promise((resolve) => {
    const st = { q: '', sort: 'modified', dir: 'desc', page: 1 };
    let picked = null;
    let timer = null;
    let aborter = null;
    const titleId = nextId('pt');
    const search = el('input', { type: 'search', class: 'form-control form-control-sm', id: nextId('ps'), autocomplete: 'off', 'aria-label': t('PICK_SEARCH'), placeholder: t('PICK_SEARCH') });
    const status = el('p', { class: `${P}-hint`, role: 'status' });
    const body = el('tbody');
    const cols = [['title', 'PICK_COL_TITLE'], ['category', 'PICK_COL_CATEGORY'], ['state', 'PICK_COL_STATUS'], ['modified', 'PICK_COL_MODIFIED'], ['id', 'PICK_COL_ID']];
    const ths = cols.map(([key, label]) => {
      const b = el('button', { type: 'button', class: `${P}-sortbtn`, text: t(label) });
      b.addEventListener('click', () => {
        if (st.sort === key) st.dir = st.dir === 'asc' ? 'desc' : 'asc';
        else { st.sort = key; st.dir = key === 'modified' || key === 'id' ? 'desc' : 'asc'; }
        st.page = 1;
        load();
      });
      return { key, th: el('th', { scope: 'col' }, b) };
    });
    const prev = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', text: t('PICK_PREV') });
    const next = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', text: t('PICK_NEXT') });
    const range = el('span', { class: `${P}-hint`, role: 'status' });
    const close = el('button', { type: 'button', class: `${P}-x`, 'aria-label': t('CLOSE'), text: '×' });
    const dlg = el('dialog', { class: `${P} ${P}-pick`, 'aria-labelledby': titleId },
      el('div', { class: `${P}-head` }, el('h3', { id: titleId, text: t('PICK_TITLE') }), close),
      el('div', { class: `${P}-body` }, search, status,
        el('div', { class: `${P}-tablewrap` }, el('table', { class: `${P}-table` }, el('thead', {}, el('tr', {}, ths.map((x) => x.th))), body)),
        el('div', { class: `${P}-pager` }, prev, range, next)));
    const stateName = (n) => (n === 1 ? t('PICK_PUBLISHED') : n === 2 ? t('PICK_ARCHIVED') : t('PICK_UNPUBLISHED'));
    const render = (d) => {
      ths.forEach((x) => { if (x.key === st.sort) x.th.setAttribute('aria-sort', st.dir === 'asc' ? 'ascending' : 'descending'); else x.th.removeAttribute('aria-sort'); });
      body.replaceChildren();
      const items = Array.isArray(d.items) ? d.items : [];
      status.textContent = items.length ? '' : t('FIND_NONE');
      items.forEach((a) => {
        const sel = el('button', { type: 'button', class: `${P}-found-btn`, text: a.title });
        sel.addEventListener('click', () => { picked = a; dlg.close(); });
        body.append(el('tr', {},
          el('td', {}, sel, el('span', { class: `${P}-hint`, text: a.alias })),
          el('td', { text: a.category || '' }), el('td', { text: stateName(a.state) }),
          el('td', { text: String(a.modified || '').slice(0, 10) }), el('td', { text: String(a.id) })));
      });
      const total = Number(d.total) || 0;
      const limit = Number(d.limit) || 20;
      const from = total ? (st.page - 1) * limit + 1 : 0;
      range.textContent = t('PICK_RANGE').replace('%1', String(from)).replace('%2', String(Math.min(total, st.page * limit))).replace('%3', String(total));
      prev.disabled = st.page <= 1;
      next.disabled = st.page * limit >= total;
    };
    const load = () => {
      if (aborter) aborter.abort();
      aborter = new AbortController();
      status.textContent = t('FIND_LOADING');
      const qs = `q=${encodeURIComponent(st.q)}&sort=${st.sort}&dir=${st.dir}&page=${st.page}`;
      fetch(`${OPTS.endpoint}&${qs}&${encodeURIComponent(OPTS.token)}=1`, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: aborter.signal })
        .then((r) => r.json().then((j) => { if (!r.ok || j.success === false) throw new Error(j.message || `HTTP ${r.status}`); return j; }))
        .then((j) => render(Array.isArray(j.data) && j.data[0] && !Array.isArray(j.data[0]) ? j.data[0] : { items: [], total: 0 }))
        .catch((err) => { if (err.name === 'AbortError') return; body.replaceChildren(); status.textContent = t('FIND_FAILED'); });
    };
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => { st.q = search.value.trim(); st.page = 1; load(); }, 250); });
    search.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    prev.addEventListener('click', () => { st.page -= 1; load(); });
    next.addEventListener('click', () => { st.page += 1; load(); });
    close.addEventListener('click', () => dlg.close());
    dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
    // Esc closes only this chooser; the popup under it stays open.
    dlg.addEventListener('cancel', (e) => e.stopPropagation());
    dlg.addEventListener('close', () => { if (aborter) aborter.abort(); dlg.remove(); resolve(picked); });
    (document.querySelector('dialog.pfp[open]') || document.body).append(dlg);
    dlg.showModal();
    search.focus();
    load();
  });
}

/**
 * The "Choose an article" button for a reference field: opens the chooser and fills the field with the pick.
 * append: add to a comma list (the block's from=); otherwise replace the reference and keep any :fields after it.
 * Returns null when the server gave no search address.
 */
function finder(target, { append = false } = {}) {
  if (!OPTS.endpoint || !OPTS.token) return null;
  const btn = el('button', { type: 'button', class: `btn btn-sm btn-outline-secondary ${P}-findbtn`, text: t('FIND') });
  const asSel = el('select', { class: 'form-select form-select-sm', 'aria-label': t('FIND_AS') },
    el('option', { value: 'id', text: t('FIND_AS_ID') }), el('option', { value: 'alias', text: t('FIND_AS_ALIAS') }));
  const status = el('span', { class: `${P}-hint`, role: 'status' });
  btn.addEventListener('click', async () => {
    const a = await articlePicker();
    if (!a) { btn.focus(); return; }
    const ref = articleRef(a, asSel.value);
    const cur = target.value.trim();
    if (append) target.value = cur ? `${cur},${ref}` : ref;
    else target.value = ref + (cur.includes(':') ? cur.slice(cur.indexOf(':')) : '');
    target.dispatchEvent(new Event('input', { bubbles: true }));
    status.textContent = t('FIND_SET').replace('%s', ref);
    btn.focus();
  });
  return el('div', { class: `${P}-find` }, btn, asSel, status);
}

async function copyText(text) {
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch (e) {
    return false;
  }
}

function section(label, open, ...content) {
  const count = el('span', { class: `${P}-count`, hidden: true });
  const box = el('details', { class: `${P}-sec`, open }, el('summary', {}, label, count), ...content);
  return { box, count };
}

function openDialog() {
  injectStyle();

  return new Promise((resolve) => {
    const state = defaultState('accordion');
    const D = OPTS.defaults || {};
    let editing = -1;
    let copyTimer = null;
    const titleId = nextId('title');
    const fields = []; // every option field: { wrap, key, input, forType, sync(), changed() }

    const siteOpt = (value, label) => el('option', { value, text: label });
    const siteLabel = (v) => (v ? t('SITE_DEFAULT_OF').replace('%s', v) : t('SITE_DEFAULT'));

    // A labelled option control wired to state.opts[key].
    const optField = (key, label, control, { forType = '', hint = '', wide = false, bool = false, extra = null } = {}) => {
      const wrap = el('div', { class: `${P}-field${bool ? ` ${P}-check` : ''}${wide ? ` ${P}-wide` : ''}`, 'data-for': forType || false },
        bool ? control : null,
        el('label', { for: control.id, text: label }),
        bool ? null : control,
        hint ? el('p', { class: `${P}-hint`, text: hint }) : null,
        extra,
        el('p', { class: `${P}-err`, hidden: true }));
      const f = { wrap, key, input: control, forType, err: wrap.querySelector(`.${P}-err`) };
      f.read = () => (bool ? control.checked : control.value);
      f.sync = () => { if (bool) control.checked = !!state.opts[key]; else control.value = state.opts[key]; };
      fields.push(f);
      return wrap;
    };

    const select = (items) => el('select', { class: 'form-select form-select-sm', id: nextId('sel') }, items.map(([v, l]) => siteOpt(v, l)));
    const text = (extra = {}) => el('input', { type: 'text', class: 'form-control form-control-sm', id: nextId('in'), autocomplete: 'off', ...extra });
    const check = () => el('input', { type: 'checkbox', class: 'form-check-input', id: nextId('cb') });

    // ---- type ----
    const typeRadios = ['accordion', 'tabs', 'tip'].map((v) => {
      const id = nextId('type');
      return { v, id, input: el('input', { type: 'radio', class: 'form-check-input', name: `${P}-type`, id, value: v, checked: v === 'accordion' }) };
    });
    const typeBox = el('div', { class: `${P}-field` },
      el('div', { class: `${P}-types`, role: 'radiogroup', 'aria-label': t('TYPE') },
        typeRadios.map((r) => el('label', { for: r.id }, r.input, t({ tabs: 'TYPE_TABS', tip: 'TYPE_TIP' }[r.v] || 'TYPE_ACCORDION')))));

    // ---- panel list builder ----
    const list = el('ol', { class: `${P}-pl-list`, 'aria-label': t('SEC_PANELS') });
    const listEmpty = el('p', { class: `${P}-hint`, text: t('LIST_EMPTY') });
    const pTitle = text({ placeholder: '' });
    const pId = text();
    const pAccent = text({ list: nextId('acc') });
    const accList = el('datalist', { id: pAccent.getAttribute('list') }, ACCENT_NAMES.map((a) => el('option', { value: a })));
    const pBadge = text();
    const pBadgeErr = el('p', { class: `${P}-err`, hidden: true });
    const pFrom = text({ placeholder: '12:intro+fulltext' });
    const pFromErr = el('p', { class: `${P}-err`, hidden: true });
    const pOpen = check();
    const pTitleErr = el('p', { class: `${P}-err`, hidden: true });
    const pIdErr = el('p', { class: `${P}-err`, hidden: true });
    const pAccErr = el('p', { class: `${P}-err`, hidden: true });
    const pTitleLabel = el('label', { for: pTitle.id });
    const addBtn = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary' });
    const cancelEditBtn = el('button', { type: 'button', class: 'btn btn-sm btn-link', text: t('CANCEL_EDIT'), hidden: true });
    const form = el('div', { class: `${P}-pl-form` },
      el('div', { class: `${P}-field ${P}-wide` }, pTitleLabel, pTitle, el('p', { class: `${P}-hint`, text: t('TITLE_HINT') }), pTitleErr),
      el('div', { class: `${P}-field` }, el('label', { for: pId.id, text: t('PANEL_ID') }), pId, el('p', { class: `${P}-hint`, text: t('PANEL_ID_HINT') }), pIdErr),
      el('div', { class: `${P}-field` }, el('label', { for: pAccent.id, text: t('PANEL_ACCENT') }), pAccent, accList, pAccErr),
      el('div', { class: `${P}-field` }, el('label', { for: pBadge.id, text: t('BADGE') }), pBadge, el('p', { class: `${P}-hint`, text: t('BADGE_HINT') }), pBadgeErr),
      el('div', { class: `${P}-field ${P}-wide` }, el('label', { for: pFrom.id, text: t('PANEL_FROM') }), pFrom, el('p', { class: `${P}-hint`, text: t('PANEL_FROM_HINT') }), finder(pFrom), pFromErr),
      el('div', { class: `${P}-field ${P}-check ${P}-wide` }, pOpen, el('label', { for: pOpen.id, text: t('PANEL_OPEN') })),
      el('div', { class: `${P}-pl-actions` }, addBtn, cancelEditBtn));
    const panels = section(t('SEC_PANELS'), true, el('div', { class: `${P}-pl` }, list, listEmpty, form));

    // ---- block and options ----
    const nameIn = text();
    const lookSel = select([['', siteLabel('')], ...LOOKS.map((l) => [l, l])]);
    const modeSel = select([['', siteLabel('')], ['single', t('MODE_SINGLE')], ['multi', t('MODE_MULTI')]]);
    const openSel = select([['', t('OPEN_AS_SET')], ['none', t('OPEN_NONE')], ['all', t('OPEN_ALL')]]);
    const hSel = select([['', siteLabel('')], ...[2, 3, 4, 5, 6].map((n) => [String(n), `h${n}`])]);
    const densSel = select([['', siteLabel('')], ['compact', t('D_COMPACT')], ['cozy', t('D_COZY')], ['roomy', t('D_ROOMY')]]);
    const roundSel = select([['', siteLabel('')], ['none', t('R_NONE')], ['sm', t('R_SM')], ['md', t('R_MD')], ['pill', t('R_PILL')]]);
    const iconSel = select([['', siteLabel('')], ['chevron', t('I_CHEVRON')], ['plus', t('I_PLUS')], ['caret', t('I_CARET')], ['fish', t('I_FISH')], ['none', t('I_NONE')]]);
    const iconCustomIn = text({ placeholder: 'fa-solid fa-star' });
    const iconPosSel = select([['', siteLabel('')], ['start', t('ICONPOS_START')], ['end', t('ICONPOS_END')]]);
    const offsetIn = text({ inputmode: 'numeric', placeholder: D.offset || '0' });
    const accentIn = text({ list: pAccent.getAttribute('list'), placeholder: D.accent || '' });
    const classIn = text();
    const posSel = select([['', siteLabel('')], ['top', t('POS_TOP')], ['start', t('POS_START')], ['end', t('POS_END')]]);
    const alignSel = select([['', siteLabel('')], ['start', t('ALIGN_START')], ['center', t('ALIGN_CENTER')], ['end', t('ALIGN_END')], ['fill', t('ALIGN_FILL')]]);
    const manualCb = check();
    const phoneSel = select([['', siteLabel('')], ['accordion', t('PHONE_ACCORDION')], ['scroll', t('PHONE_SCROLL')], ['menu', t('PHONE_MENU')], ['stack', t('PHONE_STACK')]]);
    const bpIn = text({ inputmode: 'numeric', placeholder: D.bp ? String(D.bp) : '768' });
    const labelIn = text();
    const flagSel = () => select([['', siteLabel('')], ['on', t('FLAG_ON')], ['off', t('FLAG_OFF')]]);
    const animSel = select([['', siteLabel('')], ['slide', t('ANIM_SLIDE')], ['fade', t('ANIM_FADE')], ['snap', t('ANIM_SNAP')], ['sparkles', t('ANIM_SPARKLES')]]);
    const wayfinSel = select([['', siteLabel('')], ['on', t('W_ON')], ['group', t('W_GROUP')], ['off', t('W_OFF')], ['tabs', t('W_TABS')]]);
    const rememberSel = flagSel();
    const hashSel = flagSel();
    const numberedSel = flagSel();
    const searchSel = flagSel();
    const controlsSel = flagSel();
    const copylinkSel = flagSel();
    const rotateSel = flagSel();
    const printCb = check();

    const nameField = el('div', { class: `${P}-field` }, el('label', { for: nameIn.id, text: t('NAME') }), nameIn, el('p', { class: `${P}-hint`, text: t('NAME_HINT') }), el('p', { class: `${P}-err`, hidden: true }));
    const lookField = el('div', { class: `${P}-field` }, el('label', { for: lookSel.id, text: t('LOOK') }), lookSel);
    const block = section(t('SEC_BLOCK'), true, el('div', { class: `${P}-grid` }, nameField, lookField));

    const style = section(t('SEC_STYLE'), false, el('div', { class: `${P}-grid` },
      optField('density', t('DENSITY'), densSel),
      optField('round', t('ROUND'), roundSel),
      optField('icon', t('ICON'), iconSel),
      optField('iconcustom', t('ICONCUSTOM'), iconCustomIn, { hint: t('ICONCUSTOM_HINT'), wide: true }),
      optField('iconpos', t('ICONPOS'), iconPosSel),
      optField('rotate', t('ROTATE'), rotateSel),
      optField('accent', t('ACCENT'), accentIn, { hint: t('ACCENT_HINT') }),
      optField('class', t('CLASS'), classIn, { hint: t('CLASS_HINT'), wide: true })));

    const behavior = section(t('SEC_BEHAVIOR'), false, el('div', { class: `${P}-grid` },
      optField('mode', t('MODE'), modeSel, { forType: 'accordion' }),
      optField('open', t('OPEN'), openSel, { forType: 'accordion' }),
      optField('h', t('HEADING'), hSel),
      optField('pos', t('POS'), posSel, { forType: 'tabs' }),
      optField('align', t('ALIGN'), alignSel, { forType: 'tabs' }),
      optField('phone', t('PHONE'), phoneSel, { forType: 'tabs' }),
      optField('bp', t('BP'), bpIn, { forType: 'tabs', hint: t('BP_HINT') }),
      optField('manual', t('MANUAL'), manualCb, { forType: 'tabs', bool: true, hint: t('MANUAL_HINT'), wide: true }),
      optField('label', t('LABEL'), labelIn, { hint: t('LABEL_HINT'), wide: true }),
      optField('anim', t('ANIM'), animSel),
      optField('numbered', t('NUMBERED'), numberedSel),
      optField('remember', t('REMEMBER'), rememberSel),
      optField('hash', t('HASH'), hashSel),
      optField('search', t('SEARCH'), searchSel),
      optField('wayfin', t('WAYFIN'), wayfinSel),
      optField('controls', t('CONTROLS'), controlsSel, { forType: 'accordion', hint: t('CONTROLS_HINT') }),
      optField('copylink', t('COPYLINK'), copylinkSel, { forType: 'accordion' }),
      optField('offset', t('OFFSET'), offsetIn, { hint: t('OFFSET_HINT') }),
      optField('printOff', t('PRINT_OFF'), printCb, { bool: true, wide: true })));

    const fromIn = text({ placeholder: '12, returns-policy, cat:press' });
    const fieldsIn = text({ placeholder: D.fields || 'body' });
    const orderSel = select([['', t('ORDER_ORDERING')], ['date', t('ORDER_DATE')], ['title', t('ORDER_TITLE')]]);
    const limitIn = text({ inputmode: 'numeric', placeholder: '20' });
    const articles = section(t('SEC_ARTICLES'), false, el('div', { class: `${P}-grid` },
      optField('from', t('FROM'), fromIn, { hint: t('FROM_HINT'), wide: true, extra: finder(fromIn, { append: true }) }),
      optField('fields', t('FIELDS'), fieldsIn, { hint: t('FIELDS_HINT'), wide: true }),
      optField('order', t('ORDER'), orderSel),
      optField('limit', t('LIMIT'), limitIn)));

    // ---- tooltip ----
    const tipFields = []; // { key, control, err, bool }
    const tipField = (key, label, control, { hint = '', wide = false, bool = false, extra = null } = {}) => {
      const err = el('p', { class: `${P}-err`, hidden: true });
      const wrap = el('div', { class: `${P}-field${bool ? ` ${P}-check` : ''}${wide ? ` ${P}-wide` : ''}` },
        bool ? control : null,
        el('label', { for: control.id, text: label }),
        bool ? null : control,
        hint ? el('p', { class: `${P}-hint`, text: hint }) : null,
        extra,
        err);
      tipFields.push({ key, control, err, bool });
      return wrap;
    };
    const tipWordIn = text();
    const tipTextIn = el('textarea', { class: 'form-control form-control-sm', id: nextId('in'), rows: '2', autocomplete: 'off' });
    const tipFromIn = text({ placeholder: 'glossary/rto:excerpt' });
    const tipLookSel = select([['', siteLabel('')], ...TIP_LOOKS.map((l) => [l, l])]);
    const tipPosSel = select([['', siteLabel('')], ['top', t('TIP_POS_TOP')], ['bottom', t('TIP_POS_BOTTOM')], ['start', t('TIP_POS_START')], ['end', t('TIP_POS_END')]]);
    const tipClickCb = check();
    const tipAccentIn = text({ list: pAccent.getAttribute('list'), placeholder: D.accent || '' });
    const tipClassIn = text();
    const tip = section(t('SEC_TIP'), true, el('div', { class: `${P}-grid` },
      tipField('word', t('TIP_WORD'), tipWordIn, { hint: t('TIP_WORD_HINT'), wide: true }),
      tipField('text', t('TIP_TEXT'), tipTextIn, { hint: t('TIP_TEXT_HINT'), wide: true }),
      tipField('from', t('TIP_FROM'), tipFromIn, { hint: t('TIP_FROM_HINT'), wide: true, extra: finder(tipFromIn) }),
      tipField('look', t('LOOK'), tipLookSel),
      tipField('pos', t('TIP_POS'), tipPosSel),
      tipField('accent', t('ACCENT'), tipAccentIn, { hint: t('ACCENT_HINT') }),
      tipField('class', t('CLASS'), tipClassIn, { hint: t('CLASS_HINT') }),
      tipField('click', t('TIP_CLICK'), tipClickCb, { bool: true, hint: t('TIP_CLICK_HINT'), wide: true })));

    // Site defaults shown as the empty choice's label (rule 16).
    const tabsMode = () => state.type === 'tabs';
    const setSiteLabels = () => {
      const set = (sel, v) => { sel.options[0].textContent = siteLabel(v); };
      set(lookSel, tabsMode() ? D.tabsLook : D.look);
      set(tipLookSel, D.tipLook);
      set(tipPosSel, D.tipPos || 'top');
      set(modeSel, D.mode);
      set(hSel, D.heading ? `h${D.heading}` : '');
      set(densSel, D.density);
      set(roundSel, D.round);
      set(iconSel, D.icon);
      set(iconPosSel, D.iconpos);
      set(posSel, 'top');
      set(alignSel, D.align);
      set(phoneSel, D.phone);
      const flagLabel = (v) => (v === 'on' ? t('FLAG_ON') : t('FLAG_OFF'));
      set(animSel, tabsMode() ? D.tabsAnim : D.anim);
      set(wayfinSel, D.wayfin ? t({ on: 'W_ON', group: 'W_GROUP', off: 'W_OFF' }[D.wayfin] || 'W_ON') : '');
      const tabsOpt = wayfinSel.querySelector('option[value="tabs"]');
      tabsOpt.hidden = !tabsMode();
      tabsOpt.disabled = !tabsMode();
      if (!tabsMode() && state.opts.wayfin === 'tabs') { state.opts.wayfin = ''; wayfinSel.value = ''; }
      [['remember', rememberSel], ['hash', hashSel], ['numbered', numberedSel], ['search', searchSel], ['controls', controlsSel], ['copylink', copylinkSel], ['rotate', rotateSel]]
        .forEach(([k, sel]) => set(sel, D[k] ? flagLabel(D[k]) : ''));
      // Tabs have no slide.
      const slideOpt = animSel.querySelector('option[value="slide"]');
      slideOpt.hidden = tabsMode();
      slideOpt.disabled = tabsMode();
      if (tabsMode() && state.opts.anim === 'slide') { state.opts.anim = ''; animSel.value = ''; }
    };

    // ---- tag strip and footer ----
    const tagPre = el('pre', { class: `${P}-tag`, id: nextId('tag'), tabindex: '0', role: 'region', 'aria-label': t('YOUR_TAG') });
    const copyBtn = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', text: t('COPY'), disabled: true });
    const copyMsg = el('p', { class: `${P}-err`, role: 'status', hidden: true });
    const live = el('span', { class: 'visually-hidden', 'aria-live': 'polite' });
    const resetBtn = el('button', { type: 'button', class: `btn btn-link btn-sm ${P}-reset`, text: t('RESET') });
    const cancelBtn = el('button', { type: 'button', class: 'btn btn-outline-secondary', text: t('CANCEL') });
    const insertBtn = el('button', { type: 'button', class: 'btn btn-primary', text: t('INSERT'), disabled: true });
    const closeBtn = el('button', { type: 'button', class: `${P}-x`, 'aria-label': t('CLOSE'), text: '×' });

    const dialog = el('dialog', { class: P, 'aria-labelledby': titleId },
      el('div', { class: `${P}-head` }, el('h3', { id: titleId, text: t('TITLE') }), closeBtn),
      el('div', { class: `${P}-body` },
        el('p', { class: `${P}-hint`, text: t('INTRO') }),
        OPTS.pluginEnabled === false ? el('p', { class: `${P}-hint ${P}-note`, text: t('PLUGIN_OFF') }) : null,
        typeBox, panels.box, block.box, style.box, behavior.box, articles.box, tip.box),
      el('div', { class: `${P}-tagbox` },
        el('div', { class: `${P}-tagbar` }, el('span', { class: `${P}-hint`, text: t('YOUR_TAG') }), copyBtn),
        tagPre, copyMsg, live),
      el('div', { class: `${P}-foot` }, resetBtn, cancelBtn, insertBtn));

    // ---- rendering ----
    const noun = () => (tabsMode() ? 'TAB' : 'PANEL');

    const renderList = () => {
      list.replaceChildren();
      state.panels.forEach((p, i) => {
        const btn = (label, glyph, cb, dis) => el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', 'aria-label': `${label}: ${p.title}`, text: glyph, disabled: dis, onclick: cb });
        list.append(el('li', { class: i === editing ? 'is-editing' : false },
          el('span', { class: `${P}-pl-name` }, p.title || p.from, p.open ? el('span', { class: `${P}-pl-flag`, text: t('OPEN_MARK') }) : null),
          btn(t('MOVE_UP'), '↑', () => move(i, -1), i === 0),
          btn(t('MOVE_DOWN'), '↓', () => move(i, 1), i === state.panels.length - 1),
          btn(t('EDIT'), t('EDIT'), () => startEdit(i)),
          btn(t('REMOVE'), '×', () => remove(i))));
      });
      listEmpty.hidden = state.panels.length > 0;
    };

    const labelText = () => {
      pTitleLabel.textContent = t(`${noun()}_TITLE`);
      addBtn.textContent = editing >= 0 ? t(`UPDATE_${noun()}`) : t(`ADD_${noun()}`);
      cancelEditBtn.hidden = editing < 0;
    };

    const showErr = (node, input, msg) => {
      node.hidden = !msg;
      node.textContent = msg || '';
      input.classList.toggle('is-invalid', !!msg);
    };

    const refresh = () => {
      const tag = buildTag(state);
      const isTip = state.type === 'tip';
      [panels.box, block.box, style.box, behavior.box, articles.box].forEach((b) => { b.hidden = isTip; });
      tip.box.hidden = !isTip;
      const tipErr = { word: tag.errors.tipword && 'ERR_TIPWORD', text: (tag.errors.tiptext && 'ERR_TIPTEXT') || (tag.errors.tipboth && 'ERR_TIPBOTH'), from: tag.errors.tipfrom && 'ERR_TIPFROM', accent: tag.errors.accent && 'ERR_ACCENT', class: tag.errors.class && 'ERR_CLASS' };
      tipFields.forEach((f) => {
        const msg = isTip && tipErr[f.key];
        f.control.classList.toggle('is-invalid', !!msg);
        f.err.hidden = !msg;
        f.err.textContent = msg ? t(msg) : '';
      });
      tagPre.textContent = tag.text || t(isTip ? 'TIP_FIRST' : 'ADD_FIRST');
      insertBtn.disabled = !tag.text;
      copyBtn.disabled = !tag.text;

      let changed = 0;
      fields.forEach((f) => {
        const on = tabsMode() ? f.forType !== 'accordion' : f.forType !== 'tabs';
        f.wrap.hidden = !on;
        const v = state.opts[f.key];
        const isSet = !!v;
        f.wrap.classList.toggle(`${P}-changed`, on && isSet);
        const bad = on && tag.errors[f.key];
        f.input.classList.toggle('is-invalid', !!bad);
        f.err.hidden = !bad;
        f.err.textContent = bad ? t(`ERR_${f.key.toUpperCase()}`) : '';
      });
      const styleKeys = ['density', 'round', 'icon', 'iconcustom', 'iconpos', 'rotate', 'accent', 'class'];
      const behKeys = tabsMode()
        ? ['h', 'pos', 'align', 'phone', 'bp', 'manual', 'label', 'anim', 'numbered', 'remember', 'hash', 'search', 'wayfin', 'offset', 'printOff']
        : ['mode', 'open', 'h', 'label', 'anim', 'numbered', 'remember', 'hash', 'search', 'wayfin', 'controls', 'copylink', 'offset', 'printOff'];
      const n = (keys) => keys.filter((k) => state.opts[k]).length;
      const setCount = (sec, v) => { sec.count.hidden = !v; sec.count.textContent = v ? String(v) : ''; };
      setCount(style, n(styleKeys));
      setCount(behavior, n(behKeys));
      setCount(articles, n(['from', 'fields', 'order', 'limit']));
      setCount(block, (state.name ? 1 : 0) + (state.look ? 1 : 0));
      setCount(panels, state.panels.length);

      nameIn.classList.toggle('is-invalid', !!tag.errors.name);
      const nameErr = nameField.querySelector(`.${P}-err`);
      nameErr.hidden = !tag.errors.name;
      nameErr.textContent = tag.errors.name ? t('ERR_NAME') : '';
      setSiteLabels();
      labelText();
      renderList();
    };

    // ---- panel list actions ----
    const clearForm = () => {
      editing = -1;
      pTitle.value = ''; pId.value = ''; pAccent.value = ''; pBadge.value = ''; pFrom.value = ''; pOpen.checked = false;
      showErr(pFromErr, pFrom, ''); showErr(pTitleErr, pTitle, ''); showErr(pIdErr, pId, ''); showErr(pAccErr, pAccent, ''); showErr(pBadgeErr, pBadge, '');
    };

    const move = (i, d) => {
      const j = i + d;
      if (j < 0 || j >= state.panels.length) return;
      [state.panels[i], state.panels[j]] = [state.panels[j], state.panels[i]];
      if (editing === i) editing = j; else if (editing === j) editing = i;
      refresh();
    };

    const remove = (i) => {
      state.panels.splice(i, 1);
      if (editing === i) clearForm(); else if (editing > i) editing -= 1;
      refresh();
    };

    const startEdit = (i) => {
      const p = state.panels[i];
      editing = i;
      pTitle.value = p.title; pId.value = p.id; pAccent.value = p.accent; pBadge.value = p.badge || ''; pFrom.value = p.from || ''; pOpen.checked = p.open;
      refresh();
      pTitle.focus();
    };

    const submitPanel = () => {
      const title = pTitle.value.replace(/\s+/g, ' ').trim();
      const id = pId.value.trim().toLowerCase();
      const accent = pAccent.value.trim();
      const badge = pBadge.value.replace(/\s+/g, ' ').trim();
      const from = pFrom.value.trim();
      let bad = false;
      if (from && cleanPanelFrom(from) === null) { showErr(pFromErr, pFrom, t('ERR_PANEL_FROM')); bad = true; }
      else showErr(pFromErr, pFrom, '');
      if (!title && from && cleanPanelFrom(from) !== null) showErr(pTitleErr, pTitle, '');
      else if (!title) { showErr(pTitleErr, pTitle, t('ERR_TITLE_EMPTY')); bad = true; }
      else if (/[{}]/.test(title)) { showErr(pTitleErr, pTitle, t('ERR_TITLE_CHARS')); bad = true; }
      else showErr(pTitleErr, pTitle, '');
      if (id && !ID_RE.test(id)) { showErr(pIdErr, pId, t('ERR_ID')); bad = true; }
      else if (id && state.panels.some((p, i) => i !== editing && p.id === id)) { showErr(pIdErr, pId, t('ERR_ID_DUP')); bad = true; }
      else showErr(pIdErr, pId, '');
      if (accent && !accentOk(accent)) { showErr(pAccErr, pAccent, t('ERR_ACCENT')); bad = true; }
      else showErr(pAccErr, pAccent, '');
      if (badge && (/[{}|"']/.test(badge) || badge.length > 24)) { showErr(pBadgeErr, pBadge, t('ERR_BADGE')); bad = true; }
      else showErr(pBadgeErr, pBadge, '');
      if (bad) return;

      const rec = { title, id, accent: accent.toLowerCase(), badge, from: cleanPanelFrom(from) || '', open: pOpen.checked };
      // Tabs, and an accordion that isn't "several at once", start with one open at most.
      if (rec.open && (tabsMode() || state.opts.mode !== 'multi')) state.panels.forEach((p) => { p.open = false; });
      if (editing >= 0) state.panels[editing] = rec; else state.panels.push(rec);
      clearForm();
      refresh();
      pTitle.focus();
    };

    addBtn.addEventListener('click', submitPanel);
    cancelEditBtn.addEventListener('click', () => { clearForm(); refresh(); });
    pTitle.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); submitPanel(); } });

    // ---- other inputs ----
    const tipInput = (e) => {
      const f = tipFields.find((x) => x.control === e.target);
      if (!f) return false;
      state.tip[f.key] = f.bool ? f.control.checked : f.control.value;
      refresh();
      return true;
    };
    dialog.addEventListener('input', (e) => {
      if (tipInput(e)) return;
      const f = fields.find((x) => x.input === e.target);
      if (f) { state.opts[f.key] = f.read(); refresh(); } else if (e.target === nameIn) { state.name = nameIn.value; refresh(); }
    });
    dialog.addEventListener('change', (e) => {
      if (tipInput(e)) return;
      const f = fields.find((x) => x.input === e.target);
      if (f) { state.opts[f.key] = f.read(); refresh(); return; }
      if (e.target === lookSel) { state.look = lookSel.value; refresh(); return; }
      if (e.target.name === `${P}-type`) {
        state.type = e.target.value;
        // One open section at most when the new type needs it.
        if (tabsMode() || state.opts.mode !== 'multi') {
          let seen = false;
          state.panels.forEach((p) => { if (p.open && seen) p.open = false; seen = seen || p.open; });
        }
        refresh();
      }
    });

    copyBtn.addEventListener('click', async () => {
      const { text: out } = buildTag(state);
      if (!out) return;
      const ok = await copyText(out);
      clearTimeout(copyTimer);
      if (ok) {
        copyMsg.hidden = true;
        copyBtn.textContent = t('COPIED');
        live.textContent = t('COPIED');
        copyTimer = setTimeout(() => { copyBtn.textContent = t('COPY'); live.textContent = ''; }, 1800);
      } else {
        copyMsg.textContent = t('COPY_FAILED');
        copyMsg.hidden = false;
        const r = document.createRange();
        r.selectNodeContents(tagPre);
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(r);
      }
    });

    const resetAll = () => {
      const fresh = defaultState('accordion');
      state.type = fresh.type; state.name = ''; state.look = ''; state.panels = fresh.panels; state.opts = fresh.opts; state.tip = fresh.tip;
      tipFields.forEach((f) => { if (f.bool) f.control.checked = false; else f.control.value = ''; });
      typeRadios.forEach((r) => { r.input.checked = r.v === 'accordion'; });
      nameIn.value = ''; lookSel.value = '';
      fields.forEach((f) => f.sync());
      clearForm();
      copyMsg.hidden = true;
      refresh();
    };
    resetBtn.addEventListener('click', resetAll);

    const finish = (value) => {
      clearTimeout(copyTimer);
      dialog.close();
      dialog.remove();
      resolve(value);
    };

    closeBtn.addEventListener('click', () => finish(null));
    cancelBtn.addEventListener('click', () => finish(null));
    insertBtn.addEventListener('click', () => { const b = buildTag(state); finish(b.text ? b : null); });
    dialog.addEventListener('cancel', (e) => { e.preventDefault(); finish(null); });

    document.body.append(dialog);
    refresh();
    dialog.showModal();
    pTitle.focus();
  });
}

function notify(message, type = 'message') {
  if (window.Joomla && Joomla.renderMessages) {
    Joomla.renderMessages({ [type]: [message] });
  }
}

JoomlaEditorButton.registerAction('pufferfish-insert', async (editor) => {
  const built = await openDialog();
  if (!built) return;

  try {
    editor.replaceSelection(built.html);
  } catch (err) {
    // eslint-disable-next-line no-console
    console.error('[pufferfish] Failed to insert into editor:', err);
    const copied = await copyText(built.text);
    notify(copied ? t('INSERT_COPIED') : `${t('INSERT_FAILED')} ${built.text}`, 'warning');
  }
});
