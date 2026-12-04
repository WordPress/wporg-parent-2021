<?php

namespace WordPressdotorg\Theme\Parent_2021;

use function WordPressdotorg\MU_Plugins\Global_Fonts\get_font_stylesheet_url;

defined( 'WPINC' ) || die();

require_once __DIR__ . '/inc/gutenberg-tweaks.php';
require_once __DIR__ . '/inc/block-styles.php';
require_once __DIR__ . '/inc/rosetta-styles.php';
require_once __DIR__ . '/inc/pattern-shortcodes.php';

/**
 * Actions and filters.
 */
add_action( 'after_setup_theme', __NAMESPACE__ . '\theme_support', 9 );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets' );
add_filter( 'author_link', __NAMESPACE__ . '\use_wporg_profile_for_author_link', 10, 3 );
add_filter( 'render_block_core/pattern', __NAMESPACE__ . '\add_aria_hidden_to_arrows', 19 );
add_filter( 'the_content', __NAMESPACE__ . '\add_aria_hidden_to_arrows', 19 );
add_filter( 'wp_theme_json_data_theme', __NAMESPACE__ . '\merge_parent_child_theme_json' );

/**
 * Register theme support.
 */
function theme_support() {
	// Alignwide and alignfull classes in the block editor.
	add_theme_support( 'align-wide' );

	// Add support for responsive embedded content.
	// https://github.com/WordPress/gutenberg/issues/26901
	add_theme_support( 'responsive-embeds' );

	// Add support for editor styles.
	$suffix = is_rtl() ? '-rtl' : '';
	add_theme_support( 'editor-style' );
	if ( function_exists( 'WordPressdotorg\MU_Plugins\Global_Fonts\get_font_stylesheet_url' ) ) {
		add_editor_style( get_font_stylesheet_url() );
	}
	add_editor_style( "/build/editor{$suffix}.css" );

	// Add support for post thumbnails.
	add_theme_support( 'post-thumbnails' );

	// Declare that there are no <title> tags and allow WordPress to provide them
	add_theme_support( 'title-tag' );

	// Experimental support for adding blocks inside nav menus
	add_theme_support( 'block-nav-menus' );

	register_block_pattern_category(
		'wporg',
		array(
			'label' => __( 'WordPress.org', 'wporg' ),
		)
	);
}

/**
 * Enqueue scripts and styles.
 */
function enqueue_assets() {
	wp_enqueue_style(
		'wporg-parent-2021-style',
		get_template_directory_uri() . '/build/style.css',
		array( 'wporg-global-fonts', 'wporg-parent-block-styles' ),
		filemtime( __DIR__ . '/build/style.css' )
	);
	wp_style_add_data( 'wporg-parent-2021-style', 'rtl', 'replace' );

	wp_enqueue_style(
		'wporg-parent-2021-print',
		get_template_directory_uri() . '/build/print.css',
		array( 'wporg-parent-2021-style' ),
		filemtime( __DIR__ . '/build/print.css' ),
		'print'
	);
	wp_style_add_data( 'wporg-parent-2021-print', 'rtl', 'replace' );

	// Preload the heading font.
	if ( is_callable( 'global_fonts_preload' ) ) {
		/*
		 * translators: Font subset for your locale. Can be any of cyrillic,
		 * cyrillic-ext, greek, greek-ext, vietnamese, latin, latin-ext.
		 * Do not translate into your own language. If you don't use EB Garamond
		 * for headings, you can ignore this.
		 */
		$subsets = _x( 'latin', 'EB Garamond subsets, comma separated', 'wporg' );
		list( $font, $subsets ) = apply_filters( 'wporg_preload_heading_font', [ 'EB Garamond', $subsets ] );
		global_fonts_preload( $font, $subsets );
	}
}

/**
 * Swap out the normal author archive link for the author's wp.org profile link.
 *
 * @param string $link            Overwritten.
 * @param int    $author_id       Unused.
 * @param string $author_nicename Used as the slug in the profiles URL.
 *
 * @return string
 */
function use_wporg_profile_for_author_link( $link, $author_id, $author_nicename ) {
	return sprintf(
		'https://profiles.wordpress.org/%s/',
		$author_nicename
	);
}

/**
 * Wrap arrow characters in an aria-hidden span tag to prevent screen readers
 * from announcing them.
 *
 * @param string $content Content of the post or block.
 * @return string The updated content.
 */
function add_aria_hidden_to_arrows( $content ) {
	// Most content has no arrows, so skip splitting it into tokens.
	if ( ! preg_match( '/[←↑→↓↔↕↖↗↘↙]/u', $content ) ) {
		return $content;
	}

	// Only replace within text nodes, so the span's quotes can't corrupt attributes that contain an arrow.
	$textarr = wp_html_split( $content );

	// Don't inject markup where a span would be literal text or invalid content.
	$tags_to_ignore       = 'code|pre|style|script|textarea|select|svg';
	$ignore_block_element = '';

	foreach ( $textarr as &$chunk ) {
		if ( '' === $chunk ) {
			continue;
		}

		if ( '<' === $chunk[0] ) {
			if ( '' === $ignore_block_element && preg_match( '/^<(' . $tags_to_ignore . ')(?=[\s\/>])/', $chunk, $matches ) ) {
				$ignore_block_element = $matches[1];
			} elseif ( '</' . $ignore_block_element . '>' === $chunk ) {
				$ignore_block_element = '';
			}
			continue;
		}

		if ( '' === $ignore_block_element ) {
			$chunk = preg_replace( '/([←↑→↓↔↕↖↗↘↙])/u', '<span aria-hidden="true" class="wp-exclude-emoji">\1</span>', $chunk );
		}
	}
	unset( $chunk );

	return implode( '', $textarr );
}

/**
 * Merge the child theme's theme.json into the parent theme.json.
 *
 * Pull the parent theme's values for array settings out and merge them by slug
 * with the values in the child theme. This prevents values in the child theme
 * from blowing away the parent theme's settings.
 *
 * Additional settings are merged correctly, since they're objects (and merged
 * by key).
 *
 * See https://github.com/WordPress/gutenberg/issues/40557.
 *
 * @param WP_Theme_JSON_Data $theme_json Parsed child theme.json.
 *
 * @return WP_Theme_JSON_Data The updated theme.json settings.
 */
function merge_parent_child_theme_json( $theme_json ) {
	// Nothing to merge if this is not a child theme.
	if ( get_template_directory() === get_stylesheet_directory() ) {
		return $theme_json;
	}

	$child_theme = $theme_json->get_data();

	if ( empty( $child_theme['settings'] ) ) {
		return $theme_json;
	}

	static $cached_parent_settings = null;

	if ( null === $cached_parent_settings ) {
		$parent_json_data = wp_json_file_decode( get_template_directory() . '/theme.json', [ 'associative' => true ] ) ?: [];
		$parent_theme     = class_exists( 'WP_Theme_JSON_Gutenberg' )
			? new \WP_Theme_JSON_Gutenberg( $parent_json_data )
			: new \WP_Theme_JSON( $parent_json_data );

		$cached_parent_settings = $parent_theme->get_settings();
	}

	$child_settings = $child_theme['settings'];

	$sections = [
		'color'      => [ 'duotone', 'gradients', 'palette' ],
		'typography' => [ 'fontFamilies', 'fontSizes' ],
		'spacing'    => [ 'spacingSizes' ],
	];

	foreach ( $sections as $section => $keys ) {
		foreach ( $keys as $key ) {
			if ( ! empty( $child_settings[ $section ][ $key ]['theme'] ) ) {
				$child_settings[ $section ][ $key ]['theme'] = _merge_by_slug(
					$cached_parent_settings[ $section ][ $key ]['theme'] ?? [],
					$child_settings[ $section ][ $key ]['theme']
				);
			}
		}
	}

	return $theme_json->update_with(
		[
			'version'  => $child_theme['version'] ?? 2,
			'settings' => $child_settings,
		]
	);
}

/**
 * Merge two (or more) arrays, de-duplicating by the `slug` key.
 *
 * If any values in later arrays have slugs matching earlier items, the earlier
 * items are overwritten with the later value.
 *
 * @param array ...$arrays A list of arrays of associative arrays, each item
 *                         must have a `slug` key.
 *
 * @return array The combined array, unique by `slug`. Empty if any item is
 *               missing a slug.
 */
function _merge_by_slug( ...$arrays ) {
	$valid_arrays = array_filter( $arrays, 'is_array' );
	$combined     = array_merge( ...$valid_arrays );
	$result   = [];

	foreach ( $combined as $value ) {
		if ( ! is_array( $value ) || ! isset( $value['slug'] ) ) {
			return [];
		}

		$result[ $value['slug'] ] = $value;
	}
	return array_values( $result );
}

/**
 * Increase the "Big image" threshold so our full-size high-DPI-ready images are
 * not scaled down.
 */
add_filter(
	'big_image_size_threshold',
	function() {
		// 3200 = 2 × 1600px for full-width images on wide screens.
		return 3200;
	}
);

/**
 * Make posts and pages available for export from the staging site, so the import script can
 * fetch them to a local dev environment.
 */
add_filter(
	'wporg_export_context_post_types',
	function( $types ) {
		return array_merge(
			$types,
			[
				'post',
				'page',
			]
		);
	}
);
