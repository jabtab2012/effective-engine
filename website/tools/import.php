<?php
/**
 * Load website/import/content.json into WordPress. Safe to re-run: pages/posts are
 * matched by slug and updated in place.
 *
 * Run inside a bootstrapped WordPress (WP-CLI: `wp eval-file tools/import.php`).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run inside WordPress.\n" );
}

$items = json_decode( file_get_contents( dirname( __DIR__ ) . '/import/content.json' ), true );
$ids   = array();

foreach ( $items as $it ) {
	$type     = $it['type'];
	$existing = get_posts(
		array(
			'name'           => $it['slug'],
			'post_type'      => $type,
			'post_status'    => 'any',
			'posts_per_page' => 1,
		)
	);

	$title = 'home' === $it['slug'] ? 'Home' : $it['h1'];
	if ( 'post' === $type ) {
		// Post title = the visible post heading (already in the content as H1).
		$title = preg_replace( '/\s*\|.*$/', '', $it['title_tag'] );
	}
	if ( 'blog-index' === $it['kind'] ) {
		$title = 'Blog';
	}

	$data = array(
		'post_type'    => $type,
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $it['slug'],
		'post_content' => $it['html'],
		'post_excerpt' => 'post' === $type ? $it['description'] : '',
	);
	if ( 'post' === $type && ! empty( $it['date'] ) ) {
		$ts = strtotime( $it['date'] . ' 09:00' );
		if ( $ts ) {
			$data['post_date'] = gmdate( 'Y-m-d H:i:s', $ts );
		}
	}
	if ( $existing ) {
		$data['ID'] = $existing[0]->ID;
	}

	// Keep HTML exactly as built (no kses stripping of attributes for this trusted import).
	kses_remove_filters();
	$id = wp_insert_post( wp_slash( $data ), true );
	if ( is_wp_error( $id ) ) {
		echo 'ERROR ' . $it['path'] . ': ' . $id->get_error_message() . "\n";
		continue;
	}

	// Force the exact slug (wp_insert_post may re-sanitize unicode slugs).
	global $wpdb;
	$wpdb->update( $wpdb->posts, array( 'post_name' => $it['slug'] ), array( 'ID' => $id ) );
	clean_post_cache( $id );

	update_post_meta( $id, '_jtc_title', $it['title_tag'] );
	update_post_meta( $id, '_jtc_description', $it['description'] );
	// Same values for the SEO plugins, so turning one on changes nothing.
	update_post_meta( $id, 'rank_math_title', $it['title_tag'] );
	update_post_meta( $id, 'rank_math_description', $it['description'] );
	update_post_meta( $id, '_yoast_wpseo_title', $it['title_tag'] );
	update_post_meta( $id, '_yoast_wpseo_metadesc', $it['description'] );

	if ( preg_match( '/<img[^>]+src="([^"]+)"/', $it['html'], $m ) ) {
		update_post_meta( $id, '_jtc_og_image', $m[1] );
	}

	$ids[ $it['path'] ] = $id;
	echo ( $existing ? 'updated ' : 'created ' ) . $type . ' /' . $it['path'] . " (#$id)\n";
}

// Front page + blog page.
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids[''] ?? 0 );
update_option( 'page_for_posts', $ids['blog'] ?? 0 );

// Remove WordPress sample content.
foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $pt ) {
	$p = get_page_by_path( $slug, OBJECT, $pt );
	if ( $p ) {
		wp_delete_post( $p->ID, true );
	}
}

// Menus, mirroring the GoDaddy navigation.
function jtc_build_menu( $name, $location, $tree, $ids ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		wp_delete_nav_menu( $menu->term_id );
	}
	$menu_id = wp_create_nav_menu( $name );
	$add     = function ( $label, $target, $parent = 0 ) use ( $menu_id, $ids ) {
		$args = array(
			'menu-item-title'     => $label,
			'menu-item-status'    => 'publish',
			'menu-item-parent-id' => $parent,
		);
		if ( null === $target ) {
			$args += array( 'menu-item-type' => 'custom', 'menu-item-url' => '#' );
		} else {
			$args += array(
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $ids[ $target ],
			);
		}
		return wp_update_nav_menu_item( $menu_id, 0, $args );
	};
	foreach ( $tree as $label => $target ) {
		if ( is_array( $target ) ) {
			$parent = $add( $label, null );
			foreach ( $target as $l => $t ) {
				$add( $l, $t, $parent );
			}
		} else {
			$add( $label, $target );
		}
	}
	$locations              = get_theme_mod( 'nav_menu_locations', array() );
	$locations[ $location ] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

jtc_build_menu(
	'Primary',
	'primary',
	array(
		'Home'          => '',
		'Models'        => array(
			'Tiny Homes on Wheels' => 'tiny-homes-on-wheels',
			'Modular Homes'        => 'modular-homes',
		),
		'Gallery'       => 'gallery',
		'Blog'          => 'blog',
		'Our Story'     => 'our-story',
		'Pods'          => 'pods',
		'Build with us' => 'build-with-us',
		'Financing'     => 'financing',
		'Contact Us'    => 'contact-us',
		'FAQs'          => 'faqs',
	),
	$ids
);
jtc_build_menu(
	'Footer',
	'footer',
	array(
		'FAQs'              => 'faqs',
		'Tiny Homes Fresno' => 'tiny-homes-fresno',
	),
	$ids
);

flush_rewrite_rules( true );
echo "Done.\n";
