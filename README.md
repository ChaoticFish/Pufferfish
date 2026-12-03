# Pufferfish (pkg_pufferfish)

Accordions from short tags in Joomla articles and Custom HTML modules, by **Chaotic Fish Design**. Tabs and tooltips follow in later versions.

```
{accordion faq:multi|boxed}
{panel Shipping}
How long it takes…
{panel Returns|open}
Within 30 days…
{/accordion}
```

- **Version:** 0.1.0 (test build, not published)
- **Requires:** Joomla 5 and 6, PHP 8.2+
- **Package:** `pkg_pufferfish`, holding the content plugin `plg_content_pufferfish`
- **Dependencies:** none. No Bootstrap, no jQuery, no CDN: the markup, styles and script are Pufferfish's own, so it works the same with or without Bootstrap on your template.
- **Prefix:** `pf-` on the site
- **License:** GPL-2.0-or-later

---

## Install

1. Install `pkg_pufferfish-0.1.0.zip` from **System → Install → Extensions**. The plugin is switched on the first time it is installed, and sits just after Chaos Filet if that is installed. It works in either order.
2. Put a tag in an article. For Custom HTML modules, set **Advanced → Prepare Content = Yes**.
3. Settings: **System → Plugins → Content - Pufferfish**.

Use **CodeMirror** or **None** as the editor for the most reliable results. TinyMCE often strips code, and may mangle HTML placed inside panels. The tags themselves are plain text.

---

## Tag syntax

```
{accordion NAME:OPTIONS|LOOK}   ...   {/accordion}
{panel TITLE|OPTIONS}
```

| Part | What it is |
|---|---|
| `NAME` | optional; letters, digits, `-` and `_`. Becomes the block's id and the start of each panel's id (`#faq-shipping`) |
| `OPTIONS` | after a colon: a comma list of `flag`, `key=value` or `key="value, with spaces"` |
| `LOOK` | after a bar: `boxed` (default), `simple` or `line` |
| `TITLE` | the panel's title; a colon is fine, `\|` prints a bar. Plain text plus `<em>`, `<strong>`, `<span>` |

`{/accordion}` closes the nearest open accordion; `{/accordion faq}` closes the one named `faq`.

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

### Panel options

`open`, `id=`, `class=`, `accent=`.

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

All visuals run through CSS variables on the block: `--pf-accent`, `--pf-bg`, `--pf-fg`, `--pf-border`, `--pf-radius`, `--pf-pad-x`, `--pf-pad-y`, `--pf-head-bg`, `--pf-head-fg`, `--pf-head-bg-open`, `--pf-head-fg-open`, `--pf-icon-size`, `--pf-speed`.

```css
.pf { --pf-radius: 0; --pf-accent: #721a82; }
.pf-btn { font-weight: 400; }
```

Stable class names: `.pf`, `.pf-accordion`, `.pf-item`, `.pf-head`, `.pf-btn`, `.pf-title`, `.pf-icon`, `.pf-body`, `.pf-inner`, plus `.pf-depth-N`, `.pf-nested`, `.pf-look-*`. Most rules are low-weight (`:where()`), so an ordinary rule in your template wins without `!important`. The header button's reset is one class heavy so a template's `button` rules don't flatten it. The **Custom CSS** box under Advanced is the other route.

---

## For developers

Events (bubble from the block): `pufferfish:open` and `pufferfish:close`, with `detail = { id, name, index, label, source }`.

```js
Pufferfish.open('faq-shipping');   // opens a panel (and the panels around it)
Pufferfish.close('faq-shipping');
Pufferfish.toggle('faq-shipping');
Pufferfish.init(someElement);      // set up blocks added to the page later
```

---

## What 0.1 does and doesn't do

Does: accordions (Boxed, Simple, Line), nesting to three levels, class and accent per block and panel, keyboard (Tab, Enter, Space, Up, Down, Home, End), slide animation with reduced-motion respected, print shows every panel, no-JavaScript shows every panel, Smart Search indexes panel text as plain headings and text, feeds and raw output get plain headings and text.

Not yet (accepted now, ignored with a note, arriving in later versions): tabs (0.2, shown one under another for now), the other looks (Cards, Pills, Chaos, Dark, Bare), editor button (0.3), remember state, controls, hash links, copy-link, numbered panels (0.4), search opening closed panels (0.5), Wayfin (0.6), panels from articles (0.7), FontAwesome and custom icons (0.8), tooltips (0.9).

---

## Changelog

### 0.1.0 (test build)

- First build: tag parser (nesting to three levels, escapes, `<pre>`/`<code>` skipped, paragraph clean-up for editors), accordion with Boxed, Simple and Line looks, built-in script (no Bootstrap needed), settings page, editor notes, install check, print and no-JavaScript views, Smart Search and non-HTML output.
