<?php
declare(strict_types=1);

namespace TheAnother\Plugin\MultiBrandGlobalStyles\Tests\Urls;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use TheAnother\Plugin\MultiBrandGlobalStyles\Brand\BrandRepository;
use TheAnother\Plugin\MultiBrandGlobalStyles\Brand\BrandResolver;
use TheAnother\Plugin\MultiBrandGlobalStyles\Brand\BrandSettings;
use TheAnother\Plugin\MultiBrandGlobalStyles\Urls\CanonicalAuthority;
use TheAnother\Plugin\MultiBrandGlobalStyles\Urls\HostRewriter;
use TheAnother\Plugin\MultiBrandGlobalStyles\Urls\PinnedUrl;
use TheAnother\Plugin\MultiBrandGlobalStyles\Urls\RequestAuthority;

#[CoversClass( PinnedUrl::class )]
#[UsesClass( HostRewriter::class )]
#[UsesClass( BrandSettings::class )]
#[UsesClass( CanonicalAuthority::class )]
#[UsesClass( RequestAuthority::class )]
class PinnedUrlTest extends TestCase {
	use MockeryPHPUnitIntegration;

	private PinnedUrl $pinned;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->pinned = new PinnedUrl();
	}

	protected function tearDown(): void {
		unset( $_SERVER['HTTP_HOST'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_pins_an_absolute_https_url(): void {
		$this->assertSame(
			'https://mbgs-pinned.canonical.com/auctioneer/acme/?a=1#f',
			$this->pinned->pin( 'https://canonical.com/auctioneer/acme/?a=1#f' )
		);
	}

	public function test_pins_http_and_keeps_the_port(): void {
		$this->assertSame( 'http://mbgs-pinned.canonical.com:8080/x', $this->pinned->pin( 'http://canonical.com:8080/x' ) );
	}

	/**
	 * @return array<string, array{0: string}>
	 */
	public static function untouched_inputs(): array {
		return array(
			'relative'           => array( '/auctioneer/acme/' ),
			'protocol-relative'  => array( '//canonical.com/x' ),
			'other scheme'       => array( 'mailto:someone@canonical.com' ),
			'empty'              => array( '' ),
			'no host'            => array( 'https:///x' ),
			'already pinned'     => array( 'https://mbgs-pinned.canonical.com/x' ),
		);
	}

	#[DataProvider( 'untouched_inputs' )]
	public function test_leaves_anything_else_unchanged( string $input ): void {
		$this->assertSame( $input, $this->pinned->pin( $input ) );
	}

	public function test_restores_the_plain_and_json_escaped_forms(): void {
		$html = '<link rel="canonical" href="https://mbgs-pinned.canonical.com/x" />'
			. '<script type="application/ld+json">{"url":"https:\/\/mbgs-pinned.canonical.com\/x"}</script>';

		$this->assertSame(
			'<link rel="canonical" href="https://canonical.com/x" />'
			. '<script type="application/ld+json">{"url":"https:\/\/canonical.com\/x"}</script>',
			$this->pinned->restore( $html )
		);
	}

	public function test_restore_without_a_marker_returns_the_html_untouched(): void {
		$html = '<a href="https://canonical.com/x">x</a>';

		$this->assertSame( $html, $this->pinned->restore( $html ) );
	}

	/**
	 * The whole point: on a Brand host the rewrite moves every canonical-host
	 * URL to the browsed host, except a pinned one, which comes out naming the
	 * canonical host once the restore pass has run after it.
	 */
	public function test_a_pinned_url_survives_the_host_rewrite(): void {
		$brand_resolver   = Mockery::mock( BrandResolver::class );
		$brand_repository = Mockery::mock( BrandRepository::class );
		$brand_resolver->shouldReceive( 'resolve_current_request' )->andReturn( 5 );
		$brand_repository->shouldReceive( 'get_settings' )
			->with( 5 )
			->andReturn( BrandSettings::from_meta( array( 'url_rewrite' => array( 'enabled' => true ) ) ) );
		Functions\when( 'get_option' )->justReturn( 'https://canonical.com' );
		Functions\when( 'is_ssl' )->justReturn( true );
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
		Functions\when( 'sanitize_text_field' )->returnArg();
		Functions\when( 'wp_unslash' )->returnArg();
		$_SERVER['HTTP_HOST'] = 'brand.com';

		$rewriter = new HostRewriter( $brand_resolver, $brand_repository );
		$pinned   = $this->pinned->pin( 'https://canonical.com/x' );
		$json     = (string) json_encode( array( 'url' => $pinned ) );

		$html = '<link rel="canonical" href="' . $pinned . '" />'
			. '<script>' . $json . '</script>'
			. '<a href="https://canonical.com/y">y</a>';

		$this->assertSame(
			'<link rel="canonical" href="https://canonical.com/x" />'
			. '<script>{"url":"https:\/\/canonical.com\/x"}</script>'
			. '<a href="https://brand.com/y">y</a>',
			$this->pinned->restore( $rewriter->replace( $html ) )
		);
	}
}
