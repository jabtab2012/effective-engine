<?php
/**
 * Move every GoDaddy-hosted image (img1.wsimg.com) into the WordPress Media Library and
 * point all pages/posts at the local copies. Safe to re-run.
 *
 * Usage (inside WordPress, e.g. `wp eval-file tools/localize_images.php`):
 *   JTC_PHOTO_DIR=/path/to/originals  — folder of original files, named as on GoDaddy
 *                                       (URL-decoded basename). Missing files are downloaded.
 *
 * Alt text: the first non-empty alt used for that photo on the live site is stored on the attachment.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Run inside WordPress.\n" );
}
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$dir = defined( 'JTC_PHOTO_DIR' ) ? JTC_PHOTO_DIR : ( getenv( 'JTC_PHOTO_DIR' ) ?: sys_get_temp_dir() . '/jtc-photos' );
// Optional time budget (seconds) so web requests can do the work in resumable chunks.
$GLOBALS['jtc_deadline']   = defined( 'JTC_TIME_BUDGET' ) ? microtime( true ) + JTC_TIME_BUDGET : 0;
$GLOBALS['jtc_incomplete'] = false;
$GLOBALS['jtc_failed']     = array();
wp_mkdir_p( $dir );

// Alt text per photo from the crawl.
$alts = array();
$fh   = fopen( dirname( __DIR__ ) . '/inventory/images.csv', 'r' );
fgetcsv( $fh );
while ( ( $row = fgetcsv( $fh ) ) !== false ) {
	list( , $src, $alt ) = $row;
	$base = explode( '/:/', $src )[0];
	if ( '' !== $alt && ! str_starts_with( $alt, '//img1.wsimg.com' ) && ! preg_match( '/^image\d+$/', $alt ) && empty( $alts[ $base ] ) ) {
		$alts[ $base ] = $alt;
	}
}
fclose( $fh );

/** Get (or create) the attachment for a GoDaddy base URL. */
function jtc_attachment_for( $base, $dir, $alts ) {
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_jtc_source_url',
			'meta_value'     => $base,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $found ) {
		return $found[0];
	}
	if ( $GLOBALS['jtc_deadline'] && microtime( true ) > $GLOBALS['jtc_deadline'] ) {
		$GLOBALS['jtc_incomplete'] = true; // Out of time: leave this photo for the next run.
		return 0;
	}
	$name = rawurldecode( basename( $base ) );
	$path = $dir . '/' . $name;
	if ( ! file_exists( $path ) ) {
		$tmp = download_url( $base, 120 );
		if ( is_wp_error( $tmp ) ) {
			echo "  download failed: $name — " . $tmp->get_error_message() . "\n";
			$GLOBALS['jtc_failed'][] = $name;
			return 0;
		}
		rename( $tmp, $path );
	}
	// Clean, SEO-friendly filename (spaces etc. -> dashes); copy so the original stays untouched.
	$tmp = wp_tempnam( $name );
	copy( $path, $tmp );
	$file = array(
		// Non-ASCII characters (e.g. the narrow no-break space in macOS screenshot names) break URLs.
		'name'     => sanitize_file_name( preg_replace( '/[^\x20-\x7E]+/u', '-', $name ) ),
		'tmp_name' => $tmp,
	);
	$id = media_handle_sideload( $file, 0, null, array( 'post_title' => pathinfo( $name, PATHINFO_FILENAME ) ) );
	if ( is_wp_error( $id ) ) {
		echo "  import failed: $name — " . $id->get_error_message() . "\n";
		return 0;
	}
	update_post_meta( $id, '_jtc_source_url', $base );
	if ( ! empty( $alts[ $base ] ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alts[ $base ] );
	}
	return $id;
}

$posts = get_posts(
	array(
		'post_type'      => array( 'page', 'post' ),
		'post_status'    => 'publish',
		'posts_per_page' => -1,
	)
);
$done  = array();
foreach ( $posts as $p ) {
	$html = $p->post_content;
	if ( false === strpos( $html, 'img1.wsimg.com' ) ) {
		continue;
	}
	$first = 0;
	$html  = preg_replace_callback(
		'#<img([^>]*?)src="(https://img1\.wsimg\.com/[^"]+)"([^>]*)>#',
		function ( $m ) use ( $dir, $alts, &$done, &$first ) {
			$base = explode( '/:/', $m[2] )[0];
			if ( ! isset( $done[ $base ] ) ) {
				$done[ $base ] = jtc_attachment_for( $base, $dir, $alts );
			}
			$id = $done[ $base ];
			if ( ! $id ) {
				return $m[0];
			}
			$first = $first ?: $id;
			$attrs = $m[1] . $m[3];
			$keep  = '';
			if ( preg_match( '/\sclass="([^"]*)"/', $attrs, $cm ) ) {
				$keep  = trim( preg_replace( '/\bwp-image-\d+\b/', '', $cm[1] ) ) . ' ';
				$attrs = str_replace( $cm[0], '', $attrs );
			}
			// Use the alt text stored on the attachment when the page had none.
			if ( preg_match( '/\salt=""/', $attrs ) ) {
				$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
				if ( $alt && ! preg_match( '/(tile-bg|sec-bg|hero-img)/', $keep ) ) {
					$attrs = str_replace( ' alt=""', ' alt="' . esc_attr( $alt ) . '"', $attrs );
				}
			}
			$size = preg_match( '/(sec-bg|hero-img)/', $keep ) ? 'full' : 'large';
			$url  = wp_get_attachment_image_url( $id, $size );
			// wp-image-ID lets WordPress add srcset/sizes and width/height automatically.
			return '<img' . $attrs . ' src="' . esc_url( $url ) . '" class="' . esc_attr( $keep . 'wp-image-' . $id ) . '">';
		},
		$html
	);
	kses_remove_filters();
	wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $html ) ) );
	if ( $first && ! has_post_thumbnail( $p->ID ) ) {
		set_post_thumbnail( $p->ID, $first );
	}
	$og = get_post_meta( $p->ID, '_jtc_og_image', true );
	if ( $og && str_contains( $og, 'img1.wsimg.com' ) && $first ) {
		update_post_meta( $p->ID, '_jtc_og_image', wp_get_attachment_image_url( $first, 'large' ) );
	}
	echo "localized /{$p->post_name}\n";
}

// Site logo (GoDaddy header logo).
$logo_base = 'https://img1.wsimg.com/isteam/ip/f266f488-11cf-49f8-9a13-810fa54186f4/JT%20Collective%20Logo%20FNL_JT%20White-c81478b.png';
$logo_id   = jtc_attachment_for( $logo_base, $dir, array( $logo_base => 'JT Collective' ) );
if ( $logo_id ) {
	set_theme_mod( 'custom_logo', $logo_id );
}

echo count( array_filter( $done ) ) . " images in the Media Library.\n";
if ( $GLOBALS['jtc_incomplete'] ) {
	echo "INCOMPLETE: run again to continue.\n";
} elseif ( $GLOBALS['jtc_failed'] ) {
	echo 'PHOTOS FAILED: ' . count( $GLOBALS['jtc_failed'] ) . " could not be copied (see above). Pages still show them from GoDaddy; run again later.\n";
} else {
	echo "ALL PHOTOS DONE.\n";
}
