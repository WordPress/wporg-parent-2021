<?php
/**
 * Block Styles & Variations
 *
 * Load the CSS, JS, and register custom styles.
 */

namespace WordPressdotorg\Theme\Parent_2021\Block_Styles;

defined( 'WPINC' ) || die();

const STYLE_HANDLE = 'wporg-parent-block-styles';

/**
 * Actions and filters.
 */
add_action( 'init', __NAMESPACE__ . '\setup_block_styles' );
add_filter( 'wp_enqueue_scripts', __NAMESPACE__ . '\register_assets' );
add_filter( 'admin_enqueue_scripts', __NAMESPACE__ . '\register_assets' );
// Before `wp_enqueue_global_styles()` (priority 10), which only adds theme.json block styles for queued blocks.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_hand_rendered_core_block_styles', 5 );

/**
 * Add our custom block styles & class names.
 */
function setup_block_styles() {
	// Register the two-column class for Group, Post Content, and Columns — this will let each block use the
	// slightly-offset grid, though Columns works slightly differently in that it allows for content in the
	// first column (hence the different name).
	register_block_style(
		'core/group',
		array(
			'name'         => 'two-column-display',
			'label'        => _x( 'Shifted Content', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/post-content',
		array(
			'name'         => 'two-column-display',
			'label'        => _x( 'Shifted Content', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/columns',
		array(
			'name'         => 'two-column-display',
			'label'        => _x( 'Left Heading', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/group',
		array(
			'name'         => 'four-columns',
			'label'        => _x( 'Four Columns', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/button',
		array(
			'name'         => 'fill-on-dark',
			'label'        => _x( 'Fill on dark', 'block style name', 'wporg' ),
		)
	);

	register_block_style(
		'core/button',
		array(
			'name'         => 'outline-on-dark',
			'label'        => _x( 'Outline on dark', 'block style name', 'wporg' ),
		)
	);

	register_block_style(
		'core/button',
		array(
			'name'         => 'text',
			'label'        => _x( 'Text', 'block style name', 'wporg' ),
		)
	);

	register_block_style(
		'core/button',
		array(
			'name'         => 'toggle',
			'label'        => _x( 'Toggle', 'block style name', 'wporg' ),
		)
	);

	register_block_style(
		'core/list',
		array(
			'name'         => 'features',
			'label'        => _x( 'Features', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/list',
		array(
			'name'         => 'links-list',
			'label'        => _x( 'Links', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/paragraph',
		array(
			'name'         => 'serif',
			'label'        => _x( 'Serif', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/paragraph',
		array(
			'name'         => 'short-text',
			'label'        => _x( 'Short text', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/heading',
		array(
			'name'         => 'with-arrow',
			'label'        => _x( 'Link & Arrow', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/navigation',
		array(
			'name'         => 'dots',
			'label'        => _x( 'Dots', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/group',
		array(
			'name'         => 'brush-stroke',
			'label'        => _x( 'Brush Stroke', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/list',
		array(
			'name'         => 'list-long-items',
			'label'        => _x( 'Long items', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/navigation',
		array(
			'name'         => 'dropdown-on-mobile',
			'label'        => _x( 'Dropdown on Mobile', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/search',
		array(
			'name'         => 'on-dark',
			'label'        => _x( 'On dark', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/group',
		array(
			'name'         => 'cards-grid',
			'label'        => _x( 'Cards Grid', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/post-template',
		array(
			'name'         => 'cards-grid',
			'label'        => _x( 'Cards Grid', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/table',
		array(
			'name'         => 'borderless',
			'label'        => _x( 'Borderless', 'block style name', 'wporg' ),
		)
	);

	register_block_style(
		'core/navigation',
		array(
			'name'         => 'button-list',
			'label'        => _x( 'Buttons', 'block style name', 'wporg' ),
		)
	);

	register_block_style(
		'core/spacer',
		array(
			'name'         => 'dots-background',
			'label'        => _x( 'Dots', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/spacer',
		array(
			'name'         => 'blue-dots-background',
			'label'        => _x( 'Dots (blue)', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);

	register_block_style(
		'core/spacer',
		array(
			'name'         => 'dark-dots-background',
			'label'        => _x( 'Dots (dark)', 'block style name', 'wporg' ),
			'style_handle' => STYLE_HANDLE,
		)
	);
}

/**
 * Add our custom block style assets — CSS for the layout, and JS to register
 * block variations & add custom styles.
 */
function register_assets() {
	wp_register_style(
		STYLE_HANDLE,
		get_template_directory_uri() . '/build/block-styles.css',
		array(),
		filemtime( dirname( __DIR__ ) . '/build/block-styles.css' )
	);
	wp_style_add_data( STYLE_HANDLE, 'rtl', 'replace' );

	if ( is_admin() ) {
		wp_enqueue_script(
			'wporg-parent-block-tweaks',
			get_template_directory_uri() . '/js/blocks.js',
			array( 'wp-blocks', 'wp-hooks', 'wp-i18n' ),
			filemtime( dirname( __DIR__ ) . '/js/blocks.js' )
		);
	}
}

/**
 * Always load core styles for blocks that child themes write as plain markup.
 *
 * With separate core block assets, a core block's CSS (and its theme.json styles) only
 * loads when that block renders. Several child themes print `wp-block-button`,
 * `wp-block-columns`, `wp-block-table`, and `wp-block-separator` markup from PHP render
 * callbacks, and the global header and footer print their logos as `wp-block-image`
 * figures, which would lose that CSS on pages with no matching core block.
 */
function enqueue_hand_rendered_core_block_styles() {
	if ( ! wp_should_load_separate_core_block_assets() ) {
		return;
	}

	/**
	 * Filters the core blocks whose styles load on every page.
	 *
	 * @param string[] $blocks Core block names, without the `core/` prefix.
	 */
	$blocks = apply_filters( 'wporg_parent_always_loaded_core_block_styles', array( 'button', 'buttons', 'columns', 'image', 'separator', 'table' ) );

	foreach ( $blocks as $block ) {
		wp_enqueue_style( 'wp-block-' . $block );
	}
}
