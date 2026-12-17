# Pufferfish (pkg_pufferfish)

Accordions, tabs, and tooltips from short tags in Joomla articles and Custom HTML modules, by **Chaotic Fish Design**.

```
{accordion faq:multi|boxed}
{panel Shipping}
How long it takes…
{panel Returns|open}
Within 30 days…
{/accordion}
```

- **Version:** 0.12.3 (test build, not published)
- **Requires:** Joomla 5 and 6, PHP 8.2+
- **Package:** `pkg_pufferfish`, holding the content plugin `plg_content_pufferfish` and the editor button `plg_editors-xtd_pufferfish`
- **Dependencies:** none. No Bootstrap, no jQuery, no CDN: the markup, styles and script are Pufferfish's own, so it works the same with or without Bootstrap on your template.
- **Prefix:** `pf-` on the site
- **License:** GPL-2.0-or-later

---

## Install

1. Install `pkg_pufferfish-0.13.0.zip` from **System → Install → Extensions**. Both plugins are switched on the first time each is installed, and the content plugin sits just after Chaos Filet if that is installed. It works in either order.
2. Put a tag in an article. For Custom HTML modules, set **Advanced → Prepare Content = Yes**.
3. Settings: **System → Plugins → Content - Pufferfish**.

Use **CodeMirror** or **None** as the editor for the most reliable results. TinyMCE often strips code, and may mangle HTML placed inside panels. The tags themselves are plain text.

---

## The editor button

A **Pufferfish** button appears with the editor's other buttons (TinyMCE: the **CMS Content** menu; CodeMirror and Editor - None: below the editor). It builds an accordion, tabs, or a tooltip without typing the tags.

1. Pick **Accordion**, **Tabs**, or **Tooltip**. A tooltip asks for the word, the tip text (or an article to take it from), the side, the look, and whether it opens on click only; **Insert** writes the one `{tip}` tag. The steps below are for accordions and tabs.
2. List the sections: title, an optional id and accent, and whether it starts open. Add, edit, reorder (↑ ↓) and remove. It starts with three placeholder sections.
3. Set the block's name and look, then any style or behavior options (the number of options you changed shows on each group). Anything left alone follows your site settings, and the popup shows what that is.
4. **Insert** puts the tags in the editor as plain lines (no `<p>` wrappers), with `Section text here.` under every section to replace. **Copy** copies the same tags as plain text for a Custom HTML module or a field without editor buttons.

Under each reference field (the whole-block **Pull the whole block from articles**, a panel's article, and a tip's article) is a **Find an article** box: search by title, alias or id, pick a result, and the reference is filled in as an id or an alias. A tip's pick replaces the reference and keeps any `:fields` after it; the block's list adds each pick after a comma.

Values the plugin wouldn't accept (a bad name, accent, class, label or breakpoint) are flagged and left out of the tags until fixed. People who can create or edit articles, or edit modules, see the button. To hide it, turn the plugin **Button - Pufferfish** off, or list `pufferfish` under the editor's disabled buttons.

---

## Tag syntax

```
{accordion NAME:OPTIONS|LOOK}   ...   {/accordion}
{panel TITLE|OPTIONS}

{tabs NAME:OPTIONS|LOOK}   ...   {/tabs}
{tab TITLE|OPTIONS}

{tip WORD|TEXT|OPTIONS}
```

| Part | What it is |
|---|---|
| `NAME` | optional; letters, digits, `-` and `_`. Becomes the block's id and the start of each panel's id (`#faq-shipping`) |
| `OPTIONS` | after a colon: a comma list of `flag`, `key=value` or `key="value, with spaces"` |
| `LOOK` | after a bar: `boxed` (default), `simple`, `line`, `cards`, `pills`, `cleanchaos`, `appropriatechaos`, `dark` or `bare` |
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
| `icon=` | the marker in each header: `chevron`, `plus`, `caret`, `fish`, `none`; FontAwesome classes, e.g. `icon="fa-solid fa-star"`; or an image from the media folder, `icon=img:images/icons/star.svg` (see Icons) |
| `iconopen=` | optional open-state twin of a FontAwesome or image `icon=`; without it the icon turns upside down when open |
| `iconpos=` | `end` (default) or `start`: which side of the header the marker sits on |
| `rotate` / `norotate` | turn the marker when a panel opens (default on); off keeps it still, though a plus still becomes a minus |
| `offset=` | pixels (0 to 500) left above a panel when a link, search or Wayfin click scrolls to it, for a sticky header |
| `slidespeed=`, `fadespeed=` | how long the slide and the fade take, in milliseconds (0 to 2000); see Reveal speed |
| `schema=faq` | accordions only: add FAQPage markup built from the visible panels (off unless turned on in Advanced); see FAQ markup |
| `pause` / `nopause` | pause video and audio in a panel when it closes (on by default); see Media in panels |
| `anim=` | how a panel appears: `slide` (accordion default), `fade` (the new panel fades in; the old one goes at once), `snap` (instant, and the tabs default), or `sparkles` (a slide, or a fade for tabs, plus a little burst of stars from the marker; see Fun effects). `off` means `snap`. Tabs can't slide. Visitors whose device asks for less motion always get `snap`. |
| `fx=off` | switch the fun effects off for this block; see Fun effects |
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

### Icons

Every accordion header (and every tab once a tab set folds into an accordion on a phone) shows a marker. Pick it in the plugin settings (**Accordions** tab) or per block with `icon=`.

- **Built in:** `chevron` (default; the Line look uses `plus` instead), `plus` (a plus that becomes a minus), `caret`, `fish` (a small CFD fish that tips up when open) and `none`.
- **FontAwesome:** `icon="fa-solid fa-star"` shows one icon that turns upside down when open; add `iconopen="fa-solid fa-minus"` for a second icon, so the closed one is replaced when open. Every class must start with `fa`. Pufferfish does not ship FontAwesome: your template may load it already, or set **FontAwesome font** to *Load Joomla's FontAwesome* in the plugin settings. Joomla's asset name differs between versions, so check that icons aren't blank on your site.
- **Image:** `icon=img:images/icons/star.svg` (and `iconopen=img:...`). The path must start with `images/` (the media folder) and end in svg, png, webp, jpg, gif or avif. An SVG is drawn as a mask, so it takes the header's text color; other formats show as they are. In the plugin settings, choose **Image from the media folder** and pick the file. Joomla's media picker only lists SVG files if your media settings allow that extension; the tag form always works.

### Tooltips

```
{tip RTO|Recovery time objective}
{tip RTO|Recovery time objective|pos=bottom,look=dark}
{tip RTO|See <a href="/glossary#rto">the glossary</a>}
{tip RTO|from=glossary/rto:excerpt}
```

`{tip WORD|TEXT|OPTIONS}` is one inline tag with no closing tag: the word comes first, then the tip text, then optional options. It works anywhere in article text, inside panels and tab panes or not. To print the tag as text, put a backslash in front (`\{tip ...}`); tags inside `<pre>` and `<code>` are left alone. A bar inside the word or the text is written `\|`.

The tip text may hold `<em>`, `<strong>`, `<b>`, `<i>`, and `<a href>`. Anything else is dropped, and a link must be a web, mail, phone, same-page, or relative address (no `javascript:`). Text typed as `&lt;a href=...&gt;` by an editor is read the same way.

There are two kinds, and Pufferfish picks one for you:

| Kind | When | How it behaves |
|---|---|---|
| **Tooltip** | plain text | The word is focusable. Hover or keyboard focus opens it, `Esc` closes it without moving focus, and the pointer can move onto the bubble without it closing. On a touch screen a tap opens it and a second tap (or a tap elsewhere) closes it. |
| **Toggletip** | the text has a link, or the tag says `click` | The word is a real button. Click, `Enter`, or `Space` opens it, hover does nothing, `Tab` reaches the link inside, `Esc` closes it and returns focus to the button, and the text is announced to screen readers when it opens. |

A tooltip must not hold something you can tab to, which is why a link turns the tip into a toggletip.

| Option | What it does |
|---|---|
| `pos=top\|bottom\|start\|end` | the side the bubble opens on (`left` and `right` also work); it flips to the other side when there isn't room, and is nudged back inside the window |
| `click` | make it a toggletip even without a link |
| `look=NAME` | `boxed` (default), `simple`, `line`, `cards`, `pills`, `cleanchaos`, `appropriatechaos`, `dark`, or `bare` (`chaos` and `chaotic` still work: they mean `cleanchaos`) |
| `accent=COLOR` | the accent used by the look (same values as accordions) |
| `class=NAME` | extra classes on the wrapper |
| `from=REF:FIELD` | take the text from an article instead (see below) |
| `fields=FIELD` | the field to use with `from=` (default `excerpt`) |

The last segment is read as options only when every piece of it is a known option (or, after a text segment, a `key=value` pair, which is then noted as unknown). Anything else is part of the text, so `{tip DR|Disaster, recovery}` keeps its comma.

**Text from an article.** `{tip RTO|from=glossary/rto:excerpt}` keeps one definition in one place: a Glossary category with one article per term. It uses the same lookup and the same visibility rules as panels from articles. A visitor who can't open the article sees the plain word, and editors see a note saying why. The `excerpt` field is plain text; `intro` keeps links and emphasis (and a link makes a toggletip). Articles are left out of Smart Search and feeds.

**No text.** `{tip RTO}` has nothing to show, so it prints the word plainly with a note for editors, unless something answers the **resolve hook**: a plugin can listen for the Joomla event `onPufferfishResolveTip` (arguments `word` in, `html` out) and supply the text. That is where an auto-glossary would plug in. Text in the tag always wins over the hook, and the hook's answer is cleaned like any other tip text.

**Where the bubble goes.** The bubble uses fixed positioning, so a panel or a table with `overflow:hidden` never clips it, and it is at most 20rem wide (never wider than 90% of the window, so it reflows at 400% zoom). It is only styled while it is open. With no JavaScript, or when printing, the tip text is simply shown in brackets after the word. In Smart Search and feeds the word is followed by its text in brackets, so the text is searchable.

**Looks and colors.** Tips follow the colors around them: a tip inside a Dark accordion takes the dark colors, and one on a plain page takes your site's Bootstrap colors or plain white. To change them from your own CSS, set `--pf-tip-bg`, `--pf-tip-fg`, or `--pf-tip-border` on the tip's wrapper (`.pf-tipw`) or anywhere above it. Defaults for the look and the side are on the plugin's **Tooltips** tab. Pufferfish's own script positions the bubble; no Popper and no Bootstrap JavaScript is needed.

**Events.** `pufferfish:tipopen` and `pufferfish:tipclose` bubble from the wrapper, with `{ id, kind, word }`.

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

### Reveal speed

Slide and fade each have a site setting under **Behavior** (**Slide speed** and **Fade speed**, in milliseconds, 0 to 2000) and a per-tag override: `{accordion faq:slidespeed=400}`, `{tabs specs:fadespeed=300|pills}`. The built-in speeds are 220 for the slide (closing takes a little less) and 200 for the fade, so nothing changes until you set one. `0` makes it instant. A visitor whose device asks for less motion never sees either. The editor button doesn't have these options.

### Media in panels

When a panel closes (or a tab is left), Pufferfish pauses what is playing inside it: `<video>` and `<audio>` elements, Vimeo players, and YouTube players whose embed address has `enablejsapi=1` (YouTube ignores the pause message without it). Turn it off under **Behavior** (**Pause media when a panel closes**) or for one block with `nopause`; `pause` turns it back on for one block. Nothing is paused when a panel loads or when a block starts with a closed panel.

### Strict Content-Security-Policy

Accent colors, custom icons, depth, offset, and speeds are written onto each block as an inline `style` attribute. A site with a strict Content-Security-Policy (no `'unsafe-inline'` in `style-src`) blocks those, and the colors and icons silently don't show. Under **Advanced**, set **Colors and icons** to **One style block**: the blocks carry a `data-pf-s` attribute instead, and one set of rules is added to the page through Joomla's own style handling, which adds a nonce when Joomla's CSP is on. The no-script rules then come from a small file (`pufferfish-noscript.css`) instead of an inline `<style>`. The script itself only sets styles through the browser's own style API, which a CSP allows. One catch: the built-in fish marker is drawn from a small embedded image, so a policy has to allow `data:` in `img-src` for the fish to show (the other markers and image markers don't need it).

The site accent, the site speeds, and the **Custom CSS** box are always added as a style block through Joomla (never as attributes). If your policy still blocks it, check that Joomla's HTTP Headers plugin is giving that block a nonce (Pufferfish can't see that from here).

### Privacy

Pufferfish sets no cookies and sends nothing anywhere. The only thing it stores is **Remember** (off unless you turn it on): the ids of the panels or the tab a visitor opened, in their own browser's `localStorage` under the page address, deleted after the site's "Forget after" days. It is used only to restore the page for that visitor, and it never leaves their browser, so it is functional storage rather than tracking. Your own cookie notice may still want to mention it.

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

### Fun effects

Little surprises, all optional, none carrying information. They live in a separate small script that only loads when **Allow fun effects** (the **Fun** tab, default on) is on and the page has an accordion or tab set, so switching it off costs nothing.

- The fish marker puffs when a panel opens (with `icon=fish`).
- Pressing one header five times, quickly, makes it puff and wiggle.
- `anim=sparkles` adds a burst of a dozen small stars when a visitor opens a panel or chooses a tab (not on load, and not when a link or saved state opens it). Without the effects script it is plain slide (fade for tabs).
- A small cleaner wrasse swims along the buttons on **Open all** (left to right) and **Close all** (right to left).
- In the Clean Chaos look, a panel a visitor opens steps to the next Chaotic Fish color (teal, orange, purple, yellow). A block with its own `accent=` keeps it.
- The Konami code (up, up, down, down, left, right, left, right, B, A, or Enter in place of B, A for browsers that send typed letters to a search; anywhere except in a form field) shows a short message and ripples through every marker.
- One friendly line in the browser console.
- Tooltips can wear a **bubble** look (`look=bubble`): round, tinted with the accent, and it pops in.

**Switching it off:** the master switch and a switch for each effect (Fun tab); `fx=off` on a block; or the class `pf-boring` on any parent element (so a template can switch everything inside it off without touching the plugin). A visitor whose device asks for less motion never sees anything move: the Konami code gives the message only, and the Chaos color step (a color change, not motion) still happens. Nothing here is announced to screen readers, and the stars, wrasse and message are hidden from them.

The effects script creates its pieces through the browser's style API rather than inline style attributes, so a strict Content-Security-Policy doesn't block it.

### Tag checker

Open the plugin's settings and go to the **Check tags** tab, then press **Check my tags**. Pufferfish goes through every article that isn't in the trash (intro and full text) and every Custom HTML module that mentions one of its tags, and lists each item that would show an editor note: blocks never closed, closing tags with nothing open, unknown options, bad values, duplicate names, tips with no text. Each item has an Edit link. It only reads; nothing is changed. It works in batches of 50, so a big site just takes a little longer.

It judges the tags the way the site settings would, but it can't judge panels pulled from articles with `from=` (whether an article is published or visible depends on who is looking), so those notes only appear on the page. It needs permission to manage plugins, and it is administrator-only. Articles in other places (for example fields, or components that aren't com_content) aren't scanned.

### Migrating from another tool

The **Migrate** tab in the plugin's settings looks through the same places as the tag check (articles not in the trash, and Custom HTML modules) for markup other accordion, tabs, slider and tooltip tools leave behind, and lists each find with an Edit link. It is **report only**: it never changes a thing, so you move each one over yourself. What it looks for: `{accordionfaq}`, `{slider}` and `{sliders}`, `{tab=...}`, `{tooltip}`, Bootstrap `data-bs-toggle` or `data-toggle` for collapse, tab, pill, tooltip and popover, Bootstrap classes for accordions, tabs and collapse, `<joomla-tab>`, and `<details>`. It does **not** look for Pufferfish's own `{accordion}`, `{tab}` and `{tip}` tags. It can't check custom code, and the list is short and not exhaustive: a clean result means nothing it knows about was found.

### FAQ markup

An accordion with `schema=faq` adds a block of FAQPage structured data (JSON-LD) after it, made from its panels: each panel title is a question and its text is the answer. Only panels that are on the page are used, and the answer keeps a few safe tags (headings, paragraphs, lists, bold, italic, links) and drops the rest. It is **off** until you turn on **Allow FAQ markup** under **Advanced**, and then only blocks that ask for it get it. A page carries one FAQPage; a second block gets an editor note and no markup. Tabs don't take it.

Google stopped showing FAQ rich results in 2026 (they were limited to a few government and health sites before that), so this won't add anything to Google's results. Bing and AI tools still read the markup. Only use it on real questions with real answers that are on the page, as Google's rules for structured data say.

---

## Overriding the look

All visuals run through CSS variables on the block (accordion or tabs):

| Variable | Does |
|---|---|
| `--pf-accent` | the accent color: open marker, focus ring, Clean Chaos and Appropriate Chaos colors |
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

## What 0.13 does and doesn't do

Does: find-in-page and Smart Search opening of closed panels, slide, fade or snap reveals, remember state, Open all and Close all, hash and deep links (through nested tabs and panels), copy-link, numbered panels, badges, and everything in 0.3: an editor button for accordions and tabs (with Copy), accordions and tabs, eight looks (Boxed, Simple, Line, Cards, Pills, Chaos, Dark, Bare) for both, tab strips on top or at the side, four ways to handle a phone, nesting to three levels (tabs in accordions and the other way around), class and accent per block and panel, density and radius, keyboard (Tab, Enter, Space, arrows, Home, End), slide animation on accordions with reduced-motion respected, print shows every panel under its title, no-JavaScript shows every panel, Smart Search indexes panel text as plain headings and text, feeds and raw output get plain headings and text.

Also: Wayfin menu items and menu clicks that open panels (0.6), panels and tabs filled from articles (0.7), icons, icon position, rotation, scroll offset and the new settings tabs (0.8), tooltips and toggletips (0.9), reveal speeds, pausing media, and a strict-CSP mode (0.10), a tag checker and optional FAQ markup (0.11), and the fun effects and the bubble tip look (0.12).

Not yet: a glossary that adds tips to your text on its own (the resolve hook is there for it to plug into), a converter from other plugins, and the heading-driven tag.

---

## Changelog

### 0.13.1 (test build)

- **Fix:** the **Open all / Close all** buttons in Appropriate Chaos went ink on ink when you hovered them, so the label vanished. They are now cream with an ink border, and swap to ink with cream text on hover.
- **Change:** the editor button's article picker is now a chooser like Joomla's own: a dialog with a search box (title, alias, or id), a table with Title, Category, Status, Last modified and ID columns you sort by clicking a heading, and pages of 20 with Previous and Next. It works with hundreds of articles. The **Fill in as** choice (id or alias) and the three fields it fills (the block's `from=`, a panel's `from=`, a tip's `from=`) are unchanged. Esc closes only the chooser.
- **Change:** the look's name in settings is just "Clean Chaos" now (the "formerly Chaos" note is gone). The `chaos` and `chaotic` aliases still work.
- Tests: the controls' hover colors, the chooser's search, sorting, paging, picking and Esc handling, and the endpoint's sort whitelist and page math.

### 0.13.0 (test build)

- **Change:** the Chaos look is now **Clean Chaos**. `look=chaos` and `look=chaotic` still work (they mean Clean Chaos, and the old `pf-look-chaos` and `pf-tl-chaos` classes stay on it), and a saved site setting of Chaos is renamed when you update.
- **New look:** **Appropriate Chaos**, for accordions, tabs and tooltips. Cream paper with ink borders, hard shadows that cycle through the four Chaotic Fish colors, a little tilt that straightens on hover, focus and open, and headers that are an ink bar. It stays cream on a dark page. The color step and the wiggle belong to Clean Chaos only. Print, reduced motion and a two-tone focus ring are handled. Shared design notes are in `claude/appropriate-chaos-look.md`.
- **New tab, Migrate (report only):** lists articles and Custom HTML modules that still hold markup from other tools: `{accordionfaq}`, `{slider}`, `{tab=...}`, `{tooltip}`, Bootstrap toggles and accordion, tab and collapse classes, `<joomla-tab>` and `<details>`, each with an Edit link. It never changes anything. It can't check custom code, and the list is short, not exhaustive; a clean result means nothing *it knows about* was found.
- **Editor button:** a **Find an article** box under each reference field (the whole-block `from=`, a panel's `from=`, and a tip's `from=`). Search by title, alias or id; pick one to fill in an id or an alias (with the category when the alias isn't unique). It uses the same query as the Chaos Filet finder, read only, with a token and the button's own permission.
- Dropped for now: extra Bootstrap JS modes. Heading mode (Stage 10) moves to a later 0.x release.
- Tests: alias handling for the old names, the saved-setting rename, both new looks in a real browser, the migration scan and its endpoint, and the finder's endpoint and popup.

### 0.12.3 (test build)

- **Fix:** the Check tags button on the settings page failed with a "permission" message. The plugin answered Joomla's ajax call with a method the event class doesn't offer (`setResult()`; only `addResult()` is public), so the call threw before it could scan anything. It now uses `addResult()`, and the script reads either response shape. When the check fails, the page now also shows what the server said, so a code error no longer looks like a permission problem.
- **Fix:** a custom image icon (`icon=img:...`) did not load on sites running Joomla's **System - SEF** plugin. That plugin rewrites `url(...)` values inside `style="..."` attributes and mangles one written as `url(&quot;/images/x.svg&quot;)`. Pufferfish now writes the path unquoted (`url(/images/x.svg)`), which the SEF plugin leaves alone. The path is limited to letters, digits and `_ . / -` and spaces (percent-encoded), so it needs no quotes.
- **Fix:** the `offset` option did not win against a template that sets `scroll-margin-top` on every element with an id (for example `[id]{scroll-margin-top:var(--header-height)}`). The offset rule now carries a `pf-offs` class on the block and a higher specificity. It applies only when the block has `offset=N` or the site default offset is above 0; a block with neither no longer forces the margin to 0, so the template's own margin stays.
- **Change:** the Konami code can end with **Enter** in place of B, A, for browsers that send typed letters to a find-as-you-type search. Enter counts only straight after the eighth arrow, and that Enter is cancelled so it can't also toggle a focused panel.
- Tests: `pf-offs` with and without offsets and with the site default; unquoted icon `url()` and no `&quot;` in the markup; the ajax answer through an event class that matches Joomla's; the server message on a failed check; Enter in place of B, A, and Enter too early.

### 0.12.2 (test build)

- **Fix:** opening the plugin settings gave "There is no plg_content_pufferfish.checker asset of a script type in the registry". The administrator only registers assets for the open component and template, so the Check tags field now registers the plugin's asset file before using it.

### 0.12.1 (test build)

- **Fix:** images pulled from articles (`fields=image`) used the path as Joomla stores it (`images/a.jpg`), which only works on a page at the site root. They are now anchored to the site root, so they show on any page, including a site in a subfolder.
- **Fix:** a click on a link to a panel (`<a href="#panel-id">`) is now handled by Pufferfish, so a template's own smooth-scroll script can no longer scroll over the result and ignore the block's `offset`. Clicks inside Wayfin's menu, links that open in a new tab, and clicks another script already cancelled are left alone. Other scripts' click handlers on those links no longer run.
- Tests: relative, root-relative and absolute image paths, and a link click against a template-style scroll script.

### 0.12.0 (test build)

- **Fun effects:** the fish marker puffs, poking a header five times wiggles it, `anim=sparkles` throws stars, a cleaner wrasse swims by on Open all and Close all, Chaos panels step to the next color, a Konami code, and a console greeting. A new **Fun** tab holds a master switch and a switch for each; `fx=off` on a block; the class `pf-boring` for templates. The effects are in their own script, which only loads when they are on.
- **Bubble:** a ninth tooltip look, `look=bubble` (tips only).
- Editor button: Sparkles in the effect list, and Bubble in the tip looks.
- New note for `fx` with a value other than `off` or `on`.
- Tests: the switches and sparkles in the renderer, the script loading in the plugin, and every egg in a browser (including reduced motion, boring mode, and a strict policy).

### 0.11.0 (test build)

- **Tag checker:** a **Check tags** tab in the plugin settings that scans articles and Custom HTML modules and lists every tag problem, with Edit links. Read-only, in batches.
- **FAQ markup:** `schema=faq` on an accordion adds FAQPage JSON-LD from its visible panels. Off by default (a switch under Advanced), one per page.
- New editor notes: FAQ markup is off, a second FAQ block on a page, and nothing to mark up.
- Tests: the checker (scanner, endpoint, and the button in a browser) and the FAQ markup.

### 0.10.0 (test build)

- **Reveal speed:** separate site settings for slide and fade speed (Behavior tab), and `slidespeed=` and `fadespeed=` on a tag.
- **Pause media:** closing a panel or leaving a tab pauses `<video>`, `<audio>`, Vimeo, and YouTube (with `enablejsapi=1`) inside it. A site setting and `nopause` / `pause` per tag.
- **Strict CSP:** an Advanced setting that writes accent colors, custom icons, and speeds into one style block instead of inline style attributes, and serves the no-script rules from a file.
- A Privacy note in the README.
- Tests: speeds, pause, and a page under a strict Content-Security-Policy.

### 0.9.1 (test build)

There was no 0.9.0 build; this is the first with tooltips.

- Tooltips and toggletips: `{tip WORD|TEXT|OPTIONS}`, with `pos=`, `click`, `look=`, `accent=`, and `class=`. Plain text makes a tooltip (hover, keyboard focus, tap); a link or `click` makes a toggletip (a button that opens on click, Enter, or Space). Built to WCAG 1.4.13: dismiss with `Esc`, hoverable, and persistent. Eight looks, a built-in positioner that flips and nudges, brackets in print and without JavaScript, and bubbles that follow the colors around them.
- Tips from articles: `{tip RTO|from=glossary/rto:excerpt}`, with the same visibility rules as panels from articles. A resolve hook (`onPufferfishResolveTip`) lets a plugin supply the text for `{tip word}`.
- A real Tooltips tab in the plugin settings: default look and side.
- Editor button: a **Tooltip** type.
- **Fixed:** a look no longer leaks onto accordions nested inside another widget. The Pills tabs on the landing page's "Eight looks" demo were putting their pill borders on every accordion inside them, and the same descendant rules existed for the other looks and for the icon sets. Every look and icon rule now applies only to its own block.
- Tests: a nested-looks check (`tests/nest.js`) fails on 0.8.0's CSS and passes now.

### 0.8.0 (test build)

- Icons: a new fish marker, FontAwesome icons (`icon="fa-solid fa-star"`, with an optional `iconopen=`), and your own images from the media folder (`icon=img:images/...`). Options `iconpos=start|end` and `rotate` / `norotate`. Site defaults for all of them on the plugin's Accordions tab, plus a choice of letting Pufferfish load Joomla's FontAwesome.
- Scroll offset: `offset=80` on a tag, or a site default under Behavior, leaves room above a panel when a link, search or Wayfin click scrolls to it.
- Default fields for panels from articles: a setting under Articles (for example `image+intro+link`), used when a tag has no `fields=`.
- Plugin settings split into tabs: General, Accordions, Tabs, Tooltips (a placeholder until 0.9), then Behavior, Search, Wayfin, Articles and Advanced.
- Editor button: fish in the icon list, a Custom icon box, icon position, turn-on-open, scroll offset, and the site default fields shown as the placeholder.

### 0.7.2 (test build)

- Closed tab panes no longer take a tab stop: only the open pane can be reached with the Tab key, so no keypress lands on something invisible.

### 0.7.1 (test build)

- Fixed the Line look: with copy-link or a Wayfin hook on, the `#` button sat inline next to the number (`1#Red`) and the icon moved. The look's zero padding is now a length, so the calculation that places the button works.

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
