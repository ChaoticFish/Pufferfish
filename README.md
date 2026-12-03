# Pufferfish (pkg_pufferfish)

Accordions and tabs from short tags in Joomla articles and Custom HTML modules, by **Chaotic Fish Design**. Tooltips follow in a later version.

```
{accordion faq:multi|boxed}
{panel Shipping}
How long it takes…
{panel Returns|open}
Within 30 days…
{/accordion}
```

- **Version:** 0.3.0 (test build, not published)
- **Requires:** Joomla 5 and 6, PHP 8.2+
- **Package:** `pkg_pufferfish`, holding the content plugin `plg_content_pufferfish` and the editor button `plg_editors-xtd_pufferfish`
- **Dependencies:** none. No Bootstrap, no jQuery, no CDN: the markup, styles and script are Pufferfish's own, so it works the same with or without Bootstrap on your template.
- **Prefix:** `pf-` on the site
- **License:** GPL-2.0-or-later

---

## Install

1. Install `pkg_pufferfish-0.3.0.zip` from **System → Install → Extensions**. Both plugins are switched on the first time each is installed, and the content plugin sits just after Chaos Filet if that is installed. It works in either order.
2. Put a tag in an article. For Custom HTML modules, set **Advanced → Prepare Content = Yes**.
3. Settings: **System → Plugins → Content - Pufferfish**.

Use **CodeMirror** or **None** as the editor for the most reliable results. TinyMCE often strips code, and may mangle HTML placed inside panels. The tags themselves are plain text.

---

## The editor button

A **Pufferfish** button appears with the editor's other buttons (TinyMCE: the **CMS Content** menu; CodeMirror and Editor - None: below the editor). It builds an accordion or tabs without typing the tags.

1. Pick **Accordion** or **Tabs**.
2. List the sections: title, an optional id and accent, and whether it starts open. Add, edit, reorder (↑ ↓) and remove. It starts with three placeholder sections.
3. Set the block's name and look, then any style or behavior options (the number of options you changed shows on each group). Anything left alone follows your site settings, and the popup shows what that is.
4. **Insert** puts the tags in the editor as plain lines (no `<p>` wrappers), with `Section text here.` under every section to replace. **Copy** copies the same tags as plain text for a Custom HTML module or a field without editor buttons.

Values the plugin wouldn't accept (a bad name, accent, class, label or breakpoint) are flagged and left out of the tags until fixed. People who can create or edit articles, or edit modules, see the button. To hide it, turn the plugin **Button - Pufferfish** off, or list `pufferfish` under the editor's disabled buttons.

---

## Tag syntax

```
{accordion NAME:OPTIONS|LOOK}   ...   {/accordion}
{panel TITLE|OPTIONS}

{tabs NAME:OPTIONS|LOOK}   ...   {/tabs}
{tab TITLE|OPTIONS}
```

| Part | What it is |
|---|---|
| `NAME` | optional; letters, digits, `-` and `_`. Becomes the block's id and the start of each panel's id (`#faq-shipping`) |
| `OPTIONS` | after a colon: a comma list of `flag`, `key=value` or `key="value, with spaces"` |
| `LOOK` | after a bar: `boxed` (default), `simple`, `line`, `cards`, `pills`, `chaos`, `dark` or `bare` |
| `TITLE` | the panel's title; a colon is fine, `\|` prints a bar. Plain text plus `<em>`, `<strong>`, `<span>` |

`{/accordion}` closes the nearest open accordion; `{/accordion faq}` closes the one named `faq`. The same goes for `{/tabs}`. Inside tabs, `{panel}` works the same as `{tab}`.

### Block options

| Option | Values |
|---|---|
| `multi` / `single` | several panels open at once, or one at a time (default one) |
| `open=` | `2` (second panel), `all`, `none`, or a panel id |
| `h=` | panel title heading level, 2 to 6 (default 3) |
| `class=` | extra classes on the block, e.g. `class="inner wide"` |
| `accent=` | accent color: `#rgb`, `#rrggbb`, `teal`, `orange`, `purple`, `yellow`, or a Bootstrap name (`primary`, `success`…) |
| `density=` | `compact`, `cozy`, `roomy` |
| `round=` | `none`, `sm`, `md`, `pill` |
| `icon=` | `chevron`, `plus`, `caret`, `none` |
| `anim=off` | no slide animation (visitors who ask for less motion never get it) |
| `print=off` | don't open every panel when printing |
| `label=` | a name for the block, read by screen readers |

### Tab options

These only apply to `{tabs}`; on an accordion they are ignored with a note (and `multi` / `single` are ignored on tabs).

| Option | Values |
|---|---|
| `pos=` | where the tab strip sits: `top` (default), `start` or `end` (the side, left or right, flipped for right-to-left languages) |
| `align=` | tab alignment in a top strip: `start`, `center`, `end`, `fill` |
| `manual` | arrow keys only move focus; Enter or Space picks the tab (default: arrows pick it) |
| `phone=` | what tabs turn into on a narrow screen, see below |
| `bp=` | the width in pixels where that switch happens, 320 to 1920 (default 768) |

`open=2` (or `open` on a tab) picks the starting tab; a tab set always shows one.

```
{tabs specs:pos=start,phone=menu|pills}
{tab Overview}…
{tab Details|id=det}…
{/tabs}
```

### Tabs on a phone

Below `bp`, tabs change shape. `phone=` picks how:

| Mode | What visitors get |
|---|---|
| `accordion` (default) | the tabs become an accordion; all panels can be folded |
| `scroll` | the strip becomes one row you swipe sideways |
| `menu` | the strip becomes a drop-down list (its label comes from `label=` or the setting) |
| `stack` | no tabs: every pane is shown under its title |

The accordion mode moves the same buttons and panes, so ids and links keep working, but anything that reloads when moved (an `<iframe>`, a video) will reload. Use `phone=stack` for panes like that.

### Panel options

`open`, `id=`, `class=`, `accent=`. Tabs take the same four.

```
{panel Shipping|id=ship,open}
{panel Warranty|accent=orange}
```

### Nesting and differentiating

Blocks nest three levels deep. Every block gets `pf-depth-1/2/3` (and `pf-nested` inside another block); give an inner block its own look, `class=` or `accent=` to set it apart. An inner block uses its parent's look unless it names one; the accent is not inherited.

```
{accordion outer|boxed}
{panel Plans}
{accordion inner:accent=orange|simple}
{panel Basic}…
{/accordion inner}
{/accordion outer}
```

### Printing a tag as text

Put a backslash in front: `\{accordion}` shows `{accordion}`. Tags inside `<pre>` and `<code>` are left alone.

### Notes for editors

When a tag has a problem (unclosed block, unknown option, an option planned for a later version), people who can edit articles see a small yellow note above the block. Visitors never do. Turn the notes off under **Advanced**.

---

## Overriding the look

All visuals run through CSS variables on the block (accordion or tabs):

| Variable | Does |
|---|---|
| `--pf-accent` | the accent color: open marker, focus ring, Chaos colors |
| `--pf-bg`, `--pf-fg` | panel background and text |
| `--pf-border` | borders and dividers |
| `--pf-radius` | corner radius (also set by `round=`) |
| `--pf-pad-x`, `--pf-pad-y` | padding of headers, tabs and panels (also set by `density=`) |
| `--pf-gap` | space between items or tabs |
| `--pf-head-bg`, `--pf-head-fg` | header or tab colors |
| `--pf-head-bg-open`, `--pf-head-fg-open` | the open header or selected tab. If you leave `--pf-head-bg-open` alone, it is a light tint of the accent, worked out per header, so per-panel `accent=` still works |
| `--pf-tint` | how strong that tint is (a percentage, e.g. `20%`) |
| `--pf-icon-size` | size of the open/close icon |
| `--pf-speed` | slide time |

```css
.pf { --pf-radius: 0; --pf-accent: #721a82; }
.pf-btn { font-weight: 400; }
```

Stable class names: `.pf`, `.pf-accordion`, `.pf-item`, `.pf-head`, `.pf-btn`, `.pf-title`, `.pf-icon`, `.pf-body`, `.pf-inner`; for tabs `.pf-tabs`, `.pf-nav`, `.pf-tab`, `.pf-panes`, `.pf-pane`, `.pf-menu`, `.pf-select`; plus `.pf-depth-N`, `.pf-nested`, `.pf-look-*`, `.pf-pos-*`, `.pf-align-*`, `.pf-phone-*` (set while the narrow layout is active). Most rules are low-weight (`:where()`), so an ordinary rule in your template wins without `!important`. The header button's reset is one class heavy so a template's `button` rules don't flatten it. The **Custom CSS** box under Advanced is the other route.

---

## For developers

Events (bubble from the block): accordions send `pufferfish:open` and `pufferfish:close`; tabs send `pufferfish:tab`. Details are `{ id, name, index, label, source }`, plus `open` (true or false) on `pufferfish:tab`.

```js
Pufferfish.open('faq-shipping');   // opens a panel or shows a tab (and the panels around it)
Pufferfish.close('faq-shipping');  // folds a panel; does nothing to a tab set on a wide screen
Pufferfish.toggle('faq-shipping');
Pufferfish.init(someElement);      // set up blocks added to the page later
```

---

## What 0.3 does and doesn't do

Does: an editor button for accordions and tabs (with Copy), accordions and tabs, eight looks (Boxed, Simple, Line, Cards, Pills, Chaos, Dark, Bare) for both, tab strips on top or at the side, four ways to handle a phone, nesting to three levels (tabs in accordions and the other way around), class and accent per block and panel, density and radius, keyboard (Tab, Enter, Space, arrows, Home, End), slide animation on accordions with reduced-motion respected, print shows every panel under its title, no-JavaScript shows every panel, Smart Search indexes panel text as plain headings and text, feeds and raw output get plain headings and text.

Not yet (accepted now, ignored with a note, arriving in later versions): fade and snap effects (0.4), remember state, controls, hash links, copy-link, numbered panels (0.4), search opening closed panels (0.5), Wayfin (0.6), panels from articles (0.7), FontAwesome and custom icons (0.8), tooltips (0.9).

---

## Changelog

### 0.3.0 (test build)

- Editor button: build an accordion or tabs from a popup (section list with add, edit, reorder and remove; look, style and behavior options; the site's defaults shown), then Insert or Copy. Follows Joomla's dark admin theme.
- The package now installs the button plugin too, switched on the first time it is installed (including on an update from 0.2).

### 0.2.0 (test build)

- Tabs: `{tabs}` and `{tab}`, with a roving-focus tab strip, `pos=`, `align=`, `manual`, and four phone modes (accordion, scroll, menu, stack) switched at `bp=`.
- New looks, for both accordions and tabs: Cards, Pills, Chaos, Dark and Bare.
- Admin settings for the default tabs look, phone mode, breakpoint and alignment.
- Documented CSS variables; the open header tint is now worked out per header.
- New event `pufferfish:tab`; `Pufferfish.open` also shows tabs.
- A note appears when an option doesn't apply to the block type.

### 0.1.0 (test build)

- First build: tag parser (nesting to three levels, escapes, `<pre>`/`<code>` skipped, paragraph clean-up for editors), accordion with Boxed, Simple and Line looks, built-in script (no Bootstrap needed), settings page, editor notes, install check, print and no-JavaScript views, Smart Search and non-HTML output.
