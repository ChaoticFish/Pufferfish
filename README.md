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

- **Version:** 0.7.0 (test build, not published)
- **Requires:** Joomla 5 and 6, PHP 8.2+
- **Package:** `pkg_pufferfish`, holding the content plugin `plg_content_pufferfish` and the editor button `plg_editors-xtd_pufferfish`
- **Dependencies:** none. No Bootstrap, no jQuery, no CDN: the markup, styles and script are Pufferfish's own, so it works the same with or without Bootstrap on your template.
- **Prefix:** `pf-` on the site
- **License:** GPL-2.0-or-later

---

## Install

1. Install `pkg_pufferfish-0.7.0.zip` from **System → Install → Extensions**. Both plugins are switched on the first time each is installed, and the content plugin sits just after Chaos Filet if that is installed. It works in either order.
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
| `anim=` | how a panel appears: `slide` (accordion default), `fade` (the new panel fades in; the old one goes at once), or `snap` (instant, and the tabs default). `off` means `snap`. Tabs can't slide. Visitors whose device asks for less motion always get `snap`. |
| `numbered` / `nonumbered` | 1., 2., 3. before each title |
| `remember` / `noremember` | keep the open panels (or the chosen tab) in the visitor's own browser and bring them back next visit |
| `hash` / `nohash` | write `#panel-id` into the address when a visitor opens a panel, so the address can be shared |
| `controls` / `nocontrols` | Open all and Close all buttons (accordions that open several panels, so use it with `multi`) |
| `search` / `nosearch` | search finds and opens closed panels (default on; `search=off` switches off both layers below for this block) |
| `copylink` / `nocopylink` | a small `#` button in each accordion header that copies a link straight to that panel |
| `print=off` | don't open every panel when printing |
| `label=` | a name for the block, read by screen readers, and its label in Wayfin |
| `wayfin=` | how the block shows in a Wayfin menu: `on` (accordion panel titles; a tab set as one item), `group` (titles under one group label from `label=`), `off`, or `tabs` (one item per tab; tab sets only). See Wayfin below. |
| `from=`, `fields=`, `order=`, `limit=` | build the whole block from articles; see Panels from articles |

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

`open`, `id=`, `class=`, `accent=`, `badge=`. Tabs take the same five.

```
{panel Shipping|id=ship,open}
{panel Warranty|accent=orange}
{panel Returns|badge=New}
{panel Gifts|badge="Almost done"}
```

`badge=` puts a small label beside the title. Plain text only, 24 characters at most.

### Panels from articles

Keep the text in an article and show it in a panel or tab. The article is read when the page is built, so editing it updates every page that uses it.

```
{panel|from=12}                          title and text from article 12
{panel Our returns|from=returns-policy}  your title, the article's text
{panel|from=faqs/shipping:intro+link}    category-alias/article-alias, only some fields
{accordion faq:from="12,returns-policy,faqs/shipping",multi|boxed}
{accordion news:from=cat:press,order=date,limit=6|cards}
{tabs docs:from="3,4,5",fields=excerpt+link}
```

- **Reference:** an id, an alias, or `category-alias/article-alias` (aliases are only unique inside a category; if one matches several, the lowest id is used and editors see a note).
- **Whole block:** `from=` on `{accordion}` or `{tabs}` makes the panels itself. It is one tag, with no closing tag. List references with commas (quote the list), or use `cat:ALIAS` for the published articles of one category: `order=ordering|date|title` (default `ordering`), `limit=` (default 20, most 50). Every other option works as usual.
- **Single panel:** `from=REF` or `from=REF:fields` on a `{panel}` or `{tab}`. An empty title takes the article's title; text you write after the tag is added under the article's text.
- **Fields** (`fields=` on a block, or after the colon on a panel, joined with `+`): `body` (intro and full text, the default), `intro`, `fulltext`, `title`, `excerpt` (the intro as plain text, cut to the word count in settings), `image` (intro image, else full-text image), `link` (a Read more link) and `field:NAME` (a custom field). Each field sits in a `div` with a class like `pf-src-intro` to style.
- **Panel ids** come from the article alias, so a link such as `#returns-policy` stays good when the title changes. Give `id=` on a panel to choose your own.
- **Who sees what (the hard rule):** the same checks as Chaos Filet: the article must be published and inside its publish dates, its category published, and both open to the visitor's access levels. A blocked, missing or hidden article leaves no panel for visitors; editors see a note saying why. An article never pulls itself or itself again further down.
- **Other plugins:** off by default, the article's text is shown as it is stored. Turn on "Run other content plugins on pulled text" (Articles tab) so a Chaos Filet tag or a Pufferfish block inside that article works too (three levels deep at most).
- **Search and feeds:** Smart Search, feeds and raw output leave pulled articles out (access can't be judged there). The article's own page is indexed as usual.
- **Multilingual:** an alias or category/alias is looked up among articles in the visitor's language and "All".
- Tooltips pulling from articles come with the tooltip stage (0.9).

### Search

Two things help visitors find text inside closed panels. Each has its own switch under the plugin's **Search** tab, and `search=off` turns both off for one block.

- **Find in page.** Closed panels are marked so the browser can search them. Ctrl+F (or a link to highlighted text, `#:~:text=…`) finds words inside a closed panel or an inactive tab and opens it. This works in Chrome, Edge and Firefox (a recent one). In other browsers, including Safari and every browser on an iPhone, the panels stay plainly closed until clicked. The Search tab has an option to start accordion panels open in those browsers, so Ctrl+F can find everything; it's off to begin with. Tabs are never expanded.
- **Smart Search results.** When a visitor arrives from a search result, the address carries Joomla's `highlight` words. Pufferfish opens the first panel (or tab) that contains one of them, on every block, outer blocks first, and scrolls to it. Case and accents are ignored (`cafe` finds `Café`), and one-letter words are skipped. The Search tab can open every matching accordion panel instead (at most 8 on the page). A `#panel-id` in the address wins over highlight words. Joomla sometimes puts the words after the `#anchor`; both orders work.

Closed panels also tell Wayfin to skip them (`data-wayfin-ignore`), so headings inside a closed panel don't show up in its menu; the attribute comes off when the panel opens.

**Linking to a panel from other tools.** Any link to the page can end in `#panel-id`, or carry `?highlight=` followed by the base64 of a JSON list of words (for example `["returns"]`). Neither needs anything from the tool that makes the link.

Smart Search's own index reads closed panels, because while indexing Pufferfish turns tags into plain headings and text.

### Wayfin

With the Wayfin module on the page, each accordion panel title is a menu item, and a click on it opens the panel and scrolls to it (stepping with the `[` and `]` keys doesn't open anything). A tab set is one item for the whole set. Choose per block with `wayfin=`, or for the whole site under the plugin's **Wayfin** tab:

- `on` (default): accordion titles listed; a tab set is one item, labelled by `label=` or the block name.
- `group`: titles listed under one separator labelled by `label=` (else the block name).
- `off`: the block stays out of the menu (use it for a long FAQ).
- `tabs` (tab sets): one item per tab. All tabs sit at the same height on the page, so Wayfin's "you are here" marker follows them roughly.

Opening or closing a panel also tells Wayfin, so its reading-time count follows.

### Behavior

Every on/off option above can also be written `name=on` or `name=off`, and each has a site default under the plugin's **Behavior** tab (the tag always wins). All of them are off to begin with.

- **Links.** A link or address ending in `#panel-id` (or the id of a panel's header, such as the ones Wayfin adds, or of anything inside a closed panel) always opens that panel, any tabs or panels around it, and scrolls to it, whether or not `hash` is on. Other `#anchors` are left alone. `hash` only adds the other direction: the address follows what the visitor opens (it replaces the address, so Back isn't filled up).
- **Remember** is stored only in the visitor's own browser (`localStorage`, nothing goes to the server) under the page address and the block's id, so give blocks you want remembered a name (`{accordion faq:remember}`). Entries older than the site's "Forget after (days)" setting (30 by default) are ignored and removed. If a page also has a `#link`, the link is applied after what was remembered.
- **Open all / Close all** are added by the script, so they don't show without it. Their words are editable in the plugin settings. Asking for `controls` on a block that only opens one panel at a time leaves the buttons out and tells editors why.
- **Copy-link** uses the browser's clipboard and falls back to putting the link in the address bar. If Wayfin's heading link is on the same heading, the two sit side by side.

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

Events (bubble from the block): accordions send `pufferfish:open` and `pufferfish:close`; tabs send `pufferfish:tab`. Details are `{ id, name, index, label, source }`, plus `open` (true or false) on `pufferfish:tab`. `source` says what caused it: `click`, `keyboard`, `controls`, `hash` (a link), `remember` (restored from last visit), `init`, or `api`.

```js
Pufferfish.open('faq-shipping');   // opens a panel or shows a tab (and the panels around it)
Pufferfish.close('faq-shipping');  // folds a panel; does nothing to a tab set on a wide screen
Pufferfish.toggle('faq-shipping');
Pufferfish.init(someElement);      // set up blocks added to the page later
```

---

## What 0.7 does and doesn't do

Does: find-in-page and Smart Search opening of closed panels, slide, fade or snap reveals, remember state, Open all and Close all, hash and deep links (through nested tabs and panels), copy-link, numbered panels, badges, and everything in 0.3: an editor button for accordions and tabs (with Copy), accordions and tabs, eight looks (Boxed, Simple, Line, Cards, Pills, Chaos, Dark, Bare) for both, tab strips on top or at the side, four ways to handle a phone, nesting to three levels (tabs in accordions and the other way around), class and accent per block and panel, density and radius, keyboard (Tab, Enter, Space, arrows, Home, End), slide animation on accordions with reduced-motion respected, print shows every panel under its title, no-JavaScript shows every panel, Smart Search indexes panel text as plain headings and text, feeds and raw output get plain headings and text.

Also: Wayfin menu items and menu clicks that open panels (0.6), and panels and tabs filled from articles (0.7).

Not yet (accepted now, ignored with a note, arriving in later versions): FontAwesome and custom icons (0.8), tooltips (0.9).

---

## Changelog

### 0.7.0 (test build)

- Panels from articles: `{panel|from=REF:fields}`, and whole accordions or tabs from `from="12,alias,category/alias"` or `from=cat:ALIAS` with `fields=`, `order=` and `limit=`. Same visibility rules as Chaos Filet; blocked or missing articles leave no panel for visitors and a note for editors. Panel ids come from the article alias.
- New Articles tab in settings: run other content plugins on pulled text (off), excerpt length.
- Editor button: an Articles section (whole block) and a From an article box on each panel.
- Pulled articles are left out of Smart Search and feeds.

### 0.6.0 (test build)

- Wayfin: a click on a panel in the Wayfin menu opens it (then settles the scroll). Stepping with the `[` `]` keys doesn't open anything.
- `wayfin=on|group|off|tabs` per tag, and a site default under a new Wayfin tab. `on` lists accordion panel titles, `group` puts them under one separator (`label=`, else the block name), `off` keeps the block out of the menu. A tab set is one menu item for the whole set; `wayfin=tabs` makes one item per tab (all tabs sit at one height, so Wayfin's scroll tracking is rough there).
- Opening or closing a panel tells Wayfin (a `toggle` event) so its reading-time count follows.
- Tabs: the Tab key now steps through every tab button (the arrow keys still move and select).

### 0.5.1 (test build)

- A link to a panel's header (for example the `#id` Wayfin puts on headings and its copy button copies) or to any anchor inside a closed panel now opens that panel.

### 0.5.0 (test build)

- Search: closed panels and inactive tabs can be found with the browser's find-in-page and text-fragment links, and open when text in them is found (Chrome, Edge, Firefox).
- Arriving from a Smart Search result opens the panel or tab that holds the searched words (first match or all, your choice), through nested blocks, and scrolls to it.
- A new **Search** tab in the plugin settings: find-in-page, panels to open for search results, and an optional "open every accordion panel" for browsers that can't search closed ones. `search=off` per tag. The editor button has the switch too.
- Closed panels tell Wayfin to skip their headings.
- Events from these openings have the source `search`; opening because the address points into a panel is `hash`.

### 0.4.1 (test build)

- Fade now only fades the panel that is opening; the one closing goes at once, so changing panels in a one-at-a-time accordion no longer blips.

### 0.4.0 (test build)

- Reveal effects: `anim=slide|fade|snap` (tabs: `fade|snap`), with site defaults for accordions and tabs. Reduced-motion visitors always get snap.
- Remember what a visitor opened (browser-only, expires after a set number of days), `#panel-id` deep links that open the panels and tabs around the target and scroll to it, and `hash` to keep the address in step.
- Open all / Close all buttons, copy-link buttons, numbered sections, and panel badges.
- Every on/off option takes `name`, `noname` or `name=on|off`, with a site default under a new **Behavior** tab.
- The editor button gets the effect, the on/off options and a badge field.
- The old Slide animation on/off setting still works: on becomes Slide, off becomes Snap.

### 0.3.0 (test build)

- Editor button: build an accordion or tabs from a popup (section list with add, edit, reorder and remove; look, style and behavior options; the site's defaults shown), then Insert or Copy. Follows Joomla's dark admin theme.
- The package now installs the button plugin too, switched on the first time it is installed (including on an update from 0.2).

### 0.2.0 (test build)

- Tabs: `{tabs}` and `{tab}`, where Tab steps through every tab and the arrow keys move too, `pos=`, `align=`, `manual`, and four phone modes (accordion, scroll, menu, stack) switched at `bp=`.
- New looks, for both accordions and tabs: Cards, Pills, Chaos, Dark and Bare.
- Admin settings for the default tabs look, phone mode, breakpoint and alignment.
- Documented CSS variables; the open header tint is now worked out per header.
- New event `pufferfish:tab`; `Pufferfish.open` also shows tabs.
- A note appears when an option doesn't apply to the block type.

### 0.1.0 (test build)

- First build: tag parser (nesting to three levels, escapes, `<pre>`/`<code>` skipped, paragraph clean-up for editors), accordion with Boxed, Simple and Line looks, built-in script (no Bootstrap needed), settings page, editor notes, install check, print and no-JavaScript views, Smart Search and non-HTML output.
