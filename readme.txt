=== CalcHub Calculators ===
Contributors: hadeedawan
Tags: calculator, embed, loan calculator, bmi calculator, converter
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Embed 158+ free, privacy-first online calculators and unit converters via Gutenberg block or shortcode.

== Description ==

**CalcHub Calculators** lets you embed any of 158+ fast, responsive, ad-free calculators and unit converters directly into your WordPress posts, pages, and sidebars using the native **CalcHub Calculator** Gutenberg block or a simple shortcode.

Every calculator runs 100% client-side in your visitor's browser, auto-resizes cleanly to fit your theme, and supports both Light and Dark modes.

**Features:**

* **Native Gutenberg Block:** Search all 158 calculators by keyword or filter across 11 categories right inside the WordPress editor, with a live preview.
* **Built-In Admin Directory:** Browse all 158 calculators and copy shortcodes in one click under **Settings → CalcHub Calculators**.
* **Simple Shortcode:** Works anywhere in Classic Editor, Elementor, Divi, or widgets: `[calchub tool="loan"]`
* **11 Categories:** Finance & Money, Health & Fitness, Engineering & Tech, Home & Construction, Math & Science, Unit Converters, Cooking & Kitchen, Auto & Travel, Business & E-Commerce, Everyday Utilities, and Fun & Miscellaneous.
* **Auto-Resizing Embeds:** Automatically adjusts height so there are no awkward scrollbars.
* **Light & Dark Mode:** Match your site globally or override per block/shortcode (`theme="dark"`).
* **Privacy-First:** No tracking scripts, cookies, or user-input storage. Optional attribution link is disabled by default.

Browse the full live tool directory at [calc-hub.xyz/embed](https://calc-hub.xyz/embed).

== Installation ==

1. Upload the `calc-hub-calculators` folder to `/wp-content/plugins/` or install the ZIP file via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Add the **CalcHub Calculator** block in any post or page, or paste a shortcode like `[calchub tool="mortgage"]`.
4. (Optional) Visit **Settings → CalcHub Calculators** to set your default theme, enable optional attribution links, or browse all 158 shortcodes.

== Shortcode Usage ==

`[calchub tool="loan"]`
`[calchub tool="bmi" theme="dark"]`
`[calchub tool="compound-interest" credit="true"]`

**Attributes:**

* `tool` — Any calculator slug from CalcHub (default: `loan`).
* `theme` — `light` or `dark` (defaults to your plugin setting).
* `credit` — `true` or `false` to show or hide the attribution link on a specific embed.

== External Services ==

This plugin connects to the CalcHub embed service (`https://calc-hub.xyz`) in order to load and display interactive calculators inside an `<iframe>` when a page or post containing the CalcHub block or `[calchub]` shortcode is viewed.

* **Service provider:** CalcHub (`https://calc-hub.xyz`)
* **When data is sent:** Only when a visitor views a post or page containing a CalcHub calculator (or when an editor previews the block in WordPress).
* **What data is sent:** Standard browser HTTP request headers (such as IP address and User-Agent) required to load the iframe from `https://calc-hub.xyz/embed/<tool>`. Calculator inputs stay in the visitor's browser and are never sent to CalcHub servers.
* **Terms of Service:** [https://calc-hub.xyz/terms](https://calc-hub.xyz/terms)
* **Privacy Policy:** [https://calc-hub.xyz/privacy](https://calc-hub.xyz/privacy)

== Frequently Asked Questions ==

= Are the calculators free to embed on commercial sites? =
Yes. All 158+ calculators are free to embed on personal, educational, and commercial websites.

= Do the calculators store visitor inputs? =
No. Calculations run locally in the visitor's browser.

= How do I find a calculator's slug? =
Use the searchable **CalcHub Calculator** block directly in the WordPress editor, or open **Settings → CalcHub Calculators** in your WordPress dashboard to search and copy any of the 158 shortcodes in one click.

= Can I use Dark Mode on individual posts? =
Yes. Select Dark in the block sidebar, or pass `theme="dark"` in the shortcode: `[calchub tool="roi" theme="dark"]`.

== Screenshots ==

1. Searchable CalcHub Calculator block inside the WordPress editor with live preview.
2. Settings & 158 Calculators Directory inside WordPress Admin.
3. Responsive embedded calculator on a live WordPress post.

== Changelog ==

= 1.1.0 =
* Added native Gutenberg block (`CalcHub Calculator`) with live search, category filter, and editor preview.
* Added searchable 158-calculator directory with one-click shortcode copy under Settings → CalcHub Calculators.
* Added Settings link directly on the Installed Plugins page.
* Fixed mixed-case calculator slug handling (e.g. `power-dBm`).

= 1.0.0 =
* Initial release with `[calchub]` shortcode, auto-resizing iframe support, and light/dark theme settings.

== Upgrade Notice ==

= 1.1.0 =
Adds a native Gutenberg block with searchable 158-calculator picker and an in-dashboard shortcode directory.
