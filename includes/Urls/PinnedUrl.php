<?php
/**
 * Pinned URL
 *
 * @package MultiBrandGlobalStyles
 * @since 0.7.0
 */

namespace TheAnother\Plugin\MultiBrandGlobalStyles\Urls;

/**
 * Class PinnedUrl
 *
 * Lets a URL on the canonical host survive the HostRewriter pass unchanged.
 *
 * The rewriter moves every canonical-host URL in the page to the browsed
 * Brand host, which is right for links but wrong for a URL that must name the
 * canonical host on purpose: a cross-domain `<link rel="canonical">` pointing
 * a Brand host's copy of a page at its home on the canonical host, and the
 * matching JSON-LD `url`.
 *
 * `pin()` inserts a marker label in front of the host
 * (`https://mbgs-pinned.www.example.com/path`). The rewriter's host pattern is
 * anchored right after the slashes, so it no longer matches. `restore()` runs
 * as the last page transformer, after the rewrite, and removes the marker in
 * both the plain and the JSON-escaped form. A pinned URL stays a syntactically
 * valid URL in between, so esc_url() and wp_json_encode() keep it intact.
 */
class PinnedUrl {

	/**
	 * Label inserted in front of the host.
	 *
	 * @var string
	 */
	public const MARKER = 'mbgs-pinned.';

	/**
	 * Mark an absolute http(s) URL so the host rewrite skips it.
	 *
	 * Anything else (relative, protocol-relative, other schemes, already
	 * pinned) comes back unchanged.
	 *
	 * @param string $url URL to pin.
	 * @return string Pinned URL, or the input unchanged.
	 */
	public function pin( string $url ): string {
		if ( 1 !== preg_match( '#^(https?://)(?!' . preg_quote( self::MARKER, '#' ) . ')([^/?\#]+.*)$#is', $url, $matches ) ) {
			return $url;
		}

		return $matches[1] . self::MARKER . $matches[2];
	}

	/**
	 * Remove every pin marker from rendered output.
	 *
	 * @param string $html Rendered page HTML.
	 * @return string HTML with pinned URLs back to their real form.
	 */
	public function restore( string $html ): string {
		if ( ! str_contains( $html, self::MARKER ) ) {
			return $html;
		}

		return str_replace(
			array( '\\/\\/' . self::MARKER, '//' . self::MARKER ),
			array( '\\/\\/', '//' ),
			$html
		);
	}
}
