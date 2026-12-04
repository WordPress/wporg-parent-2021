<?php
/**
 * Gutenberg/Core Tweaks
 *
 * This file contains workarounds for issues in WP core or gutenberg, that may be fixed in future updates.
 */

namespace WordPressdotorg\Theme\Parent_2021\Gutenberg_Tweaks;

defined( 'WPINC' ) || die();

/**
 * Actions and filters.
 */
add_filter( 'get_the_archive_title_prefix', __NAMESPACE__ . '\modify_archive_title_prefix' );
add_filter( 'render_block_data', __NAMESPACE__ . '\custom_query_block_attributes' );
add_filter( 'render_block_core/pattern', __NAMESPACE__ . '\convert_inline_style_to_rtl', 20 );
add_filter( 'render_block_data', __NAMESPACE__ . '\flip_layout_alignment_rtl' );
add_filter( 'render_block_core/query-title', __NAMESPACE__ . '\render_index_title', 10, 2 );
add_filter( 'render_block_core/post-author-name', __NAMESPACE__ . '\render_author_prefix', 10, 2 );

/**
 * Blank out the archive title prefix sometimes.
 *
 * We want the prefix when it's used in `query-title-banner`, but not in `local-header`.
 *
 * TODO This filter can be removed if/when this issue is resolved: https://github.com/WordPress/gutenberg/issues/30519
 *
 * @return string
 */
function modify_archive_title_prefix( $prefix ) {
	if ( is_category() || is_post_type_archive() ) {
		$prefix = '';
	}

	return $prefix;
}

/**
 * Support some additional pseudo-attributes for the wp:query block; notably category slugs.
 *
 * This could be removed if https://github.com/WordPress/gutenberg/issues/36785 is resolved.
 *
 * @param array $parsed_block The block being rendered.
 *
 * @return array
 */
function custom_query_block_attributes( $parsed_block ) {
	if ( 'core/query' === $parsed_block['blockName'] ) {
		// If the block has a `category` attribute, then find the corresponding cat ID and set the `categoryIds` attribute.
		// TODO: support multiple?
		if ( isset( $parsed_block['attrs']['query']['category'] ) ) {
			$category = get_category_by_slug( $parsed_block['attrs']['query']['category'] );
			if ( $category ) {
				$parsed_block['attrs']['query']['categoryIds'] = [ $category->term_id ];
			}
		}
		if ( isset( $parsed_block['attrs']['query']['tag'] ) ) {
			$tag = get_term_by( 'slug', $parsed_block['attrs']['query']['tag'], 'post_tag' );
			if ( $tag ) {
				$parsed_block['attrs']['query']['tagIds'] = [ $tag->term_id ];
			}
		}
	}

	return $parsed_block;
}

/**
 * Flip inline styles and class names when using RTL display.
 *
 * @param string $content Content of the current pattern.
 * @return string The updated content.
 */
function convert_inline_style_to_rtl( $content ) {
	if ( ! is_rtl() ) {
		return $content;
	}

	if ( ! preg_match( '/(?:border|padding|margin|has-text-align)-(?:left|right)/i', $content ) ) {
		return $content;
	}

	$processor = new \WP_HTML_Tag_Processor( $content );
	while ( $processor->next_tag() ) {
		$style = $processor->get_attribute( 'style' );
		if ( is_string( $style ) && '' !== $style ) {
			$flipped_style = preg_replace_callback(
				'/((?:^|;)\s*)(border|padding|margin)-(left|right)((?:-[a-z-]+)?\s*:)/i',
				static function ( $matches ) {
					$side = 'left' === strtolower( $matches[3] ) ? 'right' : 'left';
					return $matches[1] . $matches[2] . '-' . $side . $matches[4];
				},
				$style
			);
			if ( $flipped_style !== $style ) {
				$processor->set_attribute( 'style', $flipped_style );
			}
		}

		$has_left  = $processor->has_class( 'has-text-align-left' );
		$has_right = $processor->has_class( 'has-text-align-right' );
		if ( $has_left !== $has_right ) {
			if ( $has_left ) {
				$processor->remove_class( 'has-text-align-left' );
				$processor->add_class( 'has-text-align-right' );
			} else {
				$processor->remove_class( 'has-text-align-right' );
				$processor->add_class( 'has-text-align-left' );
			}
		}
	}

	return $processor->get_updated_html();
}

/**
 * Flip layout alignment (right/left) when using an RTL display.
 *
 * @param array $parsed_block The block being rendered.
 *
 * @return array
 */
function flip_layout_alignment_rtl( $parsed_block ) {
	if ( ! is_rtl() ) {
		return $parsed_block;
	}

	if (
		isset( $parsed_block['attrs']['layout']['justifyContent'] ) &&
		isset( $parsed_block['attrs']['layout']['type'] ) &&
		'flex' !== $parsed_block['attrs']['layout']['type']
	) {
		if ( 'left' === $parsed_block['attrs']['layout']['justifyContent'] ) {
			$parsed_block['attrs']['layout']['justifyContent'] = 'right';
		} else if ( 'right' === $parsed_block['attrs']['layout']['justifyContent'] ) {
			$parsed_block['attrs']['layout']['justifyContent'] = 'left';
		}
	}

	return $parsed_block;
}

/**
 * Replace the empty header when "type" is our custom "index".
 *
 * @param string   $content Content of the current post.
 * @param WP_Block $block
 * @return string The updated content.
 */
function render_index_title( $content, $block ) {
	if ( isset( $block['attrs']['type'] ) && 'index' === $block['attrs']['type'] ) {
		// Replace `></h` to capture empty tags of all heading levels.
		return str_replace( '></h', '>' . esc_html__( 'All posts', 'wporg' ) . '</h', $content );
	}
	return $content;
}

/**
 * Add the "by" string to the post author block in an i18n-friendly way.
 *
 * @param string   $content Content of the current block.
 * @param WP_Block $block
 * @return string The updated content.
 */
function render_author_prefix( $content, $block ) {
	if ( preg_match( '#(<div[^>]*>)(.*)(</div>)#', $content, $matches ) ) {
		// translators: %s is the author name.
		$content = $matches[1] . sprintf( __( 'By %s', 'wporg' ), $matches[2] ) . $matches[3];
	}
	return $content;
}
