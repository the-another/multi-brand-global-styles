# Changelog

All notable changes to The Another Multi-Brand Global Styles are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

> How releases are cut: add notes under **[Unreleased]** as you work. Running `make version-patch|version-minor|version-major` promotes the `[Unreleased]` section here into a dated release entry, opens a fresh empty `[Unreleased]`, and retargets the comparison links below. (It separately appends a `* Version bump` stub to [`readme.txt`](readme.txt), the WordPress.org listing — replace that stub with the same notes when curating a release.)

## [Unreleased]

## [0.7.0] - 2026-12-19

### Added
- **`mbgs_pin_url( $url )`: keep a canonical-host URL out of the Brand host rewrite.** On a Brand host every canonical-host URL in the rendered page is moved to the browsed host, which also turned a deliberate cross-domain `<link rel="canonical">` (a Brand host's copy pointing at its home on the canonical host) and the matching JSON-LD `url` back into self-canonicals. A pinned URL carries a `mbgs-pinned.` label in front of its host, so the rewrite's host pattern no longer matches it, and a new last page-buffer pass (`Urls\PinnedUrl::restore()`, after the host rewrite, on every host) removes the label again in both the plain and the JSON-escaped form. For values printed into the rendered page only: REST, email and sitemap files never pass the restore. ([#24](https://github.com/the-another/multi-brand-global-styles/issues/24))

## [0.6.1] - 2026-09-11

### Fixed
- **Activating this plugin made The Another SEO stop streaming sitemap files, on every sitemap request, whether or not anything needed rewriting.** That plugin serves a sitemap chunk by streaming the pre-built file, but abandons streaming for a full read-into-memory whenever `has_filter( 'taseo_sitemap_xml' )` is true — and `Plugin::start()` subscribed unconditionally, so merely having this plugin active bought the expensive mode site-wide. `has_filter()` is checked *before* the callback runs, so the existing gates inside `filter_taseo_sitemap_xml()` could never recover the streaming path: by the time they said "nothing to do", the file was already in memory. The cost was paid on installs where no Brand has URL rewrite enabled at all, and on canonical-host requests where the rewrite is a no-op by definition. The subscription now happens per request, from the new `Seo\SitemapXmlSubscription` on `template_redirect` at priority -1 — the last moment before the SEO plugin serves at priority 0 — and only when `HostRewriter::would_rewrite()` says this request has something to rewrite (a Brand resolved, URL rewrite opted in, and a browsed authority that actually differs from the canonical one, or `force_https` upgrading it). Canonical-host crawls keep streaming; Brand-host requests are unchanged and still get their rewrite. `would_rewrite()` and `replace()` share one private `rewrite_plan()`, so the predicate cannot drift from the transform it predicts. Note the exposure was narrower than it looks on Apache/LiteSpeed: the SEO plugin's static-serve rewrite rules are host-scoped to the canonical host, so canonical-host chunk requests never reach PHP there — the installs that paid in full are the ones without those rules in play (nginx, or files not yet written).


## [0.6.0] - 2026-08-30

### Changed
- **Tested against WordPress 7.1.** The e2e harness pinned WordPress 7.0 (`scripts/setup/e2e.sh`) and `readme.txt` advertised the same, which Plugin Check began failing as an error once 7.1 shipped (`outdated_tested_upto_header`) — a plugin whose "Tested up to" trails the current release is dropped from WordPress.org search. Both move together on purpose: bumping only the readme header would advertise compatibility no test run actually exercises.

### Added
- **`%%brand.*%%` tokens now resolve inside block attributes, not just rendered HTML.** `ContentVariables\BlockAttributeSubstitutionService` substitutes on `render_block_data`, before a block's render callback runs. The existing page-buffer pass rewrites final HTML, which is enough for a static block carrying its markup inline (a `core/button` href) but cannot help a dynamic block that escapes an attribute on the way out: core's `core/navigation-link` callback runs `esc_url()` on `url`, and `esc_url()` prepends `http://` to a bare `%%brand.…%%` token because it contains no colon — the buffer pass then substituted inside that mangled value, yielding `http://https://dashboard.example.com/login`. A token in a navigation link was therefore silently unusable. Values are inserted **raw** here, deliberately: the result goes back to the block's own callback, which escapes for its context, so escaping twice would turn a query string into `?a=1&amp;b=2` inside the href. Recurses into nested attribute arrays; non-string attributes keep their types; an unknown token is left literal, matching the buffer pass. Gated exactly like `Rendering\PageBuffer` — admin, AJAX, feeds and REST are skipped, so an author editing the header keeps seeing the token rather than one Brand's resolved link, and the block editor's REST-rendered previews are covered by the same check. `core/navigation` needs a second seam: it renders its children itself (`WP_Navigation_Block_Renderer::get_markup_for_inner_block()` calls `WP_Block::render()` directly), bypassing both places core applies `render_block_data`, so navigation links are handled through core's `block_core_navigation_render_inner_blocks` filter instead — recursing into submenu items, and writing entries back as raw parsed arrays, since `WP_Block::$attributes` is lazily derived from `parsed_block['attrs']` and mutating an already-instantiated block would depend on whether that read has happened yet.

## [0.5.1] - 2026-08-16

### Fixed
- **Sitemaps served on a Brand domain listed canonical-host URLs.** The Another SEO serves its sitemap tree on `template_redirect` at priority 0 and exits before the page buffer opens, and its chunk files are pre-built with canonical-host permalinks — so `https://brand.example/sitemap.xml` and every chunk under it listed `https://canonical.example/…` URLs, which the sitemaps.org same-host rule makes crawlers ignore (robots.txt and page HTML were already rewritten, making the sitemap the odd one out). `Urls\HostRewriter` now subscribes to that plugin's new `taseo_sitemap_xml` egress filter (applied to the live root index and to every chunk served through its WP fallback) and applies the same authority rewrite — string-guarded, delegating to `replace()`, so the usual gates (resolved Brand, URL rewrite opted in) apply. Inert when The Another SEO is absent; requires its side of the filter (v1.2.0+), which also host-scopes its Apache static-serve rules so Brand-host chunk requests reach PHP instead of the raw file.

## [0.5.0] - 2026-08-13

### Added
- **Per-Brand webmaster verification** — every host in a published Brand's URL rules is now pushed to The Another SEO through its `taseo_verification_domains` filter, so each Brand domain carries its own Google Search Console, Bing, Yandex, Yahoo and Meta verification codes, its own verification files, and its own GA4 / Tag Manager / Meta Pixel IDs. Previously one set of codes was emitted on every domain, so only one could be verified at all. The hosts come from the existing rule map, which is already normalized and already cached with invalidation on Brand save and trash; ordering, de-duplication and the default domain belong to the SEO plugin. Inert when that plugin is inactive — nothing applies the filter. Path-scoped rules contribute their host only: a webmaster property is per-host, so Brands on `example.com/a` and `example.com/b` share one set of codes.

## [0.4.0] - 2026-07-25

### Added
- **`mbgs_request_home_url()` public API function** — server-side consumers (e.g. a plugin sending an `Origin` payload to an external API) can request the home URL as seen from the browsed Brand domain: `function_exists( 'mbgs_request_home_url' ) ? mbgs_request_home_url( home_url() ) : home_url()`. Defined in `includes/api.php`; the same-named `mbgs_request_home_url` filter is applied inside the function to its computed result as a third-party extension point — consumers call the function, they never apply the filter. Substitution requires the request's Host+path to have explicitly matched a configured Brand URL rule with URL rewrite enabled, and the passed URL's host to be the site's own `home`/`siteurl` host — the default-Brand fallback and the admin `?mbgs_preview_brand` override never trigger a swap, since neither reflects an operator-configured rule for the browsed Host, and a non-home URL (a CDN asset, an external callback) is never repointed at the Brand host. The scheme honors force-https and the current request but is never downgraded below the passed URL's own, so an `https://` home URL survives a TLS-terminating proxy that leaves `is_ssl()` false. With no rule match or a non-string value the input passes through unchanged; with the plugin inactive the function does not exist, hence the `function_exists()` guard. The substituted authority derives from the client-supplied Host header; it is only ever a host that explicitly matched a configured Brand URL rule — consumers must still treat it as untrusted for anything beyond link/branding selection. First consumer: aucteeno-nexus, whose password-reset/registration `Origin` previously always carried the canonical host, producing wrong-brand emails from Brand domains.

## [0.3.4] - 2026-07-17

### Fixed
- **Content fetched over the REST API on a Brand domain linked back to the canonical domain.** HTML fragments served over REST (infinite-scroll / AJAX card batches — e.g. an auction query loop's `format=html` endpoint) never pass through the page buffer, so on an opted-in Brand host the first server-rendered page linked to the Brand domain but every subsequently loaded batch carried canonical-host permalinks. `Urls\HostRewriter` now applies the authority rewrite to served REST payloads on `rest_pre_echo_response` — the REST egress point: it fires only for responses actually served over HTTP (internal `rest_do_request()` callers never see rewritten data) and it receives the payload after `_links`/`_embedded` are merged, which `rest_post_dispatch` would miss. Scoped to GET/HEAD reads and never `context=edit`, so block-editor reads can't save Brand-host URLs back into post content; a single early Brand resolution gates the walk, so non-Brand REST traffic pays one lookup. REST response *headers* (`Link`, `X-WP-Total`) still carry the canonical host — only the JSON body is rewritten.
- **Duplicate-rule e2e hardened against WordPress core update nags.** Once a newer core than the pinned e2e WordPress is released, every wp-admin page grows an update nag that is also a `.notice-warning`, failing the conflict-notice assertions on Playwright's strict-mode ambiguity (seen with WP 7.0.2). The locator now excludes `.update-nag`.

## [0.3.3] - 2026-07-07

### Fixed
- **Login on a Brand domain bounced the visitor back to the canonical domain.** Server-side redirects (`Location:` headers) never pass through the page buffer, so the URL-rewrite option didn't cover them — a WooCommerce My Account or `wp-login.php` login on a rewriting Brand's host sent the visitor to the origin domain, twice over: `wp_validate_redirect()` allowlists only the canonical home host, so a redirect target already on the Brand host (WooCommerce's referer-based login redirect, `wp-login.php`'s `redirect_to`) was rejected and swapped for its canonical-host fallback; and that fallback (built from `home_url()`, like logout/add-to-cart/PRG targets generally) carried the canonical host with nothing to rewrite it. `Urls\HostRewriter` now adds the browsed Brand host to `allowed_redirect_hosts` and rewrites canonical-host `Location:` targets to the browsed authority on the `wp_redirect` filter (frontend only). Loop guard: a GET/HEAD redirect whose rewritten target is exactly the current URL is left untouched — redirecting a GET to itself can only loop, and the only legitimate source of such a target is a www/apex canonicalizer (`Urls\HostCanonicalizer` or a web-server rule) whose cross-form 301 must survive; the comparison is scheme-strict on purpose so https-forcing redirects still move onto the Brand host.

## [0.3.2] - 2026-07-06

### Changed
- **Cheaper per-request image replacement.** `Media\ImageUrlReplacer` now uses a single `strtr()` pass instead of `str_replace()` with parallel key/value arrays. PHP's array `str_replace()` scans the whole page once *per mapping* (cost ∝ page-size × number of image replacements); `strtr()` scans once total and substitutes the longest match at each position, so the cost is ∝ page-size regardless of how many replacements a Brand defines — and it can't cascade a replacement URL into a later mapping. On an uncached site with ~20 replacements this dropped the pass from ~240 µs to ~80 µs on a 64 KB page (and ~2.0 ms to ~0.7 ms on 512 KB). The map's longest-first ordering is no longer relied upon here (`strtr()` is inherently longest-match).
- **`Urls\HostRewriter` rewrites all canonical hosts in one pass.** When `home` and `siteurl` resolve to different hosts it previously ran one full regex pass per host; the hosts are now combined into a single alternation so the page is scanned once. Same host-boundary safety and URL-form coverage (absolute, protocol-relative, JSON-escaped, any port).

### Fixed
- **Brand custom CSS silently dropped on save** on security-hardened sites (`DISALLOW_UNFILTERED_HTML`, or a security plugin that revokes `unfiltered_html`), where even the administrator lacks `edit_css`. The 0.3.1 preset fix rescued a Brand's palette but not its top-level custom CSS (`styles.css` — the "Additional CSS" a theme like GlobalAg ships): core's `wp_filter_global_styles_post()` keeps `css` only for users with `edit_css`, so it kept vanishing while the palette came back, leaving the Brand's styles half-applied. `GlobalStyles\GlobalStylesPostService::update_global_styles()` now applies core's value-level safety itself (`WP_Theme_JSON::remove_insecure_properties()` — origin-keyed presets kept, style values `safecss`-filtered), re-attaches the Brand's own custom CSS sanitized against `</style>`/markup breakout, and suspends only `wp_filter_global_styles_post` (at its real registered priority) for that one controlled write so the CSS survives. The Brand CPT is already gated at `edit_theme_options`, so this keeps the operator's own CSS without weakening any other sanitization.
- **Brand-host asset URLs inside custom CSS no longer stranded on the canonical host.** Because the custom CSS above was being dropped before it reached the page, any canonical-host asset URLs it referenced (e.g. `@font-face`/`background: url(...)` fonts and images) never made it into the buffer for `Urls\HostRewriter` to rewrite — so on a rewriting Brand's domain those assets appeared to load cross-host. With the custom CSS preserved, `HostRewriter` rewrites its canonical-host URLs to the browsed Brand host along with the rest of the page, so the assets load same-host.

## [0.3.1] - 2026-07-06

### Added
- **Cross-origin (CORS) headers for cross-brand assets** — a new `Cors\CorsHeaders` service, hooked to `send_headers`, validates the request `Origin` against the set of known hosts (the canonical `home`/`siteurl` plus every host from published Brands' URL rules) and reflects a matching origin back as `Access-Control-Allow-Origin` with `Vary: Origin` (both `http` and `https` accepted per host). This unblocks assets (CSS, JS, fonts) that a page rendered on a Brand domain loads from the canonical domain — previously handled externally via `WP_BRAND_HOSTS`, now derived from the plugin's own Brand configuration. Skipped for admin/AJAX/REST requests.

### Fixed
- **Global styles silently dropped on save** for any user without the `unfiltered_html` capability (multisite site admins; security-hardened single sites). Core registers `wp_filter_global_styles_post()` on `content_save_pre` for those users, which re-runs `WP_Theme_JSON::remove_insecure_properties()` over the saved post and preserves only origin-keyed presets — so a flat `settings.color.palette` list (what an admin pastes into the Global Styles box) collapsed to `{version, isGlobalStylesUserThemeJSON}`. `GlobalStyles\GlobalStylesPostService::update_global_styles()` now normalizes the submitted theme.json through `WP_Theme_JSON` before writing, so presets are stored in the origin-keyed form that survives that filter (and renders identically). kses still runs on the write — unsafe styles are sanitized exactly as core intends; the fix only hands core data in the shape it keeps.
- **Redirect loop** between the www and apex host forms when a web server (nginx/Apache) or another plugin canonicalizes the host in the opposite direction to a Brand's `canonical_host_form`. `Urls\HostCanonicalizer` now defers to the WordPress Site Address: for the install's own domain it will not 301 to a form that opposes the `home`/`siteurl` host form, so it can no longer fight core's `redirect_canonical` or a Site-Address-following web server. Multi-domain Brands (a different apex than the install) are unaffected — their chosen form is always honored. See `docs/superpowers/specs/2026-07-06-host-form-canonicalization-loop-fix-design.md`.

## [0.3.0] - 2026-07-06

### Added
- Per-Brand **canonical host form** (www/apex) for the URL Rewrite option: a new admin radio (`mbgs_url_rewrite_host_form`, stored as `canonical_host_form` in `url_rewrite`) lets a Brand declare `www` or `apex` as its preferred form. A new `Urls\HostCanonicalizer`, hooked to `template_redirect` at priority 1 (before `PageBuffer` opens its buffer), 301-redirects visitors on the non-preferred form to the preferred one; `Urls\HostForm` supplies the pure www↔apex transforms and `Urls\RequestAuthority` the shared current-request-authority helper (also adopted by `HostRewriter`). After the redirect the browsed host is already the preferred form, so `HostRewriter`'s existing canonical→browsed rewrite applies with no further changes.

## [0.2.0] - 2026-07-05

### Added
- Per-Brand **URL rewrite** option (new "URL Rewrite" meta box, opt-in): canonical `home`/`siteurl` URLs in the rendered HTML are rewritten to the domain being browsed — host/port only, never paths — covering absolute, protocol-relative, and JSON-escaped forms, via a new `Urls\HostRewriter` transformer that runs last in the page buffer. A companion "Force https" toggle upgrades rewritten URLs; without it, the visitor's current scheme is matched.
- `redirect_canonical` guard for rewriting Brands: host-only canonical redirects are cancelled so visitors stay on the Brand domain, while path/query canonicalization (and force-https upgrade redirects) still work on the browsed host.

### Changed
- All per-Brand data consolidated into a single `_mbgs_settings` meta entry, hydrated through a readonly `BrandSettings` value object by `BrandRepository` — one gateway with a per-request memo, per-Brand `mbgs_brand_settings_<id>` transients, and an `mbgs_default_brand` transient (all dropped automatically on Brand save, trash, untrash, and delete). The old per-concern `_mbgs_*` meta keys were removed outright (pre-production; no migration shipped).
- Functional e2e environment hardened for host-dependent testing: `wp server`'s router follows the incoming Host header, so the suite now pins the canonical URLs via an mu-plugin, and a new spec exercises URL rewriting using `127.0.0.1` as a second domain.

## [0.1.1] - 2026-07-04

### Added
- Developer documentation: `CLAUDE.md`, `README.md`, `CONTRIBUTORS.md`, and this `CHANGELOG.md`.
- End-to-end test infrastructure: a native-PHP (+ official SQLite drop-in) Playwright functional suite (`tests/e2e/functional/`) and a WP-CLI-runner WordPress.org Plugin Check suite (`tests/e2e/check-plugin/`) covering all checks including the 5 runtime ones, both installing the plugin from the packaged `-test` zip built fresh each run, a dedicated e2e image (`tests/e2e/Dockerfile`), shared suite-runner scripts (`scripts/tests/`), and a GitHub Actions PR gate.
- GitHub release pipeline (`.github/workflows/release.yml`): every push to `master` re-runs the full gate (PHPCS, PHPUnit, both e2e suites), builds the release zip, tags `v<version>` from `package.json`, and publishes a GitHub Release — powered by portable `scripts/setup/` + `scripts/tests/` shell scripts that run identically inside the local Docker images (now `ubuntu:24.04`-based) and natively on GitHub's `ubuntu-24.04` runners.
- Brand identity overrides — per-Brand logo, site title, tagline, and favicon (site icon), applied on the frontend via `pre_option_site_logo`, `theme_mod_custom_logo`, `pre_option_blogname`, `pre_option_blogdescription`, and `pre_option_site_icon` filters so core builds all the surrounding markup (srcset, alt, icon sizes).
- Per-Brand image replacements — swap any image for a per-Brand counterpart, set from a new "Image Replacements" meta box on the Brand or from an inspector panel on the core Image block. Replacement pairs are precomputed at save time into a flat URL map (full size + every registered size variant) so rendering costs one meta read and one `str_replace()` pass, not attachment queries; the map is kept truthful across attachment metadata edits and deletions.
- Block-editor Brand preview — a sidebar for picking a Brand and previewing its image/identity swaps directly on the editor canvas, plus a capability-gated `?mbgs_preview_brand=<id>` frontend preview link so admins can see a page exactly as a given Brand would render it (only honored after `init`; falls back to normal resolution before then).
- New `mbgs/v1` REST namespace (`ReplacementsController`) behind the editor UIs: `GET`/`POST /replacements` (per-image replacement rows), `GET /brands`, `GET /preview-map` — all gated by `edit_theme_options`.
- `@wordpress/scripts` editor build (`npm run build:editor` / `start:editor`, source in `src/`, output to `assets/build/`), wired into the release/test zip pipeline so the editor bundle is always built before packaging.
- A "View current global styles (JSON)" reference link under the raw-JSON textarea in the Brand styles meta box, opening core's `GET /wp/v2/global-styles/themes/{stylesheet}` REST route in a new tab so admins can see the active theme's valid style fields/values while composing overrides.

### Changed
- The frontend output buffer was refactored into a single `PageBuffer` (`includes/Rendering/`) that runs an ordered list of transformers — variable substitution, then image URL replacement — in one `ob_start()` pass. `VariableSubstitutionService` no longer owns the buffer itself; it now exposes `replace()` for `PageBuffer` to call.

### Fixed
- Array input to the Brand styles-JSON admin field (`mbgs_styles_json[]=`) caused a PHP `TypeError` fatal in the save handler; non-string input is now rejected.
- Cleared all six Plugin Check / PHPCS warnings (an exclusionary `post__not_in` query, default-Brand flag-lookup slow-query warnings, and the unsanitized styles-JSON input) — `make check-plugin` now reports 0 errors, 0 warnings.

## [0.1.0] - 2026-07-02

### Added
- Initial release.
- `mbgs_brand` custom post type as the Brand aggregate root, gated behind the `edit_theme_options` capability.
- URL rule matching (host and host+path), with most-specific-rule-wins resolution and path-segment-boundary prefix matching.
- Per-Brand global style overrides merged over the active theme at render time via the `wp_theme_json_data_user` filter — no theme edits, no child theme.
- `%%brand.*%%` content-variable substitution across the rendered page (skipped for REST, admin-ajax, and feeds).
- Optional default Brand as the fallback for unmatched requests.
- Duplicate-rule rejection with an admin notice; overlapping-but-different rules allowed by design.

[Unreleased]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.7.0...HEAD
[0.7.0]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.6.1...v0.7.0
[0.6.1]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.6.0...v0.6.1
[0.6.0]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.5.1...v0.6.0
[0.5.1]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.5.0...v0.5.1
[0.5.0]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.3.4...v0.4.0
[0.3.4]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.3.3...v0.3.4
[0.3.3]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.3.2...v0.3.3
[0.3.2]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/theanother/the-another-multi-brand-global-styles/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/theanother/the-another-multi-brand-global-styles/releases/tag/v0.1.0
