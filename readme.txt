=== The Another Multi-Brand Global Styles ===
Contributors: theanother, ziontrooper
Tags: multi-brand, global styles, branding, theme-json, variables
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 0.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Define Brands — URL match rules with per-Brand global style overrides and content variables — on a single WordPress install.

== Description ==

Multi-Brand Global Styles lets administrators define Brands on a single WordPress installation. A Brand bundles:

* **URL match rules** — a Brand can cover whole domains (`auctionbill.com`, `beta.auctionbill.com`) or path sections of one or more sites (`site.com/farm/*`, `site2.com/farm/*`). The most specific rule wins, and prefixes match on path segment boundaries.
* **Global style overrides** — each Brand carries its own theme.json-shaped styles (colors, typography, spacing, per-element and per-block styles) merged over the active theme at request time. The theme itself is never modified and no child theme is created.
* **Content variables** — tokens like `%%brand.name%%` in post content, template parts, widgets, or menus are replaced with the matched Brand's values in the rendered page, so identical content renders with per-Brand text.
* **Brand identity** — an optional per-Brand logo, site title, tagline, and favicon override the site's own, wherever that Brand's rules match.
* **Image replacements** — swap any image for a per-Brand replacement, either from a central "Image Replacements" meta box on the Brand or right from the Image block's inspector panel while editing.
* **Editor preview** — a Brand preview sidebar in the block editor swaps images/identity on the canvas for a quick look, plus a frontend preview link (`?mbgs_preview_brand=`) for admins to see a page exactly as a given Brand would render it.

An optional default Brand acts as a fallback for requests that match no rule.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/the-another-multi-brand-global-styles` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Create Brands under the new "Brands" menu: add URL rules (one per line), content variables (`key = value` per line), styles JSON, and optionally mark one Brand as the default.

== Frequently Asked Questions ==

= Does this require WordPress Multisite? =

No. It runs on a single installation serving multiple domains and/or branded path sections.

= Who can manage Brands? =

Users with the `edit_theme_options` capability (administrators by default) — the same capability WordPress uses for global styles and theme editing.

= Can two Brands share the same URL rule? =

No — registering the exact same rule twice is rejected with an admin notice. Overlapping-but-different rules (e.g. `site.com` on one Brand and `site.com/farm` on another) are allowed by design.

== Changelog ==


= 0.7.0 - 2026-12-19 =
* Add: `mbgs_pin_url()` keeps a canonical-host URL out of the Brand host rewrite.

= 0.6.1 - 2026-09-11 =
* Fix: Sitemaps are served efficiently again on sites that also run The Another SEO. Activating this plugin made that plugin stop streaming its sitemap files and read each one fully into memory instead — on every sitemap request, whether or not the domain being served needed any URL rewriting at all. The rewrite is now requested only on requests that actually have something to rewrite: a domain served by a Brand with URL rewriting switched on. Requests on the site's own canonical domain, and sites where no Brand uses URL rewriting, go back to the cheaper path. Sitemap contents are unchanged on every domain.

= 0.6.0 - 2026-08-30 =
* Add: `%%brand.*%%` content variables now resolve inside block attributes, not just in rendered HTML. Previously a token was silently unusable in anything a dynamic block escapes on its way out: `core/navigation-link` runs `esc_url()` on its URL, and because a bare token contains no colon `esc_url()` treated it as scheme-less and prepended `http://`, so a Brand's login link rendered as `http://https://dashboard.example.com/login`. Substitution now happens while the attribute is still raw, before any render callback sees it. Values are inserted unescaped on purpose — the block's own callback escapes them for its context, so escaping twice would corrupt a URL's query string. Tokens stay literal in wp-admin, AJAX, feeds, and REST, so authors keep editing the token itself rather than one Brand's resolved value, and the block editor's previews are unaffected. Unknown tokens are still left literal.
* Add: Navigation menus are covered by the same substitution. The `core/navigation` block renders its children itself, bypassing both places WordPress normally applies the attribute filter, so its links are handled through core's dedicated inner-blocks filter — including items nested inside submenus.
* Chore: Tested against WordPress 7.1. The end-to-end harness pinned WordPress 7.0 and `readme.txt` advertised the same, which Plugin Check began reporting as an error once 7.1 shipped. Both move together deliberately: bumping only the readme header would advertise compatibility that no test run exercises.

= 0.5.1 - 2026-08-16 =
* Fix: Sitemaps served on a Brand domain listed canonical-host URLs. The Another SEO serves its sitemap tree before the page buffer opens and its chunk files are pre-built with canonical-host permalinks, so a Brand domain's `sitemap.xml` and every chunk under it pointed at the canonical domain — URLs crawlers ignore under the sitemaps.org same-host rule, leaving the Brand domain's sitemap invisible to search engines while robots.txt and page HTML were already rewritten. The host rewriter now subscribes to that plugin's `taseo_sitemap_xml` egress filter and applies the same authority rewrite, under the same gates (resolved Brand, URL rewrite opted in). Inert when The Another SEO is absent; requires The Another SEO 1.2.0+.

= 0.5.0 - 2026-08-13 =
* Add: Per-Brand webmaster verification — every host in a published Brand's URL rules is pushed to The Another SEO through its `taseo_verification_domains` filter, so each Brand domain carries its own Google Search Console, Bing, Yandex, Yahoo, and Meta verification codes, its own verification files, and its own GA4 / Tag Manager / Meta Pixel IDs. Previously one set of codes was emitted on every domain, so only one domain could be verified at all. Inert when that plugin is inactive — nothing applies the filter.
* Note for integrators: the hosts come from the existing rule map, which is already normalised and already cached with invalidation on Brand save and trash — no new query, no new cache. Ordering, de-duplication, and the default domain belong to the SEO plugin; this side only appends. Path-scoped rules contribute their host only: a webmaster property is per-host, so Brands on `example.com/a` and `example.com/b` share one set of codes.
* Chore: Host normalisation is now pinned against The Another SEO's own implementation by a shared parity table asserted in both plugins' test suites. The two must agree — the SEO plugin matches an incoming request's host against keys pushed from here, so a one-character divergence would silently serve the wrong domain's verification codes.

= 0.4.0 - 2026-07-25 =
* Add: `mbgs_request_home_url()` — a public API function returning the home URL as seen from the Brand domain the visitor is browsing, for server-side output that never passes through the rendered page (emails, external API payloads). Fixes password-reset and registration emails sent from a Brand domain that carried the canonical/origin domain instead. Call it guarded: `function_exists( 'mbgs_request_home_url' ) ? mbgs_request_home_url( home_url() ) : home_url()`.
* Add: `mbgs_request_home_url` filter — an extension point applied to the value that function returns, for third-party code that needs to override it.
* Note for integrators: the swap happens only when the browsed domain explicitly matched a configured Brand URL rule with URL rewrite enabled and the passed URL is the site's own home URL — the default-Brand fallback, the admin preview override, and any non-home URL are all returned unchanged, and an `https` URL is never downgraded to `http`. The result derives from the visitor-supplied Host header, so treat it as untrusted beyond link/branding selection.

= 0.3.4 - 2026-07-17 =
* Fix: content loaded over the REST API on a Brand domain (infinite scroll, AJAX item batches) still linked to the canonical/origin domain. Served REST payloads are now rewritten onto the browsed Brand host — reads only, and never block-editor data, so editing can't save Brand URLs into content.

= 0.3.3 - 2026-07-07 =
* Fix: logging in on a Brand domain (e.g. the WooCommerce My Account form) redirected the visitor back to the canonical/origin domain. Server-side redirects are now kept on the browsed Brand host: the Brand host is accepted by WordPress's redirect validation (allowed_redirect_hosts), and canonical-host redirect targets (login, logout, add-to-cart, and other Location-header flows built from home_url()) are rewritten to the Brand host — with a loop guard that preserves www/apex canonicalization redirects.

= 0.3.2 - 2026-07-06 =
* Fix: a Brand's custom CSS (the theme's Additional CSS) was silently dropped on save on security-hardened sites where the administrator lacks the edit_css capability (DISALLOW_UNFILTERED_HTML or a security plugin) — the 0.3.1 fix restored the palette but not the custom CSS, so styles looked half-applied. The Brand's own custom CSS is now preserved (sanitized against markup breakout) while all other sanitization still runs.
* Fix: with the custom CSS restored, canonical-domain asset URLs referenced inside it (fonts, background images) are again rewritten to the domain the visitor is browsing, so those assets load same-host instead of cross-host.
* Change: image replacement and canonical-host URL rewriting each now make a single pass over the page, so per-request cost no longer grows with the number of image replacements or canonical hosts — a noticeable saving on sites that cannot use a page cache.

= 0.3.1 - 2026-07-06 =
* Add: cross-origin (CORS) headers so assets (CSS, JS, fonts) loaded from the canonical domain are no longer blocked when a page renders on a Brand domain — the request Origin is validated against the canonical host plus every published Brand's hosts and reflected back with a Vary: Origin header.
* Fix: Brand global styles (for example a pasted color palette) were silently dropped on save for users without the unfiltered_html capability (multisite admins, security-hardened sites); the submitted theme.json is now normalized so its presets survive WordPress core's sanitization and render identically.
* Fix: redirect loop between the www and apex host forms when a web server or another plugin canonicalizes the host in the opposite direction to a Brand's preferred form; for the install's own domain the plugin now defers to the WordPress Site Address, while multi-domain Brands keep honoring their chosen form.

= 0.3.0 - 2026-07-06 =
* Add: per-Brand canonical host form (www or apex) for the URL Rewrite option — a new admin radio lets a Brand declare its preferred form; visitors browsing the non-preferred form are 301-redirected to it before the page renders, so the existing URL-rewrite pass then applies for free.

= 0.2.0 - 2026-07-05 =
* Add: per-Brand URL rewrite option — links pointing at the canonical site address are rewritten in the rendered page to the domain being browsed (domain/port only, never paths), covering absolute, protocol-relative, and JSON-escaped URLs.
* Add: "Force https" companion option for rewritten URLs; when off, rewritten links match the visitor's current scheme.
* Add: WordPress's canonical redirect is guarded for rewriting Brands, so visitors stay on the Brand domain instead of being bounced back to the canonical one.
* Refactor: all per-Brand data consolidated into a single settings entry behind a typed, cached settings object — per-request memoization plus persistent caches that are dropped automatically on save, trash, and delete.

= 0.1.1 - 2026-07-04 =
* Add: Brand identity overrides — per-Brand logo, site title, tagline, and favicon applied wherever the Brand's rules match.
* Add: per-Brand image replacements — swap any image for a Brand-specific counterpart, from the "Image Replacements" meta box on the Brand or from the Image block's inspector panel; replacements are precomputed at save time so rendering stays fast.
* Add: block-editor Brand preview sidebar (image/identity swaps on the canvas) and an admin-only `?mbgs_preview_brand` frontend preview link.
* Add: "View current global styles (JSON)" reference link in the Brand styles meta box, showing the active theme's global styles as a reference for valid fields and values.
* Fix: array input to the Brand styles-JSON field caused a PHP fatal on save; non-string input is now rejected.
* Fix: cleared all Plugin Check / PHPCS warnings.
* Refactor: variable substitution and image URL replacement now run through a single frontend output buffer.
* Chore: end-to-end test suites (Playwright functional + WordPress.org Plugin Check) and an automated GitHub release pipeline.

= 0.1.0 =
* Initial release: Brand custom post type, URL rule matching (host and host+path), per-Brand global style overrides via theme.json filters, %%brand.*%% content variable substitution, default Brand fallback, duplicate-rule rejection.
