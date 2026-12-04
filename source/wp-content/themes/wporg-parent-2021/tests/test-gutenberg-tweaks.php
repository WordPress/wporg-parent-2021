<?php
/**
 * Tests for Gutenberg/Core tweaks.
 *
 * @package wporg-parent-2021
 */

declare( strict_types = 1 );

namespace WordPressdotorg\Theme\Parent_2021\Tests;

use function WordPressdotorg\Theme\Parent_2021\Gutenberg_Tweaks\convert_inline_style_to_rtl;
use function WordPressdotorg\Theme\Parent_2021\Gutenberg_Tweaks\render_index_title;

defined( 'ABSPATH' ) || die();

/**
 * Cover RTL inline style/class flipping and index query title rendering.
 */
class Test_Gutenberg_Tweaks extends \WP_UnitTestCase {

	/**
	 * Original text direction of `$wp_locale`, restored in `tear_down()`.
	 *
	 * @var string
	 */
	protected string $orig_text_direction = 'ltr';

	/**
	 * Force RTL mode for tests in this class.
	 *
	 * @return void
	 */
	public function set_up(): void {
		parent::set_up();

		$this->orig_text_direction            = (string) ( $GLOBALS['wp_locale']->text_direction ?? 'ltr' );
		$GLOBALS['wp_locale']->text_direction = 'rtl';
	}

	/**
	 * Restore text direction.
	 *
	 * @return void
	 */
	public function tear_down(): void {
		$GLOBALS['wp_locale']->text_direction = $this->orig_text_direction;

		parent::tear_down();
	}

	/**
	 * Flip left/right inline styles and alignment classes in attributes while leaving custom properties, prose, and code text intact.
	 *
	 * @return void
	 */
	public function test_convert_inline_style_to_rtl_flips_only_attributes(): void {
		$input = '<div class="wp-block-group has-text-align-left" style="--my-padding-left:1px;padding-left:var(--padding-left);padding-right:20px;border-left-color:red;border-right:2px solid #fff;margin-left:5px;margin-right:15px;">'
			. '<p class="has-text-align-right">Use padding-left and has-text-align-left in prose.</p>'
			. '<code>padding-left: 10px;</code>'
			. '</div>';

		$expected = '<div class="wp-block-group has-text-align-right" style="--my-padding-left:1px;padding-right:var(--padding-left);padding-left:20px;border-right-color:red;border-left:2px solid #fff;margin-right:5px;margin-left:15px;">'
			. '<p class="has-text-align-left">Use padding-left and has-text-align-left in prose.</p>'
			. '<code>padding-left: 10px;</code>'
			. '</div>';

		$this->assertSame( $expected, convert_inline_style_to_rtl( $input ) );
	}

	/**
	 * Render index query title with escaped translation.
	 *
	 * @return void
	 */
	public function test_render_index_title_inserts_and_escapes_all_posts(): void {
		$this->assertSame(
			'<h1 class="wp-block-query-title">All posts</h1>',
			render_index_title(
				'<h1 class="wp-block-query-title"></h1>',
				array( 'attrs' => array( 'type' => 'index' ) )
			)
		);

		$this->assertSame(
			'<h1 class="wp-block-query-title"></h1>',
			render_index_title(
				'<h1 class="wp-block-query-title"></h1>',
				array( 'attrs' => array( 'type' => 'archive' ) )
			)
		);

		$filter = static function ( string $translation, string $text ): string {
			return 'All posts' === $text ? 'All <script>posts</script>' : $translation;
		};
		add_filter( 'gettext_wporg', $filter, 10, 2 );

		try {
			$output = render_index_title(
				'<h2 class="wp-block-query-title"></h2>',
				array( 'attrs' => array( 'type' => 'index' ) )
			);
		} finally {
			remove_filter( 'gettext_wporg', $filter, 10 );
		}

		$this->assertSame(
			'<h2 class="wp-block-query-title">All &lt;script&gt;posts&lt;/script&gt;</h2>',
			$output
		);
	}
}
